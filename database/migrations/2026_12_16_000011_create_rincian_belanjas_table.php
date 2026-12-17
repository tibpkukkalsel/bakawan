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
        Schema::create('rincian_belanjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keterangan_belanja_id')->constrained('keterangan_belanjas')->cascadeOnDelete();
            $table->string('uraian');
            $table->text('spesifikasi')->nullable();
            $table->string('koefisien_teks', 100)->nullable();
            $table->decimal('volume', 12, 2)->default(0);
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('ppn_persen', 5, 2)->default(0);
            $table->decimal('jumlah', 18, 2)->default(0);
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_aktif')->default(true);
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
        Schema::dropIfExists('rincian_belanjas');
    }
};
