@php
  $editing = $program ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-4">
    <label for="kode" class="form-label">Kode Program <span class="text-danger">*</span></label>
    <input
      type="text"
      id="kode"
      name="kode"
      class="form-control @error('kode') is-invalid @enderror"
      value="{{ old('kode', $editing?->kode) }}"
      placeholder="Contoh: 2.17.07"
      maxlength="30"
      required
    />
    @error('kode')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-8">
    <label for="nama" class="form-label">Nama Program <span class="text-danger">*</span></label>
    <input
      type="text"
      id="nama"
      name="nama"
      class="form-control @error('nama') is-invalid @enderror"
      value="{{ old('nama', $editing?->nama) }}"
      placeholder="Masukkan nama program"
      required
    />
    @error('nama')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>
