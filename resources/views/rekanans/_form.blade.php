@php
  $editingRekanan = $rekanan ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-6">
    <label for="nama_rekanan" class="form-label">Nama Rekanan <span class="text-danger">*</span></label>
    <input
      type="text"
      id="nama_rekanan"
      name="nama_rekanan"
      class="form-control @error('nama_rekanan') is-invalid @enderror"
      value="{{ old('nama_rekanan', $editingRekanan?->nama_rekanan) }}"
      required
    />
    @error('nama_rekanan')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-3">
    <label for="jenis" class="form-label">Jenis <span class="text-danger">*</span></label>
    <select id="jenis" name="jenis" class="form-select @error('jenis') is-invalid @enderror" required>
      <option value="toko_cv" @selected(old('jenis', $editingRekanan?->jenis ?? 'toko_cv') === 'toko_cv')>Toko / CV / PT</option>
      <option value="perorangan" @selected(old('jenis', $editingRekanan?->jenis) === 'perorangan')>Perorangan</option>
    </select>
    @error('jenis')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-3">
    <label for="npwp" class="form-label">NPWP</label>
    <input
      type="text"
      id="npwp"
      name="npwp"
      class="form-control @error('npwp') is-invalid @enderror"
      value="{{ old('npwp', $editingRekanan?->npwp) }}"
    />
    @error('npwp')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="nama_pimpinan" class="form-label">Nama Pimpinan / Pemilik</label>
    <input
      type="text"
      id="nama_pimpinan"
      name="nama_pimpinan"
      class="form-control @error('nama_pimpinan') is-invalid @enderror"
      value="{{ old('nama_pimpinan', $editingRekanan?->nama_pimpinan) }}"
    />
    @error('nama_pimpinan')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="nama_bank" class="form-label">Nama Bank</label>
    <input
      type="text"
      id="nama_bank"
      name="nama_bank"
      class="form-control @error('nama_bank') is-invalid @enderror"
      value="{{ old('nama_bank', $editingRekanan?->nama_bank) }}"
    />
    @error('nama_bank')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="no_rekening" class="form-label">Nomor Rekening</label>
    <input
      type="text"
      id="no_rekening"
      name="no_rekening"
      class="form-control @error('no_rekening') is-invalid @enderror"
      value="{{ old('no_rekening', $editingRekanan?->no_rekening) }}"
    />
    @error('no_rekening')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="atas_nama_rekening" class="form-label">Atas Nama Rekening</label>
    <input
      type="text"
      id="atas_nama_rekening"
      name="atas_nama_rekening"
      class="form-control @error('atas_nama_rekening') is-invalid @enderror"
      value="{{ old('atas_nama_rekening', $editingRekanan?->atas_nama_rekening) }}"
    />
    @error('atas_nama_rekening')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12">
    <label for="alamat" class="form-label">Alamat</label>
    <textarea id="alamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $editingRekanan?->alamat) }}</textarea>
    @error('alamat')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>
