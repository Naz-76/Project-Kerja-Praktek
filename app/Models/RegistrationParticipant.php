<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'full_name',
        'nis_nim',
        'institution_level',
        'major',
        'semester_or_grade',
        'phone',
        'email',
        'is_leader',
    ];

    protected $casts = [
        'is_leader' => 'boolean',
        'phone' => SafeEncryptedString::class,
        'email' => SafeEncryptedString::class,
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class, 'registration_id');
    }
}
