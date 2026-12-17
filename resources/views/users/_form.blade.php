@php
  $isAdmin = auth()->user()->role === 'admin';
  $editingUser = $user ?? null;
  $selectedRole = old('role', $editingUser?->role ?? ($isAdmin ? 'staf' : 'staf'));
@endphp

<div class="row g-3">
  <div class="col-md-6">
    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
    <input
      type="text"
      id="name"
      name="name"
      class="form-control @error('name') is-invalid @enderror"
      value="{{ old('name', $editingUser?->name) }}"
      required
    />
    @error('name')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
    <input
      type="email"
      id="email"
      name="email"
      class="form-control @error('email') is-invalid @enderror"
      value="{{ old('email', $editingUser?->email) }}"
      required
    />
    @error('email')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="nip" class="form-label">NIP</label>
    <input
      type="text"
      id="nip"
      name="nip"
      class="form-control @error('nip') is-invalid @enderror"
      value="{{ old('nip', $editingUser?->nip) }}"
    />
    @error('nip')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="jabatan" class="form-label">Jabatan</label>
    <input
      type="text"
      id="jabatan"
      name="jabatan"
      class="form-control @error('jabatan') is-invalid @enderror"
      value="{{ old('jabatan', $editingUser?->jabatan) }}"
    />
    @error('jabatan')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
    @if ($isAdmin)
      <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
        @foreach (['admin', 'kpa', 'bendahara', 'pptk', 'staf'] as $roleOption)
          <option value="{{ $roleOption }}" @selected($selectedRole === $roleOption)>
            {{ strtoupper($roleOption) }}
          </option>
        @endforeach
      </select>
    @else
      <input type="hidden" name="role" value="staf" />
      <input type="text" class="form-control" value="STAF" disabled />
    @endif
    @error('role')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6" id="pptk-wrapper">
    <label for="pptk_id" class="form-label">PPTK Atasan (khusus Staf)</label>
    @if ($isAdmin)
      <select id="pptk_id" name="pptk_id" class="form-select @error('pptk_id') is-invalid @enderror">
        <option value="">-- Pilih PPTK --</option>
        @foreach ($pptks as $pptkOption)
          <option value="{{ $pptkOption->id }}" @selected((int) old('pptk_id', $editingUser?->pptk_id) === $pptkOption->id)>
            {{ $pptkOption->name }}
          </option>
        @endforeach
      </select>
    @else
      <input type="hidden" name="pptk_id" value="{{ auth()->id() }}" />
      <input type="text" class="form-control" value="{{ auth()->user()->name }}" disabled />
    @endif
    @error('pptk_id')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="password" class="form-label">
      Password
      @if ($editingUser)
        <small class="text-muted">(kosongkan jika tidak diubah)</small>
      @else
        <span class="text-danger">*</span>
      @endif
    </label>
    <input
      type="password"
      id="password"
      name="password"
      class="form-control @error('password') is-invalid @enderror"
      {{ $editingUser ? '' : 'required' }}
    />
    @error('password')
      <div class="invalid-feedback">{{ $message }}</div>
    @enderror
  </div>

  <div class="col-md-6">
    <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
    <input
      type="password"
      id="password_confirmation"
      name="password_confirmation"
      class="form-control"
      {{ $editingUser ? '' : 'required' }}
    />
  </div>

  <div class="col-12">
    <div class="form-check form-switch">
      <input
        class="form-check-input"
        type="checkbox"
        id="is_aktif"
        name="is_aktif"
        value="1"
        @checked(old('is_aktif', $editingUser?->is_aktif ?? true))
        @disabled($editingUser && $editingUser->id === auth()->id())
      />
      <label class="form-check-label" for="is_aktif">Akun Aktif (nonaktifkan tanpa menghapus arsip)</label>
    </div>
  </div>
</div>

@if ($isAdmin)
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('role');
        const pptkWrapper = document.getElementById('pptk-wrapper');

        function togglePptk() {
          pptkWrapper.style.display = roleSelect.value === 'staf' ? 'block' : 'none';
        }

        roleSelect.addEventListener('change', togglePptk);
        togglePptk();
      });
    </script>
  @endpush
@endif
