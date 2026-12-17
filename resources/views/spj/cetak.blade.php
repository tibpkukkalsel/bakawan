<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Kuitansi SPJ - {{ $spj->nomor_spj ?: '#' . $spj->id }}</title>
  <style>
    * {
      box-sizing: border-box;
    }
    body {
      font-family: "Times New Roman", Times, serif;
      font-size: 11.5pt;
      line-height: 1.4;
      color: #111;
      margin: 0;
      padding: 20px;
      background: #f4f5f7;
    }
    .sheet {
      max-width: 210mm;
      margin: 0 auto;
      background: #fff;
      padding: 18mm 16mm;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    }
    .toolbar {
      max-width: 210mm;
      margin: 0 auto 12px;
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      font-family: Arial, sans-serif;
    }
    .btn {
      padding: 8px 14px;
      border-radius: 6px;
      border: 1px solid #ccc;
      background: #fff;
      cursor: pointer;
      font-size: 13px;
      text-decoration: none;
      color: #222;
    }
    .btn-primary {
      background: #59c7d8;
      border-color: #59c7d8;
      color: #fff;
    }
    .kop-table {
      width: 100%;
      border-bottom: 3px double #000;
      padding-bottom: 8px;
      margin-bottom: 12px;
    }
    .kop-table td {
      vertical-align: middle;
    }
    .kop-logo {
      width: 72px;
      text-align: center;
    }
    .kop-logo img {
      max-height: 68px;
      width: auto;
    }
    .kop-text {
      text-align: center;
    }
    .kop-pemda {
      font-size: 12pt;
      font-weight: bold;
      text-transform: uppercase;
    }
    .kop-dinas {
      font-size: 13pt;
      font-weight: bold;
      text-transform: uppercase;
    }
    .kop-unit {
      font-size: 11.5pt;
      font-weight: bold;
      text-transform: uppercase;
    }
    .kop-alamat {
      font-size: 9.5pt;
    }
    .title {
      text-align: center;
      font-size: 13pt;
      font-weight: bold;
      text-transform: uppercase;
      text-decoration: underline;
      margin: 10px 0 4px;
    }
    .subtitle {
      text-align: center;
      font-size: 10.5pt;
      margin-bottom: 14px;
    }
    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12px;
    }
    .meta-table td {
      padding: 3px 4px;
      vertical-align: top;
    }
    .meta-label {
      width: 185px;
    }
    .terbilang-box {
      border: 1px solid #222;
      padding: 8px 12px;
      margin: 10px 0 14px;
      background: #fafafa;
      font-style: italic;
      font-weight: bold;
    }
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
      font-size: 10.5pt;
    }
    .data-table th,
    .data-table td {
      border: 1px solid #333;
      padding: 5px 7px;
      vertical-align: top;
    }
    .data-table th {
      background: #f0f0f0;
      text-align: center;
    }
    .text-end {
      text-align: right;
    }
    .text-center {
      text-align: center;
    }
    .sign-grid {
      width: 100%;
      border-collapse: collapse;
      margin-top: 18px;
      font-size: 10.5pt;
    }
    .sign-grid td {
      width: 25%;
      text-align: center;
      vertical-align: top;
      padding: 6px 4px;
    }
    .sign-space {
      height: 58px;
    }
    .sign-name {
      font-weight: bold;
      text-decoration: underline;
    }
    @media print {
      body {
        background: #fff;
        padding: 0;
      }
      .toolbar {
        display: none;
      }
      .sheet {
        box-shadow: none;
        padding: 8mm 10mm;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a href="{{ route('spj.show', $spj) }}" class="btn">Kembali ke Detail</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>

  <div class="sheet">
    <!-- Kop Surat -->
    <table class="kop-table">
      <tr>
        @if ($instansi?->logo_path)
          <td class="kop-logo">
            <img src="{{ asset('storage/' . $instansi->logo_path) }}" alt="Logo Instansi" />
          </td>
        @endif
        <td class="kop-text">
          <div class="kop-pemda">{{ $instansi?->nama_pemda ?? 'PEMERINTAH PROVINSI KALIMANTAN SELATAN' }}</div>
          <div class="kop-dinas">{{ $instansi?->nama_dinas ?? 'DINAS KOPERASI DAN UKM' }}</div>
          <div class="kop-unit">{{ $instansi?->nama_unit ?? 'BALAI PELATIHAN KOPERASI DAN USAHA KECIL' }}</div>
          @if ($instansi?->alamat || $instansi?->telepon || $instansi?->email)
            <div class="kop-alamat">
              {{ $instansi?->alamat }}
              @if ($instansi?->telepon)
                &bull; Telp. {{ $instansi->telepon }}
              @endif
              @if ($instansi?->email)
                &bull; Email: {{ $instansi->email }}
              @endif
            </div>
          @endif
        </td>
      </tr>
    </table>

    <div class="title">KUITANSI / BUKTI PEMBAYARAN SPJ</div>
    <div class="subtitle">
      Tahun Anggaran {{ $spj->tahunAnggaran?->tahun }}
      &bull; Jenis Pembayaran: <strong>{{ $spj->jenis_pembayaran }}</strong>
      @if ($spj->metode_pembayaran)
        ({{ $spj->metode_pembayaran === 'tunai' ? 'Tunai' : 'Non Tunai' }})
      @endif
    </div>

    <table class="meta-table">
      <tr>
        <td class="meta-label">Nomor SPJ / BKU</td>
        <td style="width: 12px;">:</td>
        <td>
          <strong>{{ $spj->nomor_spj ?: '-' }}</strong>
          / No. BKU: <strong>{{ $spj->nomor_bku ?: '-' }}</strong>
        </td>
      </tr>
      <tr>
        <td class="meta-label">Tanggal SPJ / Bayar</td>
        <td>:</td>
        <td>
          {{ $spj->tanggal_spj?->translatedFormat('d F Y') ?? '-' }}
          @if ($spj->dibayar_at)
            (Dibayar: {{ $spj->dibayar_at->translatedFormat('d F Y') }})
          @endif
        </td>
      </tr>
      <tr>
        <td class="meta-label">Sub Kegiatan</td>
        <td>:</td>
        <td>{{ $spj->subKegiatan?->kode }} &ndash; {{ $spj->subKegiatan?->nama }}</td>
      </tr>
      <tr>
        <td class="meta-label">Kode Rekening</td>
        <td>:</td>
        <td>
          @if ($kodeRekenings->isNotEmpty())
            @foreach ($kodeRekenings as $rek)
              <div>{{ $rek->kode }} &ndash; {{ $rek->nama }}</div>
            @endforeach
          @else
            -
          @endif
        </td>
      </tr>
      <tr>
        <td class="meta-label">Sudah Terima Dari</td>
        <td>:</td>
        <td>Bendahara Pengeluaran Pembantu {{ $instansi?->nama_unit ?? 'Balatkop dan UK Provinsi Kalimantan Selatan' }}</td>
      </tr>
      <tr>
        <td class="meta-label">Banyaknya Uang (Bruto)</td>
        <td>:</td>
        <td><strong>Rp {{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</strong></td>
      </tr>
      <tr>
        <td class="meta-label">Untuk Pembayaran</td>
        <td>:</td>
        <td>{{ $spj->uraian }}</td>
      </tr>
    </table>

    <div class="terbilang-box">
      Terbilang: {{ $terbilang }}
    </div>

    <!-- Rincian Item Belanja -->
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 36px;">No</th>
          <th>Uraian Item Belanja</th>
          <th style="width: 90px;">Volume</th>
          <th style="width: 115px;">Harga Satuan</th>
          <th style="width: 55px;">PPN</th>
          <th style="width: 125px;">Jumlah (Rp)</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($spj->details as $detail)
          @php($rb = $detail->rincianBelanja)
          <tr>
            <td class="text-center">{{ $loop->iteration }}</td>
            <td>
              {{ $rb?->uraian ?? '-' }}
              @if ($rb?->spesifikasi)
                <br /><small>Spek: {{ $rb->spesifikasi }}</small>
              @endif
            </td>
            <td class="text-end">{{ number_format((float) $detail->volume, 2, ',', '.') }} {{ $rb?->satuan }}</td>
            <td class="text-end">{{ number_format((float) $detail->harga_satuan, 2, ',', '.') }}</td>
            <td class="text-center">{{ number_format((float) $detail->ppn_persen, 0) }}%</td>
            <td class="text-end">{{ number_format((float) $detail->jumlah, 2, ',', '.') }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <th colspan="5" class="text-end">Total Bruto</th>
          <th class="text-end">{{ number_format((float) $spj->total_bruto, 2, ',', '.') }}</th>
        </tr>
        <tr>
          <th colspan="5" class="text-end">Total Potongan Pajak</th>
          <th class="text-end">{{ number_format((float) $spj->total_pajak, 2, ',', '.') }}</th>
        </tr>
        <tr>
          <th colspan="5" class="text-end">Jumlah Bersih Diterima (Netto)</th>
          <th class="text-end">{{ number_format((float) $spj->total_netto, 2, ',', '.') }}</th>
        </tr>
      </tfoot>
    </table>

    @if ($spj->pajaks->isNotEmpty())
      <table class="data-table">
        <thead>
          <tr>
            <th style="width: 36px;">No</th>
            <th>Potongan Pajak</th>
            <th>ID Billing</th>
            <th style="width: 80px;">Tarif (%)</th>
            <th style="width: 140px;">Nominal Pajak (Rp)</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($spj->pajaks as $pajak)
            <tr>
              <td class="text-center">{{ $loop->iteration }}</td>
              <td>{{ $pajak->jenis_pajak }}</td>
              <td class="text-center">{{ $pajak->id_billing ?: '-' }}</td>
              <td class="text-end">{{ number_format((float) $pajak->persen, 2, ',', '.') }}%</td>
              <td class="text-end">{{ number_format((float) $pajak->nominal, 2, ',', '.') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    <div style="text-align: right; margin-top: 8px;">
      {{ $instansi?->kota ?? 'Banjarbaru' }}, {{ ($spj->dibayar_at ?? $spj->tanggal_spj)?->translatedFormat('d F Y') }}
    </div>

    <!-- Blok Tanda Tangan -->
    <table class="sign-grid">
      <tr>
        <td>
          Menyetujui,<br />
          Kuasa Pengguna Anggaran
          <div class="sign-space"></div>
          <div class="sign-name">{{ $kpaUser?->name ?? '....................................' }}</div>
          <div>NIP. {{ $kpaUser?->nip ?? '-' }}</div>
        </td>
        <td>
          Lunas Dibayar,<br />
          Bendahara
          <div class="sign-space"></div>
          <div class="sign-name">{{ $bendaharaUser?->name ?? '....................................' }}</div>
          <div>NIP. {{ $bendaharaUser?->nip ?? '-' }}</div>
        </td>
        <td>
          Mengetahui,<br />
          PPTK
          <div class="sign-space"></div>
          <div class="sign-name">{{ $spj->pptk?->name ?? '....................................' }}</div>
          <div>NIP. {{ $spj->pptk?->nip ?? '-' }}</div>
        </td>
        <td>
          Yang Menerima,<br />
          {{ $spj->rekanan?->jenis === 'perorangan' ? 'Penerima' : 'Pimpinan / Rekanan' }}
          <div class="sign-space"></div>
          <div class="sign-name">{{ $spj->rekanan?->nama_pimpinan ?: ($spj->rekanan?->nama_rekanan ?? '....................................') }}</div>
          <div>{{ $spj->rekanan?->nama_rekanan ?? '' }}</div>
        </td>
      </tr>
    </table>
  </div>
</body>
</html>
