@php
  $editing = $kodeRekening ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-4">
    <label for="kode" class="form-label">Kode Rekening <span class="text-danger">*</span></label>
    <input
      type="text"
      id="kode"
      name="kode"
      class="form-control @error('kode') is-invalid @enderror"
      value="{{ old('kode', $editing?->kode) }}"
      placeholder="Contoh: 5.1.02.01.01.0024"
      maxlength="40"
      required
    />
    @error('kode')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="jenis_belanja" class="form-label">Jenis Belanja <span class="text-danger">*</span></label>
    <select id="jenis_belanja" name="jenis_belanja" class="form-select @error('jenis_belanja') is-invalid @enderror" required>
      @foreach ($jenisBelanjaOptions as $jenis)
        <option
          value="{{ $jenis }}"
          @selected(old('jenis_belanja', $editing?->jenis_belanja ?? 'Belanja Barang dan Jasa') === $jenis)
        >
          {{ $jenis }}
        </option>
      @endforeach
    </select>
    @error('jenis_belanja')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="nama" class="form-label">Nama Rekening <span class="text-danger">*</span></label>
    <input
      type="text"
      id="nama"
      name="nama"
      class="form-control @error('nama') is-invalid @enderror"
      value="{{ old('nama', $editing?->nama) }}"
      placeholder="Masukkan uraian rekening belanja"
      required
    />
    @error('nama')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>
</div>
