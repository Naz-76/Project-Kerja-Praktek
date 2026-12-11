<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->email !== null && ($user->isDirty('email') || empty($user->email_hash))) {
                $user->email_hash = self::hashEmail($user->email);
            }

            if ($user->isPendaftar()) {
                $user->password = null;
            }
        });
    }

    public function setAttribute($key, $value)
    {
        parent::setAttribute($key, $value);

        if ($key === 'email' && is_string($value) && $value !== '') {
            $this->attributes['email_hash'] = self::hashEmail($value);
        }

        return $this;
    }

    /**
     * Hasilkan blind index deterministik (HMAC-SHA256) untuk pencarian email terenkripsi.
     */
    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public function scopeWhereEmail($query, string $email)
    {
        return $query->where('email_hash', self::hashEmail($email));
    }

    public function scopeOrWhereEmail($query, string $email)
    {
        return $query->orWhere('email_hash', self::hashEmail($email));
    }

    public static function findByEmail(string $email): ?self
    {
        return static::whereEmail($email)->first();
    }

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
        'password',
        'remember_token',
        'email_hash',
    ];

    protected function casts(): array
    {
        return [
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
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
