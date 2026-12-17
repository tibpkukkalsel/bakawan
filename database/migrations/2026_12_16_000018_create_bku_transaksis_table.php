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
        Schema::create('bku_transaksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggarans')->restrictOnDelete();
            $table->string('nomor_bku', 50);
            $table->date('tanggal');
            $table->enum('jenis_transaksi', ['sp2d_masuk', 'tarik_tunai', 'setor_bank', 'bayar_spj', 'pungut_pajak', 'setor_pajak', 'pengembalian_sts']);
            $table->enum('sumber_dana_kas', ['UP', 'GU', 'TU', 'LS'])->nullable();
            $table->enum('kanal_kas', ['bank', 'tunai']);
            $table->decimal('penerimaan', 18, 2)->default(0);
            $table->decimal('pengeluaran', 18, 2)->default(0);
            $table->foreignId('spj_id')->nullable()->constrained('spjs')->restrictOnDelete();
            $table->foreignId('spj_pajak_id')->nullable()->constrained('spj_pajaks')->restrictOnDelete();
            $table->string('nomor_bukti', 100)->nullable();
            $table->text('uraian');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bku_transaksis');
    }
};
