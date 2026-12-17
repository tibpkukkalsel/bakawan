<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AnggaranImportController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BkuController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\KodeRekeningController;
use App\Http\Controllers\MonitoringRealisasiController;
use App\Http\Controllers\PajakController;
use App\Http\Controllers\PengaturanInstansiController;
use App\Http\Controllers\PersetujuanAnggaranController;
use App\Http\Controllers\PptkSubKegiatanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RekananController;
use App\Http\Controllers\SpjController;
use App\Http\Controllers\SpjVerifikasiController;
use App\Http\Controllers\SubKegiatanController;
use App\Http\Controllers\TahunAnggaranController;
use App\Http\Controllers\TahunAnggaranSwitchController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::post('/tahun-anggaran/switch', TahunAnggaranSwitchController::class)->name('tahun-anggaran.switch');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('tahun-anggarans', TahunAnggaranController::class)->except(['show']);
        Route::post('tahun-anggarans/{tahun_anggaran}/activate', [TahunAnggaranController::class, 'activate'])
            ->name('tahun-anggarans.activate');
        Route::post('tahun-anggarans/{tahun_anggaran}/toggle-lock', [TahunAnggaranController::class, 'toggleLock'])
            ->name('tahun-anggarans.toggle-lock');
    });

    Route::middleware('tahun_anggaran')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::middleware('role:admin')->group(function (): void {
            Route::get('pengaturan-instansi', [PengaturanInstansiController::class, 'edit'])
                ->name('pengaturan-instansi.edit');
            Route::put('pengaturan-instansi', [PengaturanInstansiController::class, 'update'])
                ->name('pengaturan-instansi.update');

            Route::resource('programs', ProgramController::class)->except(['show']);
            Route::resource('kegiatans', KegiatanController::class)->except(['show']);
            Route::resource('sub-kegiatans', SubKegiatanController::class)->except(['show']);
            Route::resource('kode-rekenings', KodeRekeningController::class)->except(['show']);

            Route::get('pptk-sub-kegiatans', [PptkSubKegiatanController::class, 'index'])
                ->name('pptk-sub-kegiatans.index');
            Route::post('pptk-sub-kegiatans/assign', [PptkSubKegiatanController::class, 'assign'])
                ->name('pptk-sub-kegiatans.assign');
            Route::delete('pptk-sub-kegiatans/{pptk_sub_kegiatan}', [PptkSubKegiatanController::class, 'destroy'])
                ->name('pptk-sub-kegiatans.destroy');

            Route::get('activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');
        });

        Route::middleware('role:admin,pptk')->group(function (): void {
            Route::resource('users', UserController::class)->except(['show']);
            Route::post('users/{user}/toggle-active', [UserController::class, 'toggleActive'])
                ->name('users.toggle-active');

            Route::prefix('anggaran')->name('anggaran.')->group(function (): void {
                Route::get('/', [AnggaranController::class, 'index'])->name('index');
                Route::post('/ajukan-kpa', [AnggaranController::class, 'ajukanKpa'])->name('ajukan-kpa');

                Route::get('/import', [AnggaranImportController::class, 'create'])->name('import.create');
                Route::post('/import/parse', [AnggaranImportController::class, 'parse'])->name('import.parse');
                Route::get('/import/preview', [AnggaranImportController::class, 'preview'])->name('import.preview');
                Route::post('/import/append', [AnggaranImportController::class, 'append'])->name('import.append');
                Route::post('/import/store', [AnggaranImportController::class, 'store'])->name('import.store');

                Route::post('/kelompok', [AnggaranController::class, 'storeKelompok'])->name('kelompok.store');
                Route::put('/kelompok/{kelompok_belanja}', [AnggaranController::class, 'updateKelompok'])->name('kelompok.update');
                Route::delete('/kelompok/{kelompok_belanja}', [AnggaranController::class, 'destroyKelompok'])->name('kelompok.destroy');

                Route::post('/keterangan', [AnggaranController::class, 'storeKeterangan'])->name('keterangan.store');
                Route::put('/keterangan/{keterangan_belanja}', [AnggaranController::class, 'updateKeterangan'])->name('keterangan.update');
                Route::delete('/keterangan/{keterangan_belanja}', [AnggaranController::class, 'destroyKeterangan'])->name('keterangan.destroy');

                Route::post('/rincian', [AnggaranController::class, 'storeRincian'])->name('rincian.store');
                Route::put('/rincian/{rincian_belanja}', [AnggaranController::class, 'updateRincian'])->name('rincian.update');
                Route::post('/rincian/{rincian_belanja}/toggle-aktif', [AnggaranController::class, 'toggleRincianAktif'])->name('rincian.toggle-aktif');
                Route::delete('/rincian/{rincian_belanja}', [AnggaranController::class, 'destroyRincian'])->name('rincian.destroy');
            });
        });

        Route::middleware('role:admin,bendahara,pptk')->group(function (): void {
            Route::resource('rekanans', RekananController::class)->except(['show']);
        });

        Route::middleware('role:kpa')->prefix('kpa')->name('kpa.')->group(function (): void {
            Route::get('persetujuan-anggaran', [PersetujuanAnggaranController::class, 'index'])
                ->name('persetujuan-anggaran');
            Route::post('persetujuan-anggaran/lock', [PersetujuanAnggaranController::class, 'lock'])
                ->name('persetujuan-anggaran.lock');
            Route::post('persetujuan-anggaran/unlock', [PersetujuanAnggaranController::class, 'unlock'])
                ->name('persetujuan-anggaran.unlock');

            Route::get('persetujuan-spj', [SpjVerifikasiController::class, 'kpaIndex'])
                ->name('persetujuan-spj');
            Route::post('persetujuan-spj/{spj}/setujui', [SpjVerifikasiController::class, 'setujuiKpa'])
                ->name('persetujuan-spj.setujui');
            Route::post('persetujuan-spj/{spj}/tolak', [SpjVerifikasiController::class, 'tolakKpa'])
                ->name('persetujuan-spj.tolak');
            Route::get('monitoring-realisasi', [MonitoringRealisasiController::class, 'index'])
                ->name('monitoring-realisasi');
        });

        Route::middleware('role:admin,kpa')->group(function (): void {
            Route::get('monitoring-realisasi', [MonitoringRealisasiController::class, 'index'])
                ->name('monitoring-realisasi.index');
            Route::get('monitoring-realisasi/cetak', [MonitoringRealisasiController::class, 'cetak'])
                ->name('monitoring-realisasi.cetak');
        });

        Route::middleware('role:admin,kpa,bendahara')->group(function (): void {
            Route::get('bku', [BkuController::class, 'index'])->name('bku.index');
            Route::get('bku/cetak', [BkuController::class, 'cetak'])->name('bku.cetak');

            Route::get('pajak', [PajakController::class, 'index'])->name('pajak.index');
            Route::get('pajak/cetak', [PajakController::class, 'cetak'])->name('pajak.cetak');
        });

        Route::middleware('role:bendahara')->prefix('bendahara')->name('bendahara.')->group(function (): void {
            Route::get('antrean-spj', [SpjVerifikasiController::class, 'bendaharaIndex'])
                ->name('antrean-spj');
            Route::post('antrean-spj/{spj}/tolak', [SpjVerifikasiController::class, 'tolakBendahara'])
                ->name('antrean-spj.tolak');
            Route::post('antrean-spj/{spj}/bayar', [SpjVerifikasiController::class, 'bayar'])
                ->name('antrean-spj.bayar');

            Route::get('bku-manual', [BkuController::class, 'index'])->name('bku-manual');
            Route::post('bku-manual', [BkuController::class, 'store'])->name('bku-manual.store');
            Route::delete('bku-manual/{bku_transaksi}', [BkuController::class, 'destroy'])->name('bku-manual.destroy');

            Route::get('rekap-pajak', [PajakController::class, 'index'])->name('rekap-pajak');
            Route::post('rekap-pajak/{spj_pajak}/setor', [PajakController::class, 'setor'])->name('rekap-pajak.setor');
        });

        Route::middleware('role:pptk')->prefix('pptk')->name('pptk.')->group(function (): void {
            Route::get('pengajuan-spj', [SpjController::class, 'index'])
                ->name('pengajuan-spj');
        });

        Route::middleware('role:staf')->prefix('staf')->name('staf.')->group(function (): void {
            Route::get('pengajuan-spj', [SpjController::class, 'index'])
                ->name('pengajuan-spj');
        });

        Route::middleware('role:pptk,staf')->prefix('spj')->name('spj.')->group(function (): void {
            Route::get('sub-kegiatan/{sub_kegiatan}/rincian', [SpjController::class, 'rincianItems'])
                ->name('rincian-items');
            Route::get('create', [SpjController::class, 'create'])->name('create');
            Route::post('/', [SpjController::class, 'store'])->name('store');
            Route::get('{spj}/edit', [SpjController::class, 'edit'])->name('edit');
            Route::put('{spj}', [SpjController::class, 'update'])->name('update');
            Route::delete('{spj}', [SpjController::class, 'destroy'])->name('destroy');
            Route::post('{spj}/ajukan', [SpjController::class, 'ajukan'])->name('ajukan');
            Route::delete('{spj}/lampiran/{lampiran}', [SpjController::class, 'destroyLampiran'])
                ->name('lampiran.destroy');
        });

        Route::middleware('role:admin,kpa,bendahara,pptk,staf')->prefix('spj')->name('spj.')->group(function (): void {
            Route::get('/', [SpjController::class, 'index'])->name('index');
            Route::get('{spj}', [SpjController::class, 'show'])->name('show');
            Route::get('{spj}/cetak', [SpjController::class, 'cetak'])->name('cetak');
        });
    });
});
