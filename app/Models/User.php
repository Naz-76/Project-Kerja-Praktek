<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Casts\SafeEncryptedString;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_hash',
        'phone',
        'google_id',
        'avatar',
        'password',
        'role',
        'email_verified_at',
    ];

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            if (\Illuminate\Support\Str::startsWith($this->avatar, ['http://', 'https://'])) {
                return $this->avatar;
            }
            return \Illuminate\Support\Facades\Storage::url($this->avatar);
        }
        $cleanName = preg_replace('/[^a-zA-Z0-9\s]/', '', $this->name);
        return 'https://ui-avatars.com/api/?name=' . urlencode(trim($cleanName)) . '&background=0284c7&color=ffffff&bold=true';
    }

    protected $hidden = [
        'email_hash',
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email' => SafeEncryptedString::class,
            'phone' => SafeEncryptedString::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (is_string($user->email) && $user->email !== '') {
                $user->email_hash = static::hashEmail($user->email);
            }
        });
    }

    /**
     * Hasilkan hash deterministik (HMAC-SHA256) untuk pencarian email terenkripsi.
     */
    public static function hashEmail(string $email): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false) {
                $key = $decoded;
            }
        }

        return hash_hmac('sha256', mb_strtolower(trim($email)), $key);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPendaftar(): bool
    {
        return $this->role === 'pendaftar';
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'user_id');
    }
}
