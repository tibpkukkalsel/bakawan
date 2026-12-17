<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kode_rekenings', function (Blueprint $table) {
            $table->dropColumn('level');
            $table->enum('jenis_belanja', [
                'Belanja Pegawai',
                'Belanja Barang dan Jasa',
                'Belanja Modal',
                'Belanja Lainnya',
            ])->default('Belanja Barang dan Jasa')->after('nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kode_rekenings', function (Blueprint $table) {
            $table->dropColumn('jenis_belanja');
            $table->tinyInteger('level')->default(6)->after('nama');
        });
    }
};
