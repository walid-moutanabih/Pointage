<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pointage extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'latitude',
        'longitude',
        'pointed_at'
    ];

    protected $casts = [
        'pointed_at' => 'datetime'
    ];
}