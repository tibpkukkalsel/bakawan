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
        Schema::create('tahun_anggarans', function (Blueprint $table) {
            $table->id();
            $table->year('tahun')->unique();
            $table->string('nomor_dpa', 100)->nullable();
            $table->date('tanggal_dpa')->nullable();
            $table->enum('status', ['draft', 'menunggu_kpa', 'terkunci', 'edit'])->default('draft');
            $table->timestamp('locked_at')->nullable();
            $table->string('catatan_lock')->nullable();
            $table->boolean('is_aktif')->default(false);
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
        Schema::dropIfExists('tahun_anggarans');
    }
};
