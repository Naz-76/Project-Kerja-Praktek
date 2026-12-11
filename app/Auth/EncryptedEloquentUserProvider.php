<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class EncryptedEloquentUserProvider extends EloquentUserProvider
{
    /**
     * Terjemahkan pencarian kredensial 'email' ke blind index 'email_hash'
     * agar Auth::attempt() tetap bekerja transparan saat kolom email terenkripsi.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        if (array_key_exists('email', $credentials) && is_string($credentials['email'])) {
            $credentials['email_hash'] = User::hashEmail($credentials['email']);
            unset($credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
