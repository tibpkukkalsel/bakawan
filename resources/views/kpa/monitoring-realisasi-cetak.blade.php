<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Laporan Realisasi Anggaran - TA {{ $tahunAnggaran->tahun }}</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; margin: 0; padding: 20px; background: #f4f5f7; }
    .toolbar { max-width: 297mm; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; font-family: Arial, sans-serif; }
    .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #ccc; background: #fff; cursor: pointer; font-size: 13px; text-decoration: none; color: #222; }
    .btn-primary { background: #59c7d8; border-color: #59c7d8; color: #fff; }
    .sheet { max-width: 297mm; margin: 0 auto; background: #fff; padding: 14mm 16mm; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
    .kop-table { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
    .kop-logo { width: 70px; text-align: center; }
    .kop-logo img { max-height: 64px; width: auto; }
    .kop-text { text-align: center; }
    .kop-pemda { font-size: 11.5pt; font-weight: bold; text-transform: uppercase; }
    .kop-dinas { font-size: 12.5pt; font-weight: bold; text-transform: uppercase; }
    .kop-unit { font-size: 11pt; font-weight: bold; text-transform: uppercase; }
    .title { text-align: center; font-size: 12.5pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin-top: 8px; }
    .subtitle { text-align: center; font-size: 10pt; margin-bottom: 14px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.8pt; }
    table.data th, table.data td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
    table.data th { background: #f0f0f0; text-align: center; }
    .sub-row td { background: #e9eef5; font-weight: bold; }
    .text-end { text-align: right; }
    .text-center { text-align: center; }
    .sign-box { width: 280px; margin-left: auto; text-align: center; margin-top: 18px; }
    .sign-space { height: 56px; }
    .sign-name { font-weight: bold; text-decoration: underline; }
    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none; }
      .sheet { box-shadow: none; padding: 8mm; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a href="{{ route('monitoring-realisasi.index') }}" class="btn">Kembali</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>

  <div class="sheet">
    <table class="kop-table">
      <tr>
        @if ($instansi?->logo_path)
          <td class="kop-logo"><img src="{{ asset('storage/' . $instansi->logo_path) }}" alt="Logo" /></td>
        @endif
        <td class="kop-text">
          <div class="kop-pemda">{{ $instansi?->nama_pemda ?? 'PEMERINTAH PROVINSI KALIMANTAN SELATAN' }}</div>
          <div class="kop-dinas">{{ $instansi?->nama_dinas ?? 'DINAS KOPERASI DAN UKM' }}</div>
          <div class="kop-unit">{{ $instansi?->nama_unit ?? 'BALAI PELATIHAN KOPERASI DAN USAHA KECIL' }}</div>
        </td>
      </tr>
    </table>

    <div class="title">LAPORAN REALISASI ANGGARAN</div>
    <div class="subtitle">Tahun Anggaran {{ $tahunAnggaran->tahun }} &bull; Per Tanggal {{ now()->translatedFormat('d F Y') }}</div>

    <table class="data">
      <thead>
        <tr>
          <th style="width: 145px;">Kode</th>
          <th>Uraian Sub Kegiatan / Kode Rekening</th>
          <th style="width: 120px;">Pagu Anggaran (Rp)</th>
          <th style="width: 120px;">Realisasi (Rp)</th>
          <th style="width: 120px;">Sisa (Rp)</th>
          <th style="width: 70px;">%</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($monitoring['sub_kegiatans'] as $sub)
          <tr class="sub-row">
            <td>{{ $sub['kode'] }}</td>
            <td>{{ $sub['nama'] }}</td>
            <td class="text-end">{{ number_format($sub['pagu'], 2, ',', '.') }}</td>
            <td class="text-end">{{ number_format($sub['realisasi'], 2, ',', '.') }}</td>
            <td class="text-end">{{ number_format($sub['sisa'], 2, ',', '.') }}</td>
            <td class="text-end">{{ number_format($sub['persen'], 2, ',', '.') }}%</td>
          </tr>
          @foreach ($sub['rekenings'] as $rek)
            <tr>
              <td style="padding-left: 16px;">{{ $rek['kode'] }}</td>
              <td style="padding-left: 16px;">{{ $rek['nama'] }}</td>
              <td class="text-end">{{ number_format($rek['pagu'], 2, ',', '.') }}</td>
              <td class="text-end">{{ number_format($rek['realisasi'], 2, ',', '.') }}</td>
              <td class="text-end">{{ number_format($rek['sisa'], 2, ',', '.') }}</td>
              <td class="text-end">{{ number_format($rek['persen'], 2, ',', '.') }}%</td>
            </tr>
          @endforeach
        @empty
          <tr>
            <td colspan="6" class="text-center">Belum ada data realisasi anggaran.</td>
          </tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr>
          <th colspan="2" class="text-end">Total Keseluruhan</th>
          <th class="text-end">{{ number_format($monitoring['total_pagu'], 2, ',', '.') }}</th>
          <th class="text-end">{{ number_format($monitoring['total_realisasi'], 2, ',', '.') }}</th>
          <th class="text-end">{{ number_format($monitoring['total_sisa'], 2, ',', '.') }}</th>
          <th class="text-end">{{ number_format($monitoring['persen_serapan'], 2, ',', '.') }}%</th>
        </tr>
      </tfoot>
    </table>

    <div class="sign-box">
      {{ $instansi?->kota ?? 'Banjarbaru' }}, {{ now()->translatedFormat('d F Y') }}<br />
      Kuasa Pengguna Anggaran
      <div class="sign-space"></div>
      <div class="sign-name">{{ $kpaUser?->name ?? '....................................' }}</div>
      <div>NIP. {{ $kpaUser?->nip ?? '-' }}</div>
    </div>
  </div>
</body>
</html>
