<?php

namespace App\Services;

use App\Models\KodeRekening;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiDpaParserService
{
    /**
     * @param  array<string, mixed>|null  $continuationContext
     * @return array{
     *     sub_kegiatan_kode: string,
     *     sub_kegiatan_nama: string,
     *     rekenings: list<array{
     *         kode: string,
     *         nama: string,
     *         jenis_belanja: string,
     *         kelompoks: list<array{
     *             nama: string,
     *             sumber_dana: string|null,
     *             keterangans: list<array{
     *                 nama: string,
     *                 rincians: list<array{
     *                     uraian: string,
     *                     spesifikasi: string|null,
     *                     koefisien_teks: string|null,
     *                     volume: float,
     *                     satuan: string|null,
     *                     harga_satuan: float,
     *                     ppn_persen: float,
     *                     jumlah: float
     *                 }>
     *             }>
     *         }>
     *     }>
     * }
     */
    public function parsePdf(UploadedFile|string $pdfFile, ?array $continuationContext = null): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (trim($apiKey) === '') {
            throw new RuntimeException('Konfigurasi GEMINI_API_KEY belum diisi. Silakan atur API key Gemini terlebih dahulu.');
        }

        $filePath = $pdfFile instanceof UploadedFile ? $pdfFile->getRealPath() : $pdfFile;
        if (! $filePath || ! is_file($filePath)) {
            throw new RuntimeException('File PDF RKA/DPA tidak dapat dibaca.');
        }

        $rawBytes = file_get_contents($filePath);
        if ($rawBytes === false || $rawBytes === '') {
            throw new RuntimeException('Isi file PDF RKA/DPA kosong atau rusak.');
        }

        $base64Pdf = base64_encode($rawBytes);
        $models = array_values(array_unique(array_filter(array_merge(
            [$model],
            (array) config('services.gemini.fallback_models', ['gemini-3.1-flash-lite', 'gemini-3-flash-preview']),
        ))));

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $this->buildPrompt($continuationContext)],
                        [
                            'inline_data' => [
                                'mime_type' => 'application/pdf',
                                'data' => $base64Pdf,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.1,
                'maxOutputTokens' => 65536,
            ],
        ];

        $response = null;
        $lastStatus = null;
        $lastApiMessage = null;
        $timedOut = false;
        $deadline = microtime(true) + 48.0;

        foreach ($models as $candidateModel) {
            $remainingSeconds = (int) floor($deadline - microtime(true));
            if ($remainingSeconds < 8) {
                break;
            }

            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$candidateModel}:generateContent";

            try {
                /** @var Response $attemptResponse */
                $attemptResponse = Http::connectTimeout(8)
                    ->timeout(min(30, $remainingSeconds))
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post($endpoint, $payload);
            } catch (ConnectionException) {
                $timedOut = true;

                continue;
            }

            if ($attemptResponse->successful()) {
                $response = $attemptResponse;
                break;
            }

            $lastStatus = $attemptResponse->status();
            $lastApiMessage = $attemptResponse->json('error.message') ?? $attemptResponse->reason();

            if (! in_array($lastStatus, [404, 429, 500, 503], true)) {
                throw new RuntimeException("Gemini API mengembalikan error ({$lastStatus}): {$lastApiMessage}");
            }
        }

        if ($response === null) {
            if ($lastStatus !== null && in_array($lastStatus, [429, 503], true)) {
                throw new RuntimeException(
                    "Server Gemini AI sedang sibuk / mengalami lonjakan permintaan ({$lastStatus}). Silakan tunggu beberapa detik lalu coba unggah kembali.",
                );
            }

            if ($timedOut && $lastStatus === null) {
                throw new RuntimeException('Koneksi ke Gemini API melebihi batas waktu. Coba unggah PDF dengan halaman lebih ringkas atau ulangi beberapa saat lagi.');
            }

            throw new RuntimeException("Gemini API mengembalikan error ({$lastStatus}): {$lastApiMessage}");
        }

        $finishReason = (string) ($response->json('candidates.0.finishReason') ?? '');
        if ($finishReason === 'MAX_TOKENS') {
            throw new RuntimeException('Hasil pembacaan PDF terlalu panjang dan terpotong batas output AI. Coba unggah PDF dengan halaman lebih ringkas atau bagi per beberapa rekening.');
        }

        $rawText = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($rawText) || trim($rawText) === '') {
            throw new RuntimeException('Gemini API tidak mengembalikan teks JSON hasil ekstraksi.');
        }

        $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText)) ?? trim($rawText);
        $decoded = json_decode($cleanJson, true);

        if (! is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Hasil pembacaan Gemini API bukan JSON yang valid. Silakan coba unggah ulang.');
        }

        $decoded = $this->unwrapDecodedPayload($decoded);

        if (! isset($decoded['rekenings']) || ! is_array($decoded['rekenings'])) {
            throw new RuntimeException('Struktur JSON hasil pembacaan tidak memiliki daftar kode rekening (`rekenings`).');
        }

        return $this->normalize($decoded);
    }

    /**
     * @param  array<int|string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function unwrapDecodedPayload(array $decoded): array
    {
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            $decoded = $decoded['data'];
        }

        if (array_is_list($decoded)) {
            $first = $decoded[0] ?? null;

            if (is_array($first) && (isset($first['rekenings']) || isset($first['kode_rekening']) || isset($first['rekening']))) {
                $mergedRekenings = [];
                foreach ($decoded as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    $list = $entry['rekenings'] ?? $entry['kode_rekening'] ?? $entry['rekening'] ?? [];
                    if (is_array($list)) {
                        array_push($mergedRekenings, ...$list);
                    }
                }

                return [
                    'sub_kegiatan_kode' => $first['sub_kegiatan_kode'] ?? '',
                    'sub_kegiatan_nama' => $first['sub_kegiatan_nama'] ?? '',
                    'rekenings' => $mergedRekenings,
                ];
            }

            if (is_array($first) && isset($first['kode']) && isset($first['kelompoks'])) {
                return [
                    'sub_kegiatan_kode' => '',
                    'sub_kegiatan_nama' => '',
                    'rekenings' => $decoded,
                ];
            }
        }

        if (! isset($decoded['rekenings'])) {
            $alias = $decoded['kode_rekening'] ?? $decoded['rekening'] ?? null;
            if (is_array($alias)) {
                $decoded['rekenings'] = $alias;
            }
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @param  array{kode?: string, nama?: string}  $subKegiatanMeta
     * @return array<string, mixed>|null
     */
    public function buildContinuationContext(array $parsed, array $subKegiatanMeta = []): ?array
    {
        $rekenings = $parsed['rekenings'] ?? [];
        if (! is_array($rekenings) || $rekenings === []) {
            return null;
        }

        $lastRekening = end($rekenings);
        if (! is_array($lastRekening)) {
            return null;
        }

        $kelompoks = is_array($lastRekening['kelompoks'] ?? null) ? $lastRekening['kelompoks'] : [];
        $lastKelompok = $kelompoks !== [] ? end($kelompoks) : null;
        $lastKelompok = is_array($lastKelompok) ? $lastKelompok : [];

        $keterangans = is_array($lastKelompok['keterangans'] ?? null) ? $lastKelompok['keterangans'] : [];
        $lastKeterangan = $keterangans !== [] ? end($keterangans) : null;
        $lastKeterangan = is_array($lastKeterangan) ? $lastKeterangan : [];

        $rincians = is_array($lastKeterangan['rincians'] ?? null) ? $lastKeterangan['rincians'] : [];
        $tailRincians = array_slice($rincians, -2);
        $lastItems = [];

        foreach ($tailRincians as $rin) {
            if (! is_array($rin)) {
                continue;
            }
            $label = trim((string) ($rin['uraian'] ?? ''));
            $spek = trim((string) ($rin['spesifikasi'] ?? ''));
            if ($spek !== '') {
                $label .= " ({$spek})";
            }
            if ($label !== '') {
                $lastItems[] = $label;
            }
        }

        return [
            'sub_kegiatan_kode' => trim((string) (($parsed['sub_kegiatan_kode'] ?? '') ?: ($subKegiatanMeta['kode'] ?? ''))),
            'sub_kegiatan_nama' => trim((string) (($parsed['sub_kegiatan_nama'] ?? '') ?: ($subKegiatanMeta['nama'] ?? ''))),
            'rekening_kode' => trim((string) ($lastRekening['kode'] ?? '')),
            'rekening_nama' => trim((string) ($lastRekening['nama'] ?? '')),
            'kelompok_nama' => trim((string) ($lastKelompok['nama'] ?? '')),
            'sumber_dana' => $this->nullableString($lastKelompok['sumber_dana'] ?? null),
            'keterangan_nama' => trim((string) ($lastKeterangan['nama'] ?? '')),
            'last_rincians' => $lastItems,
        ];
    }

    /**
     * @param  array<string, mixed>  $baseParsed
     * @param  array<int, array<string, mixed>>  $previewRekenings
     * @return array<string, mixed>
     */
    public function syncParsedFromPreview(array $baseParsed, array $previewRekenings): array
    {
        return $this->normalize([
            'sub_kegiatan_kode' => $baseParsed['sub_kegiatan_kode'] ?? '',
            'sub_kegiatan_nama' => $baseParsed['sub_kegiatan_nama'] ?? '',
            'rekenings' => $previewRekenings,
        ]);
    }

    /**
     * @param  array<string, mixed>  $baseParsed
     * @param  array<string, mixed>  $appendParsed
     * @return array<string, mixed>
     */
    public function mergeParsedParts(array $baseParsed, array $appendParsed): array
    {
        $mergedRekenings = is_array($baseParsed['rekenings'] ?? null) ? $baseParsed['rekenings'] : [];

        foreach (($appendParsed['rekenings'] ?? []) as $newRek) {
            if (! is_array($newRek)) {
                continue;
            }

            $newKodeKey = mb_strtolower(trim((string) ($newRek['kode'] ?? '')));
            $newNamaKey = mb_strtolower(trim((string) ($newRek['nama'] ?? '')));

            $matchedRekIdx = null;
            foreach ($mergedRekenings as $idx => $existingRek) {
                $existingKodeKey = mb_strtolower(trim((string) ($existingRek['kode'] ?? '')));
                $existingNamaKey = mb_strtolower(trim((string) ($existingRek['nama'] ?? '')));

                if ($newKodeKey !== '' && $existingKodeKey === $newKodeKey) {
                    $matchedRekIdx = $idx;
                    break;
                }

                if ($newKodeKey === '' && $newNamaKey !== '' && $existingNamaKey === $newNamaKey) {
                    $matchedRekIdx = $idx;
                    break;
                }
            }

            if ($matchedRekIdx === null) {
                $mergedRekenings[] = $newRek;

                continue;
            }

            if (trim((string) ($mergedRekenings[$matchedRekIdx]['nama'] ?? '')) === '' && trim((string) ($newRek['nama'] ?? '')) !== '') {
                $mergedRekenings[$matchedRekIdx]['nama'] = $newRek['nama'];
            }

            $mergedRekenings[$matchedRekIdx]['kelompoks'] = $this->mergeKelompoks(
                $mergedRekenings[$matchedRekIdx]['kelompoks'] ?? [],
                $newRek['kelompoks'] ?? [],
            );
        }

        return [
            'sub_kegiatan_kode' => trim((string) ($baseParsed['sub_kegiatan_kode'] ?? '')) !== ''
                ? $baseParsed['sub_kegiatan_kode']
                : ($appendParsed['sub_kegiatan_kode'] ?? ''),
            'sub_kegiatan_nama' => trim((string) ($baseParsed['sub_kegiatan_nama'] ?? '')) !== ''
                ? $baseParsed['sub_kegiatan_nama']
                : ($appendParsed['sub_kegiatan_nama'] ?? ''),
            'rekenings' => array_values($mergedRekenings),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $existingKelompoks
     * @param  array<int, array<string, mixed>>  $newKelompoks
     * @return list<array<string, mixed>>
     */
    private function mergeKelompoks(array $existingKelompoks, array $newKelompoks): array
    {
        foreach ($newKelompoks as $newKel) {
            if (! is_array($newKel)) {
                continue;
            }

            $newKelKey = mb_strtolower(trim((string) ($newKel['nama'] ?? '')));
            $matchedKelIdx = null;

            foreach ($existingKelompoks as $idx => $existingKel) {
                if (mb_strtolower(trim((string) ($existingKel['nama'] ?? ''))) === $newKelKey) {
                    $matchedKelIdx = $idx;
                    break;
                }
            }

            if ($matchedKelIdx === null) {
                $existingKelompoks[] = $newKel;

                continue;
            }

            if (($existingKelompoks[$matchedKelIdx]['sumber_dana'] ?? null) === null && ($newKel['sumber_dana'] ?? null) !== null) {
                $existingKelompoks[$matchedKelIdx]['sumber_dana'] = $newKel['sumber_dana'];
            }

            $existingKelompoks[$matchedKelIdx]['keterangans'] = $this->mergeKeterangans(
                $existingKelompoks[$matchedKelIdx]['keterangans'] ?? [],
                $newKel['keterangans'] ?? [],
            );
        }

        return array_values($existingKelompoks);
    }

    /**
     * @param  array<int, array<string, mixed>>  $existingKeterangans
     * @param  array<int, array<string, mixed>>  $newKeterangans
     * @return list<array<string, mixed>>
     */
    private function mergeKeterangans(array $existingKeterangans, array $newKeterangans): array
    {
        foreach ($newKeterangans as $newKet) {
            if (! is_array($newKet)) {
                continue;
            }

            $newKetKey = mb_strtolower(trim((string) ($newKet['nama'] ?? '')));
            $matchedKetIdx = null;

            foreach ($existingKeterangans as $idx => $existingKet) {
                if (mb_strtolower(trim((string) ($existingKet['nama'] ?? ''))) === $newKetKey) {
                    $matchedKetIdx = $idx;
                    break;
                }
            }

            if ($matchedKetIdx === null) {
                $existingKeterangans[] = $newKet;

                continue;
            }

            $existingKeterangans[$matchedKetIdx]['rincians'] = array_values(array_merge(
                $existingKeterangans[$matchedKetIdx]['rincians'] ?? [],
                $newKet['rincians'] ?? [],
            ));
        }

        return array_values($existingKeterangans);
    }

    /**
     * @param  array<string, mixed>|null  $continuationContext
     */
    private function buildPrompt(?array $continuationContext = null): string
    {
        $prompt = <<<'PROMPT'
Anda adalah parser dokumen RKA/DPA format SIPD Pemerintah Daerah Indonesia.
Ekstrak seluruh hierarki rincian belanja dari PDF RKA/DPA terlampir ke dalam format JSON yang persis mengikuti skema berikut tanpa teks tambahan atau markdown:
{
  "sub_kegiatan_kode": "string kode sub kegiatan",
  "sub_kegiatan_nama": "string nama sub kegiatan",
  "rekenings": [
    {
      "kode": "string kode rekening level 6 misal 5.1.02.01.01.0024",
      "nama": "string nama kode rekening",
      "kelompoks": [
        {
          "nama": "string nama kelompok belanja bertanda [#]",
          "sumber_dana": "string sumber dana atau null",
          "keterangans": [
            {
              "nama": "string nama keterangan belanja bertanda [-]",
              "rincians": [
                {
                  "uraian": "string uraian item belanja",
                  "spesifikasi": "string spesifikasi atau null",
                  "koefisien_teks": "string teks koefisien asli misal 10 Rim atau 2 Orang x 3 Hari",
                  "volume": 0,
                  "satuan": "string satuan misal Rim, Paket, OH",
                  "harga_satuan": 0,
                  "ppn_persen": 0,
                  "jumlah": 0
                }
              ]
            }
          ]
        }
      ]
    }
  ]
}

Aturan ekstraksi:
1. WAJIB membaca dan mengekstrak SELURUH halaman dari halaman pertama sampai halaman terakhir secara lengkap. Jangan berhenti pada satu kode rekening saja; pastikan SEMUA kode rekening belanja (seperti 5.1.01..., 5.1.02..., 5.2...) dan seluruh item rincian di halaman-halaman berikutnya ikut terekstrak.
2. Semua angka (`volume`, `harga_satuan`, `ppn_persen`, `jumlah`) wajib berupa tipe number (tanpa pemisah ribuan titik/koma atau simbol Rp).
3. Jika suatu item tidak mencantumkan PPN, isi `ppn_persen` dengan 0.
4. Kelompok dengan simbol `[#]` masuk ke array `kelompoks`, sub-kelompok dengan simbol `[-]` masuk ke array `keterangans`.
   - Jika suatu rekening langsung memiliki `[-]` tanpa `[#]`, buat satu `kelompoks` dengan nama yang sama dengan rekening atau "Belanja Langsung".
   - Jika suatu `[#]` memiliki item rincian langsung tanpa baris `[-]`, buat satu `keterangans` dengan `nama` sama dengan nama kelompok `[#]` atau "Umum" agar item tersebut tetap masuk.
5. Pastikan `jumlah` sesuai dengan total harga item pada dokumen.
PROMPT;

        if ($continuationContext !== null) {
            $subKode = $continuationContext['sub_kegiatan_kode'] ?? '-';
            $subNama = $continuationContext['sub_kegiatan_nama'] ?? '-';
            $rekKode = $continuationContext['rekening_kode'] ?? '';
            $rekNama = $continuationContext['rekening_nama'] ?? '';
            $kelNama = $continuationContext['kelompok_nama'] ?? '';
            $sumberDana = $continuationContext['sumber_dana'] ?? 'null';
            $ketNama = $continuationContext['keterangan_nama'] ?? '';
            $lastItems = $continuationContext['last_rincians'] ?? [];
            $lastItemsText = $lastItems !== []
                ? implode("\n  * ", $lastItems)
                : '-';

            $prompt .= <<<PROMPT


KONTEKS LANJUTAN (WAJIB DIPERHATIKAN):
File PDF ini adalah BAGIAN LANJUTAN dari dokumen RKA/DPA yang sebelumnya sudah dibaca sebagian.
Bagian sebelumnya berakhir pada posisi hierarki berikut:
- Sub Kegiatan: {$subKode} - {$subNama}
- Kode Rekening terakhir: {$rekKode} - {$rekNama}
- Kelompok [#] terakhir: {$kelNama} (Sumber Dana: {$sumberDana})
- Keterangan [-] terakhir: {$ketNama}
- Item rincian terakhir yang sudah masuk:
  * {$lastItemsText}

Aturan khusus bagian lanjutan:
1. Jika halaman awal PDF ini langsung berisi tabel rincian, `[#]`, atau `[-]` TANPA didahului header kode rekening di atasnya, gunakan `kode`: "{$rekKode}" dan `nama`: "{$rekNama}" sebagai kode rekening pembukanya (jangan biarkan kosong atau mengarang kode rekening lain).
2. Jika halaman awal PDF ini langsung berisi baris rincian item TANPA didahului baris `[#]` atau `[-]`, gunakan Kelompok `[#]` terakhir ("{$kelNama}") dan Keterangan `[-]` terakhir ("{$ketNama}") agar baris lanjutan tersambung ke hierarki sebelumnya.
3. Jika baris rincian paling atas di PDF ini persis sama dengan item terakhir di atas akibat halaman berulang/terpotong, JANGAN diulang lagi; langsung lanjutkan dari item berikutnya dan kode rekening berikutnya sampai halaman terakhir.
PROMPT;
        }

        return $prompt;
    }

    /**
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function normalize(array $decoded): array
    {
        $existingRekenings = KodeRekening::query()
            ->pluck('jenis_belanja', 'kode')
            ->all();

        $rekenings = [];

        foreach ($decoded['rekenings'] as $rek) {
            if (! is_array($rek)) {
                continue;
            }

            $kode = trim((string) ($rek['kode'] ?? ''));
            $nama = trim((string) ($rek['nama'] ?? ''));

            $rawKelompoks = is_array($rek['kelompoks'] ?? null) ? $rek['kelompoks'] : [];
            if ($rawKelompoks === [] && is_array($rek['keterangans'] ?? null) && $rek['keterangans'] !== []) {
                $rawKelompoks = [[
                    'nama' => $nama !== '' ? $nama : 'Belanja Langsung',
                    'sumber_dana' => null,
                    'keterangans' => $rek['keterangans'],
                ]];
            }

            $kelompoks = [];
            foreach ($rawKelompoks as $kel) {
                if (! is_array($kel)) {
                    continue;
                }

                $rawKeterangans = is_array($kel['keterangans'] ?? null) ? $kel['keterangans'] : [];
                if ($rawKeterangans === [] && is_array($kel['rincians'] ?? null) && $kel['rincians'] !== []) {
                    $rawKeterangans = [[
                        'nama' => trim((string) ($kel['nama'] ?? 'Umum')) ?: 'Umum',
                        'rincians' => $kel['rincians'],
                    ]];
                }

                $keterangans = [];
                foreach ($rawKeterangans as $ket) {
                    if (! is_array($ket)) {
                        continue;
                    }

                    $rincians = [];
                    foreach (($ket['rincians'] ?? []) as $rin) {
                        if (! is_array($rin)) {
                            continue;
                        }

                        $volume = $this->toNumber($rin['volume'] ?? 0);
                        $harga = $this->toNumber($rin['harga_satuan'] ?? 0);
                        $ppn = $this->toNumber($rin['ppn_persen'] ?? 0);
                        $jumlah = isset($rin['jumlah']) && $this->toNumber($rin['jumlah']) > 0
                            ? $this->toNumber($rin['jumlah'])
                            : round($volume * $harga * (1 + ($ppn / 100)), 2);

                        $rincians[] = [
                            'uraian' => trim((string) ($rin['uraian'] ?? '')),
                            'spesifikasi' => $this->nullableString($rin['spesifikasi'] ?? null),
                            'koefisien_teks' => $this->nullableString($rin['koefisien_teks'] ?? null),
                            'volume' => $volume,
                            'satuan' => $this->nullableString($rin['satuan'] ?? null),
                            'harga_satuan' => $harga,
                            'ppn_persen' => $ppn,
                            'jumlah' => $jumlah,
                        ];
                    }

                    $keterangans[] = [
                        'nama' => trim((string) ($ket['nama'] ?? 'Keterangan Belanja')),
                        'rincians' => $rincians,
                    ];
                }

                $kelompoks[] = [
                    'nama' => trim((string) ($kel['nama'] ?? 'Kelompok Belanja')),
                    'sumber_dana' => $this->nullableString($kel['sumber_dana'] ?? null),
                    'keterangans' => $keterangans,
                ];
            }

            $rekenings[] = [
                'kode' => $kode,
                'nama' => $nama,
                'jenis_belanja' => $existingRekenings[$kode] ?? $this->guessJenisBelanja($kode),
                'kelompoks' => $kelompoks,
            ];
        }

        return [
            'sub_kegiatan_kode' => trim((string) ($decoded['sub_kegiatan_kode'] ?? '')),
            'sub_kegiatan_nama' => trim((string) ($decoded['sub_kegiatan_nama'] ?? '')),
            'rekenings' => $rekenings,
        ];
    }

    private function guessJenisBelanja(string $kode): string
    {
        return match (true) {
            str_starts_with($kode, '5.1.01') => 'Belanja Pegawai',
            str_starts_with($kode, '5.1.02') => 'Belanja Barang dan Jasa',
            str_starts_with($kode, '5.2') => 'Belanja Modal',
            default => 'Belanja Lainnya',
        };
    }

    private function toNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = preg_replace('/[^0-9.,-]/', '', (string) $value) ?? '0';
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
