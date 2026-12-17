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
        Schema::create('spj_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')->constrained('spjs')->cascadeOnDelete();
            $table->enum('jenis_pajak', ['PPN', 'PPh 21', 'PPh 22', 'PPh 23', 'Pajak Daerah']);
            $table->string('kode_akun_pajak', 20)->nullable();
            $table->decimal('persen', 5, 2)->default(0);
            $table->decimal('nominal', 18, 2)->default(0);
            $table->string('id_billing', 30)->nullable();
            $table->string('ntpn', 30)->nullable();
            $table->date('tanggal_setor')->nullable();
            $table->enum('status_setor', ['belum_disetor', 'sudah_disetor'])->default('belum_disetor');
            $table->string('bukti_setor_path')->nullable();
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
        Schema::dropIfExists('spj_pajaks');
    }
};
