<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationInstitution extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'institution_name',
        'institution_address',
        'contact_person',
        'contact_phone',
        'teacher_name',
        'teacher_email',
        'teacher_phone',
    ];

    protected $casts = [
        'contact_phone' => SafeEncryptedString::class,
        'teacher_email' => SafeEncryptedString::class,
        'teacher_phone' => SafeEncryptedString::class,
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class, 'registration_id');
    }
}
