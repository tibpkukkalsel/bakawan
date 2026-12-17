<?php

namespace Database\Seeders;

use App\Models\PengaturanInstansi;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        PengaturanInstansi::query()->firstOrCreate(
            ['nama_unit' => 'Balai Pelatihan Koperasi dan Usaha Kecil Provinsi Kalimantan Selatan'],
            [
                'nama_pemda' => 'Pemerintah Provinsi Kalimantan Selatan',
                'nama_dinas' => 'Dinas Koperasi dan UKM Provinsi Kalimantan Selatan',
                'alamat' => 'Jl. A. Yani Km. 21, Landasan Ulin, Kota Banjarbaru',
                'kota' => 'Banjarbaru',
            ],
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@bakawan.kalselprov.go.id'],
            [
                'name' => 'Administrator BAKAWAN',
                'nip' => '199001012020011001',
                'jabatan' => 'Admin Sistem',
                'role' => 'admin',
                'is_aktif' => true,
                'password' => 'password',
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'kpa@bakawan.kalselprov.go.id'],
            [
                'name' => 'Kepala Balai (KPA)',
                'nip' => '198002022010011002',
                'jabatan' => 'Kuasa Pengguna Anggaran',
                'role' => 'kpa',
                'is_aktif' => true,
                'password' => 'password',
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'bendahara@bakawan.kalselprov.go.id'],
            [
                'name' => 'Bendahara Pengeluaran Pembantu',
                'nip' => '198803032015012003',
                'jabatan' => 'Bendahara Pengeluaran Pembantu',
                'role' => 'bendahara',
                'is_aktif' => true,
                'password' => 'password',
            ],
        );

        $pptk = User::query()->firstOrCreate(
            ['email' => 'pptk@bakawan.kalselprov.go.id'],
            [
                'name' => 'PPTK Pelatihan Koperasi',
                'nip' => '198504042012011004',
                'jabatan' => 'Pejabat Pelaksana Teknis Kegiatan',
                'role' => 'pptk',
                'is_aktif' => true,
                'password' => 'password',
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'staf@bakawan.kalselprov.go.id'],
            [
                'name' => 'Staf Administrasi SPJ',
                'nip' => '199505052022012005',
                'jabatan' => 'Staf Pengadministrasi Keuangan',
                'role' => 'staf',
                'pptk_id' => $pptk->id,
                'is_aktif' => true,
                'password' => 'password',
            ],
        );

        TahunAnggaran::query()->firstOrCreate(
            ['tahun' => 2026],
            [
                'status' => 'draft',
                'is_aktif' => true,
                'created_by' => $admin->id,
            ],
        );
    }
}
