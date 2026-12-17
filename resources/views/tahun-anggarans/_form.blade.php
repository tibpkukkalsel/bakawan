@php
  $editingTahun = $tahunAnggaran ?? null;
@endphp

<div class="row g-3">
  <div class="col-md-4">
    <label for="tahun" class="form-label">Tahun <span class="text-danger">*</span></label>
    <input
      type="number"
      id="tahun"
      name="tahun"
      class="form-control @error('tahun') is-invalid @enderror"
      value="{{ old('tahun', $editingTahun?->tahun ?? date('Y')) }}"
      min="2020"
      max="2100"
      required
    />
    @error('tahun')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="nomor_dpa" class="form-label">Nomor DPA</label>
    <input
      type="text"
      id="nomor_dpa"
      name="nomor_dpa"
      class="form-control @error('nomor_dpa') is-invalid @enderror"
      value="{{ old('nomor_dpa', $editingTahun?->nomor_dpa) }}"
      placeholder="Kosongkan jika masih RKA"
    />
    @error('nomor_dpa')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-4">
    <label for="tanggal_dpa" class="form-label">Tanggal DPA</label>
    <input
      type="date"
      id="tanggal_dpa"
      name="tanggal_dpa"
      class="form-control @error('tanggal_dpa') is-invalid @enderror"
      value="{{ old('tanggal_dpa', $editingTahun?->tanggal_dpa?->format('Y-m-d')) }}"
    />
    @error('tanggal_dpa')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="status" class="form-label">Status Anggaran <span class="text-danger">*</span></label>
    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
      @foreach (['draft' => 'Draft', 'menunggu_kpa' => 'Menunggu KPA', 'terkunci' => 'Terkunci', 'edit' => 'Edit / Pergeseran'] as $value => $label)
        <option value="{{ $value }}" @selected(old('status', $editingTahun?->status ?? 'draft') === $value)>
          {{ $label }}
        </option>
      @endforeach
    </select>
    @error('status')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="catatan_lock" class="form-label">Catatan Lock / Pergeseran</label>
    <input
      type="text"
      id="catatan_lock"
      name="catatan_lock"
      class="form-control @error('catatan_lock') is-invalid @enderror"
      value="{{ old('catatan_lock', $editingTahun?->catatan_lock) }}"
    />
    @error('catatan_lock')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-12">
    <div class="form-check form-switch">
      <input
        class="form-check-input"
        type="checkbox"
        id="is_aktif"
        name="is_aktif"
        value="1"
        @checked(old('is_aktif', $editingTahun?->is_aktif ?? false))
      />
      <label class="form-check-label" for="is_aktif">Jadikan Tahun Anggaran Aktif</label>
    </div>
  </div>
</div>
