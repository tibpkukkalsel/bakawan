@php
  $editing = $subKegiatan ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-12">
    <label for="kegiatan_id" class="form-label">Kegiatan Induk <span class="text-danger">*</span></label>
    <select id="kegiatan_id" name="kegiatan_id" class="form-select @error('kegiatan_id') is-invalid @enderror" required>
      <option value="">-- Pilih Kegiatan --</option>
      @foreach ($kegiatans as $keg)
        <option value="{{ $keg->id }}" @selected((int) old('kegiatan_id', $editing?->kegiatan_id) === $keg->id)>
          {{ $keg->kode }} - {{ $keg->nama }}
        </option>
      @endforeach
    </select>
    @error('kegiatan_id')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="kode" class="form-label">Kode Sub Kegiatan <span class="text-danger">*</span></label>
    <input
      type="text"
      id="kode"
      name="kode"
      class="form-control @error('kode') is-invalid @enderror"
      value="{{ old('kode', $editing?->kode) }}"
      placeholder="Contoh: 2.17.07.1.01.0001"
      maxlength="35"
      required
    />
    @error('kode')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-8">
    <label for="nama" class="form-label">Nama Sub Kegiatan <span class="text-danger">*</span></label>
    <textarea
      id="nama"
      name="nama"
      rows="2"
      class="form-control @error('nama') is-invalid @enderror"
      placeholder="Masukkan uraian nama sub kegiatan"
      required
    >{{ old('nama', $editing?->nama) }}</textarea>
    @error('nama')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>
