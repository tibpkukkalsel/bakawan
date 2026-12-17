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
        Schema::create('spjs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggarans')->restrictOnDelete();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatans')->restrictOnDelete();
            $table->foreignId('pptk_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rekanan_id')->nullable()->constrained('rekanans')->restrictOnDelete();
            $table->string('nomor_spj', 100)->nullable();
            $table->string('nomor_bku', 50)->nullable();
            $table->date('tanggal_spj');
            $table->text('uraian');
            $table->enum('jenis_pembayaran', ['UP', 'GU', 'TU', 'LS'])->default('GU');
            $table->enum('metode_pembayaran', ['tunai', 'non_tunai'])->nullable();
            $table->decimal('total_bruto', 18, 2)->default(0);
            $table->decimal('total_pajak', 18, 2)->default(0);
            $table->decimal('total_netto', 18, 2)->default(0);
            $table->enum('status', ['draft', 'diajukan_kpa', 'ditolak_kpa', 'disetujui_kpa', 'ditolak_bendahara', 'dibayar'])->default('draft');
            $table->timestamp('disetujui_kpa_at')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->foreignId('dibayar_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spjs');
    }
};
