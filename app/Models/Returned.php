<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Returned extends Model
{
    protected $fillable = [ 
                "user_id",
                'product_id',   
                'buyer_phone' , 
                'quantity',    
                'selling_price',
                'total_cost',  
                'total_number_this_product_returned', 
                'total_cost_for_all_returned',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

     public function user()
    {
        return $this->belongsTo(User::class);
    }

}
