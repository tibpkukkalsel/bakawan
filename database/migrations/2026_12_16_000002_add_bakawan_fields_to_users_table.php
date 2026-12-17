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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('name');
            $table->string('jabatan', 150)->nullable()->after('nip');
            $table->enum('role', ['admin', 'kpa', 'bendahara', 'pptk', 'staf'])->default('staf')->after('jabatan');
            $table->foreignId('pptk_id')->nullable()->after('role')->constrained('users')->nullOnDelete();
            $table->boolean('is_aktif')->default(true)->after('pptk_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pptk_id');
            $table->dropColumn(['nip', 'jabatan', 'role', 'is_aktif']);
        });
    }
};
