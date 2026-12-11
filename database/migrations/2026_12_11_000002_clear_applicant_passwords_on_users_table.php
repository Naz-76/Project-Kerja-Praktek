<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Kosongkan kolom password untuk seluruh akun pendaftar (Google SSO),
     * sementara password akun admin tetap dipertahankan.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'pendaftar')
            ->update(['password' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Password pendaftar tidak perlu dikembalikan karena autentikasi pendaftar menggunakan Google SSO.
    }
};
