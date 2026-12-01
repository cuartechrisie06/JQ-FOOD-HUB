<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationOtp extends Model
{
    protected $table = 'registration_otps';

    protected $fillable = [
        'email',
        'otp_hash',
        'payload',
        'attempts',
        'expires_at',
        'resend_available_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'expires_at' => 'datetime',
            'resend_available_at' => 'datetime',
        ];
    }
}
