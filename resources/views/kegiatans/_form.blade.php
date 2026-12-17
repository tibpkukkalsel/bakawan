@php
  $editing = $kegiatan ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-12">
    <label for="program_id" class="form-label">Program Induk <span class="text-danger">*</span></label>
    <select id="program_id" name="program_id" class="form-select @error('program_id') is-invalid @enderror" required>
      <option value="">-- Pilih Program --</option>
      @foreach ($programs as $prog)
        <option value="{{ $prog->id }}" @selected((int) old('program_id', $editing?->program_id) === $prog->id)>
          {{ $prog->kode }} - {{ $prog->nama }}
        </option>
      @endforeach
    </select>
    @error('program_id')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="kode" class="form-label">Kode Kegiatan <span class="text-danger">*</span></label>
    <input
      type="text"
      id="kode"
      name="kode"
      class="form-control @error('kode') is-invalid @enderror"
      value="{{ old('kode', $editing?->kode) }}"
      placeholder="Contoh: 2.17.07.1.01"
      maxlength="30"
      required
    />
    @error('kode')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-8">
    <label for="nama" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
    <input
      type="text"
      id="nama"
      name="nama"
      class="form-control @error('nama') is-invalid @enderror"
      value="{{ old('nama', $editing?->nama) }}"
      placeholder="Masukkan nama kegiatan"
      required
    />
    @error('nama')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>
