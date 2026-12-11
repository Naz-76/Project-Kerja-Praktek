<?php

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom blind index email_hash & ubah tipe kolom email/phone menjadi TEXT agar menampung ciphertext
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)->nullable()->after('email');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->text('email')->change();
            $table->text('phone')->nullable()->change();
        });

        // 2. Enkripsi data existing di tabel users & isi email_hash
        $users = DB::table('users')->select('id', 'email', 'phone', 'email_hash')->get();

        foreach ($users as $user) {
            $plainEmail = $this->decryptIfEncrypted($user->email);
            $encryptedEmail = $this->isEncrypted($user->email)
                ? $user->email
                : Crypt::encryptString($plainEmail);

            $encryptedPhone = $user->phone;
            if ($user->phone !== null && $user->phone !== '' && ! $this->isEncrypted($user->phone)) {
                $encryptedPhone = Crypt::encryptString($user->phone);
            }

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'email' => $encryptedEmail,
                    'email_hash' => User::hashEmail($plainEmail),
                    'phone' => $encryptedPhone,
                ]);
        }

        // 3. Jadikan email_hash NOT NULL dan UNIQUE sebagai pengganti unique constraint email
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Dekripsi kembali data email & phone ke plaintext
        $users = DB::table('users')->select('id', 'email', 'phone')->get();

        foreach ($users as $user) {
            $plainEmail = $this->decryptIfEncrypted($user->email);
            $plainPhone = ($user->phone !== null && $user->phone !== '')
                ? $this->decryptIfEncrypted($user->phone)
                : $user->phone;

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'email' => $plainEmail,
                    'phone' => $plainPhone,
                ]);
        }

        // 2. Hapus email_hash dan kembalikan kolom email/phone ke VARCHAR + unique index email
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_hash']);
            $table->dropColumn('email_hash');
            $table->string('email')->unique()->change();
            $table->string('phone')->nullable()->change();
        });
    }

    private function isEncrypted(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        try {
            Crypt::decryptString($value);
            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    private function decryptIfEncrypted(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }
};
