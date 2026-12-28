<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable karena UMKM lama belum punya data ini; kewajiban mengisi
        // ditegakkan di validasi pendaftaran, profil, dan penambahan produk.
        Schema::table('umkm_profiles', function (Blueprint $table) {
            $table->string('bank_name', 60)->nullable()->after('instagram');
            // Disimpan terenkripsi, sehingga lebih panjang dari nomor aslinya.
            $table->text('bank_account_number')->nullable()->after('bank_name');
            $table->string('bank_account_holder', 120)->nullable()->after('bank_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('umkm_profiles', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account_number', 'bank_account_holder']);
        });
    }
};
