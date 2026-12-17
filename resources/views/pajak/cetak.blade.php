<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Buku Pembantu Pajak - TA {{ $tahunAnggaran->tahun }}</title>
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
    .text-end { text-align: right; }
    .text-center { text-align: center; }
    .sign-grid { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .sign-grid td { width: 50%; text-align: center; vertical-align: top; }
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
    <a href="{{ route('pajak.index', array_filter($filters)) }}" class="btn">Kembali</a>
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

    <div class="title">BUKU PEMBANTU PAJAK</div>
    <div class="subtitle">
      Tahun Anggaran {{ $tahunAnggaran->tahun }}
      @if ($filters['bulan'])
        &bull; Bulan: {{ \Carbon\Carbon::create(2026, (int) $filters['bulan'], 1)->translatedFormat('F') }}
      @endif
      @if ($filters['jenis_pajak'])
        &bull; Jenis: {{ $filters['jenis_pajak'] }}
      @endif
    </div>

    <table class="data">
      <thead>
        <tr>
          <th style="width: 36px;">No</th>
          <th style="width: 110px;">Nomor SPJ</th>
          <th>Uraian SPJ</th>
          <th style="width: 90px;">Jenis Pajak</th>
          <th style="width: 115px;">ID Billing</th>
          <th style="width: 115px;">NTPN</th>
          <th style="width: 82px;">Tgl Setor</th>
          <th style="width: 115px;">Nominal (Rp)</th>
          <th style="width: 95px;">Status</th>
        </tr>
      </thead>
      <tbody>
        @php($totalList = 0.0)
        @forelse ($pajaks as $pajak)
          @php($totalList += (float) $pajak->nominal)
          <tr>
            <td class="text-center">{{ $loop->iteration }}</td>
            <td>{{ $pajak->spj->nomor_spj ?: '-' }}</td>
            <td>{{ $pajak->spj->uraian }}</td>
            <td class="text-center">{{ $pajak->jenis_pajak }}</td>
            <td>{{ $pajak->id_billing ?: '-' }}</td>
            <td>{{ $pajak->ntpn ?: '-' }}</td>
            <td class="text-center">{{ $pajak->tanggal_setor?->format('d/m/Y') ?? '-' }}</td>
            <td class="text-end">{{ number_format((float) $pajak->nominal, 2, ',', '.') }}</td>
            <td class="text-center">{{ $pajak->status_setor === 'sudah_disetor' ? 'Sudah Disetor' : 'Belum Disetor' }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="text-center">Tidak ada data pajak pada filter ini.</td>
          </tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr>
          <th colspan="7" class="text-end">Total Nominal Pajak</th>
          <th class="text-end">{{ number_format($totalList, 2, ',', '.') }}</th>
          <th></th>
        </tr>
      </tfoot>
    </table>

    <div class="text-end" style="margin-bottom: 10px;">
      {{ $instansi?->kota ?? 'Banjarbaru' }}, {{ now()->translatedFormat('d F Y') }}
    </div>

    <table class="sign-grid">
      <tr>
        <td>
          Mengetahui,<br />Kuasa Pengguna Anggaran
          <div class="sign-space"></div>
          <div class="sign-name">{{ $kpaUser?->name ?? '....................................' }}</div>
          <div>NIP. {{ $kpaUser?->nip ?? '-' }}</div>
        </td>
        <td>
          Bendahara Pengeluaran
          <div class="sign-space"></div>
          <div class="sign-name">{{ $bendaharaUser?->name ?? '....................................' }}</div>
          <div>NIP. {{ $bendaharaUser?->nip ?? '-' }}</div>
        </td>
      </tr>
    </table>
  </div>
</body>
</html>
