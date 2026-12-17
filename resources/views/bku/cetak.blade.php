<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Cetak BKU - TA {{ $tahunAnggaran->tahun }}</title>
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
    .kop-alamat { font-size: 9pt; }
    .title { text-align: center; font-size: 12.5pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; margin-top: 8px; }
    .subtitle { text-align: center; font-size: 10pt; margin-bottom: 14px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.8pt; }
    table.data th, table.data td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
    table.data th { background: #f0f0f0; text-align: center; }
    .text-end { text-align: right; }
    .text-center { text-align: center; }
    .summary-box { width: 380px; border-collapse: collapse; margin-bottom: 18px; font-size: 10pt; }
    .summary-box td { border: 1px solid #333; padding: 4px 8px; }
    .sign-grid { width: 100%; border-collapse: collapse; margin-top: 16px; }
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
    <a href="{{ route('bku.index', array_filter($filters)) }}" class="btn">Kembali</a>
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
          @if ($instansi?->alamat)
            <div class="kop-alamat">{{ $instansi->alamat }}</div>
          @endif
        </td>
      </tr>
    </table>

    <div class="title">BUKU KAS UMUM (BKU) BENDAHARA</div>
    <div class="subtitle">
      Tahun Anggaran {{ $tahunAnggaran->tahun }}
      @if (($filters['tanggal_dari'] ?? '') !== '' || ($filters['tanggal_sampai'] ?? '') !== '')
        &bull; Periode:
        {{ ($filters['tanggal_dari'] ?? '') !== '' ? \Carbon\Carbon::parse($filters['tanggal_dari'])->format('d/m/Y') : 'Awal' }}
        s.d.
        {{ ($filters['tanggal_sampai'] ?? '') !== '' ? \Carbon\Carbon::parse($filters['tanggal_sampai'])->format('d/m/Y') : 'Akhir' }}
      @elseif ($filters['bulan'])
        &bull; Bulan: {{ \Carbon\Carbon::create(2026, (int) $filters['bulan'], 1)->translatedFormat('F') }}
      @else
        &bull; Periode: Seluruh Bulan
      @endif
      @if (($filters['search'] ?? '') !== '')
        &bull; Pencarian: "{{ $filters['search'] }}"
      @endif
    </div>

    <table class="data">
      <thead>
        <tr>
          <th style="width: 78px;">Tanggal</th>
          <th style="width: 95px;">No. BKU</th>
          <th style="width: 110px;">No. Bukti</th>
          <th>Uraian</th>
          <th style="width: 60px;">Kanal</th>
          <th style="width: 115px;">Penerimaan (Rp)</th>
          <th style="width: 115px;">Pengeluaran (Rp)</th>
          <th style="width: 120px;">Saldo (Rp)</th>
        </tr>
      </thead>
      <tbody>
        @if (($filters['search'] ?? '') === '' && ($filters['bulan'] || ($filters['tanggal_dari'] ?? '') !== ''))
          <tr>
            <td colspan="7"><strong>{{ $filters['bulan'] ? 'Saldo Awal Bulan Sebelumnya' : 'Saldo Awal Periode Sebelumnya' }}</strong></td>
            <td class="text-end"><strong>{{ number_format($ledger['saldo_awal'], 2, ',', '.') }}</strong></td>
          </tr>
        @endif
        @forelse ($ledger['rows'] as $row)
          <tr>
            <td class="text-center">{{ $row->tanggal?->format('d/m/Y') }}</td>
            <td>{{ $row->nomor_bku }}</td>
            <td>{{ $row->nomor_bukti ?: '-' }}</td>
            <td>{{ $row->uraian }}</td>
            <td class="text-center">{{ strtoupper($row->kanal_kas) }}</td>
            <td class="text-end">{{ (float) $row->penerimaan > 0 ? number_format((float) $row->penerimaan, 2, ',', '.') : '-' }}</td>
            <td class="text-end">{{ (float) $row->pengeluaran > 0 ? number_format((float) $row->pengeluaran, 2, ',', '.') : '-' }}</td>
            <td class="text-end">{{ number_format((float) $row->saldo_berjalan, 2, ',', '.') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="text-center">Tidak ada transaksi pada periode ini.</td>
          </tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr>
          <th colspan="5" class="text-end">Total</th>
          <th class="text-end">{{ number_format($ledger['total_penerimaan'], 2, ',', '.') }}</th>
          <th class="text-end">{{ number_format($ledger['total_pengeluaran'], 2, ',', '.') }}</th>
          <th class="text-end">{{ number_format($ledger['saldo_akhir'], 2, ',', '.') }}</th>
        </tr>
      </tfoot>
    </table>

    <table class="summary-box">
      <tr>
        <td colspan="2" style="background: #f0f0f0;"><strong>Rincian Saldo Kas Akhir Tahun Anggaran {{ $tahunAnggaran->tahun }}</strong></td>
      </tr>
      <tr>
        <td>Saldo Rekening Bank</td>
        <td class="text-end">Rp {{ number_format($saldo['saldo_bank'], 2, ',', '.') }}</td>
      </tr>
      <tr>
        <td>Saldo Kas Tunai</td>
        <td class="text-end">Rp {{ number_format($saldo['saldo_tunai'], 2, ',', '.') }}</td>
      </tr>
      <tr>
        <td><strong>Total Saldo Kas Bendahara</strong></td>
        <td class="text-end"><strong>Rp {{ number_format($saldo['total_kas'], 2, ',', '.') }}</strong></td>
      </tr>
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
