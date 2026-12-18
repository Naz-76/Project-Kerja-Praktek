<?php

namespace App\Models;

use App\Casts\SafeEncryptedString;
use Illuminate\Database\Eloquent\Model;

class FieldSupervisor extends Model
{
    protected $fillable = [
        'department_id',
        'name',
        'position',
        'phone',
    ];

    protected $casts = [
        'phone' => SafeEncryptedString::class,
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
