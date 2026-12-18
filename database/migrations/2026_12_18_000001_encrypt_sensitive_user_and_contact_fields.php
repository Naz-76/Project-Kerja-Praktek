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
     * Enkripsi nilai dan perbesar kolom sensitif tanpa mengganggu alur aplikasi.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('email')->change();
            if (!Schema::hasColumn('users', 'email_hash')) {
                $table->string('email_hash', 64)->nullable()->unique()->after('email');
            }
            $table->text('phone')->nullable()->change();
        });

        Schema::table('registration_participants', function (Blueprint $table) {
            $table->text('phone')->nullable()->change();
            $table->text('email')->nullable()->change();
        });

        Schema::table('registration_institutions', function (Blueprint $table) {
            $table->text('contact_phone')->nullable()->change();
            $table->text('teacher_email')->nullable()->change();
            $table->text('teacher_phone')->nullable()->change();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->text('supervisor_phone')->nullable()->change();
        });

        Schema::table('field_supervisors', function (Blueprint $table) {
            $table->text('phone')->nullable()->change();
        });

        $this->transformExistingData(encrypt: true);
    }

    /**
     * Kembalikan data ke plaintext dan pulihkan tipe kolom semula saat rollback.
     */
    public function down(): void
    {
        $this->transformExistingData(encrypt: false);

        if (Schema::hasColumn('users', 'email_hash')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['email_hash']);
                $table->dropColumn('email_hash');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->unique()->change();
            $table->string('phone')->nullable()->change();
        });

        Schema::table('registration_participants', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
            $table->string('email')->nullable()->change();
        });

        Schema::table('registration_institutions', function (Blueprint $table) {
            $table->string('contact_phone')->nullable()->change();
            $table->string('teacher_email')->nullable()->change();
            $table->string('teacher_phone')->nullable()->change();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('supervisor_phone')->nullable()->change();
        });

        Schema::table('field_supervisors', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
        });
    }

    private function transformExistingData(bool $encrypt): void
    {
        DB::table('users')->orderBy('id')->chunkById(100, function ($rows) use ($encrypt): void {
            foreach ($rows as $row) {
                $plainEmail = $this->decryptIfEncrypted($row->email);
                $updates = [
                    'email' => $encrypt ? $this->encryptIfPlain($plainEmail) : $plainEmail,
                    'phone' => $encrypt ? $this->encryptIfPlain($row->phone) : $this->decryptIfEncrypted($row->phone),
                ];

                if ($encrypt) {
                    $updates['email_hash'] = $plainEmail ? User::hashEmail($plainEmail) : null;
                }

                DB::table('users')->where('id', $row->id)->update($updates);
            }
        });

        $this->transformColumns('registration_participants', ['phone', 'email'], $encrypt);
        $this->transformColumns('registration_institutions', ['contact_phone', 'teacher_email', 'teacher_phone'], $encrypt);
        $this->transformColumns('registrations', ['supervisor_phone'], $encrypt);
        $this->transformColumns('field_supervisors', ['phone'], $encrypt);
    }

    private function transformColumns(string $table, array $columns, bool $encrypt): void
    {
        DB::table($table)->orderBy('id')->chunkById(100, function ($rows) use ($table, $columns, $encrypt): void {
            foreach ($rows as $row) {
                $updates = [];
                foreach ($columns as $column) {
                    $value = $row->{$column};
                    $updates[$column] = $encrypt
                        ? $this->encryptIfPlain($value)
                        : $this->decryptIfEncrypted($value);
                }
                DB::table($table)->where('id', $row->id)->update($updates);
            }
        });
    }

    private function encryptIfPlain(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            Crypt::decryptString($value);
            return $value;
        } catch (DecryptException) {
            return Crypt::encryptString($value);
        }
    }

    private function decryptIfEncrypted(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }
};
