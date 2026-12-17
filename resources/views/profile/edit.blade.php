@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
      <li class="breadcrumb-item active" aria-current="page">Profil Saya</li>
    </ol>
  </nav>

  @if ($errors->any())
    <div class="alert alert-danger">
      <div class="fw-bold mb-1">Periksa kembali isian profil:</div>
      <ul class="mb-0 small">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form
    id="profile-update-form"
    method="POST"
    action="{{ route('profile.update') }}"
    enctype="multipart/form-data"
    onsubmit="return confirmActionForm(event, this, { title: 'Simpan Perubahan Profil?', text: 'Perubahan foto profil atau password akan disimpan.', icon: 'question', confirmColor: '#59c7d8', confirmText: 'Ya, Simpan' });"
  >
    @csrf
    @method('PUT')

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="card shadow-sm h-100">
          <div class="card-header border-bottom py-3">
            <h5 class="mb-0 fw-bold">Foto Profil</h5>
            <small class="text-muted">JPG, JPEG, PNG, atau WEBP (maks 2 MB)</small>
          </div>
          <div class="card-body pt-4 text-center">
            <div class="mb-3">
              <img
                id="profile-avatar-preview"
                src="{{ $user->avatarUrl() }}"
                alt="{{ $user->name }}"
                class="rounded-circle border shadow-sm"
                style="width: 128px; height: 128px; object-fit: cover;"
              />
            </div>

            <h6 class="fw-bold mb-1">{{ $user->name }}</h6>
            <div class="mb-2">
              <span class="badge bg-label-primary text-uppercase">{{ $user->role }}</span>
            </div>
            @if ($user->jabatan)
              <div class="small text-muted mb-3">{{ $user->jabatan }}</div>
            @endif

            <div class="text-start mt-3">
              <label for="foto_profil" class="form-label">Unggah Foto Baru</label>
              <input
                type="file"
                id="foto_profil"
                name="foto_profil"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                class="form-control @error('foto_profil') is-invalid @enderror"
              />
              @error('foto_profil')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            @if ($user->foto_profil_path)
              <button
                type="button"
                class="btn btn-sm btn-outline-danger w-100 mt-3"
                onclick="window.submitDeleteFotoProfil()"
              >
                <i class="bx bx-trash me-1"></i> Hapus Foto Profil
              </button>
            @endif
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card shadow-sm h-100">
          <div class="card-header border-bottom py-3">
            <h5 class="mb-0 fw-bold">Informasi Akun &amp; Keamanan</h5>
            <small class="text-muted">Nama, email, dan NIP dikelola oleh Admin dan tidak dapat diubah sendiri</small>
          </div>

          <div class="card-body pt-4">
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input
                  type="text"
                  class="form-control bg-light"
                  value="{{ $user->name }}"
                  readonly
                  disabled
                />
              </div>

              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input
                  type="email"
                  class="form-control bg-light"
                  value="{{ $user->email }}"
                  readonly
                  disabled
                />
              </div>

              <div class="col-md-6">
                <label class="form-label">NIP</label>
                <input
                  type="text"
                  class="form-control bg-light"
                  value="{{ $user->nip ?: '-' }}"
                  readonly
                  disabled
                />
              </div>

              <div class="col-md-6">
                <label class="form-label">Jabatan &amp; Role</label>
                <input
                  type="text"
                  class="form-control bg-light"
                  value="{{ trim(($user->jabatan ? $user->jabatan . ' - ' : '') . strtoupper($user->role)) }}"
                  readonly
                  disabled
                />
              </div>
            </div>

            <hr class="my-4" />

            <h6 class="fw-bold mb-1">Ubah Password</h6>
            <p class="text-muted small mb-3">Kosongkan kolom di bawah jika hanya ingin mengganti foto profil.</p>

            <div class="row g-3">
              <div class="col-md-12">
                <label for="current_password" class="form-label">Password Saat Ini</label>
                <div class="input-group">
                  <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    class="form-control @error('current_password') is-invalid @enderror"
                    placeholder="Masukkan password saat ini"
                  />
                  <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="current_password" title="Tampilkan / Sembunyikan">
                    <i class="bx bx-hide"></i>
                  </button>
                  @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              </div>

              <div class="col-md-6">
                <label for="password" class="form-label">Password Baru</label>
                <div class="input-group">
                  <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Minimal 6 karakter"
                  />
                  <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="password" title="Tampilkan / Sembunyikan">
                    <i class="bx bx-hide"></i>
                  </button>
                  @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              </div>

              <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                <div class="input-group">
                  <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="form-control"
                    placeholder="Ulangi password baru"
                  />
                  <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="password_confirmation" title="Tampilkan / Sembunyikan">
                    <i class="bx bx-hide"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="card-footer border-top d-flex justify-content-end gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary">
              <i class="bx bx-save me-1"></i> Simpan Perubahan
            </button>
          </div>
        </div>
      </div>
    </div>
  </form>

  @if ($user->foto_profil_path)
    <form id="delete-foto-profil-form" method="POST" action="{{ route('profile.update') }}" class="d-none">
      @csrf
      @method('PUT')
      <input type="hidden" name="hapus_foto_profil" value="1" />
    </form>
  @endif
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const fileInput = document.getElementById('foto_profil');
      const previewImg = document.getElementById('profile-avatar-preview');

      if (fileInput && previewImg) {
        fileInput.addEventListener('change', function () {
          const file = this.files && this.files[0];
          if (! file) {
            return;
          }
          const reader = new FileReader();
          reader.onload = function (e) {
            if (e.target && e.target.result) {
              previewImg.src = e.target.result;
            }
          };
          reader.readAsDataURL(file);
        });
      }

      document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const targetId = this.getAttribute('data-target');
          const input = targetId ? document.getElementById(targetId) : null;
          const icon = this.querySelector('i');
          if (! input) {
            return;
          }
          const show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          if (icon) {
            icon.classList.toggle('bx-hide', ! show);
            icon.classList.toggle('bx-show', show);
          }
        });
      });

      window.submitDeleteFotoProfil = function () {
        const form = document.getElementById('delete-foto-profil-form');
        if (! form) {
          return;
        }
        if (window.Swal) {
          Swal.fire({
            target: document.body,
            title: 'Hapus Foto Profil?',
            text: 'Foto profil kustom akan dihapus dan dikembalikan ke avatar default.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus Foto',
            cancelButtonText: 'Batal',
          }).then(function (result) {
            if (result.isConfirmed) {
              form.submit();
            }
          });
        } else if (confirm('Hapus foto profil ini?')) {
          form.submit();
        }
      };
    });
  </script>
@endpush
