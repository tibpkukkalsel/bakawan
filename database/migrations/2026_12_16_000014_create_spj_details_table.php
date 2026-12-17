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
        Schema::create('spj_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')->constrained('spjs')->cascadeOnDelete();
            $table->foreignId('rincian_belanja_id')->constrained('rincian_belanjas')->restrictOnDelete();
            $table->decimal('volume', 12, 2)->default(0);
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('ppn_persen', 5, 2)->default(0);
            $table->decimal('jumlah', 18, 2)->default(0);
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
        Schema::dropIfExists('spj_details');
    }
};
