<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    //
    protected $fillable = [
            "user_id", 
            "type", 
            "reason",
            "receiver",
            "required_amount", 
            "amount_paid", 
            "balance", 
    ];

      public function user()
    {
        return $this->belongsTo(User::class);
    }
}
