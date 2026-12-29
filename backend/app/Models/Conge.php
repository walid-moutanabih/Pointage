<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Conge extends Model
{
    protected $fillable = [
        'user_id',
        'date_debut',
        'date_fin',
        'type',
        'statut'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}