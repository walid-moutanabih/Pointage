<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrCode extends Model
{
    protected $fillable = [
        'code',
        'is_active',
        'expires_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /** The active, unexpired QR code matching this text, or null */
    public static function findValid(string $code): ?self
    {
        return self::where('code', $code)
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();
    }
}
