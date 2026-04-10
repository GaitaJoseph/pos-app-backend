<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sell extends Model
{
    protected $fillable = [
            "user_id" ,
            "cart_total",
            "paid_amount",
            "discount" ,
            "balance", 
            "paymentMethod",
            "buyer_name", 
            "buyer_phone", 
            "buyer_contact",
            "seller_name", 
    ];

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public  function user()
    {
        return $this->belongsTo(User::class);
    }
}
