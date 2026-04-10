<?php

namespace App\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PasswordResetOtp extends Model
{
    //
    protected $fillable = [
        'user_id',
        'otp',
        'expires_at',
    ];

    protected $casts = ['expires_at' => 'datetime'];

    public function user (){
        return $this->belongsTo(User::class);
    }

    //accessor
    public function isExpired(){
        return $this->expires_at->isPast();
    } 
}
