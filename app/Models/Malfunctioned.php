<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Malfunctioned extends Model
{
   protected $fillable = [ 
                "user_id",
                'product_id', 
                'name',
                'quantity', 
                'selling_price', 
                'total_cost',
                'total_number_this_product_damaged',
                'total_cost_for_all_damages',
   ];   

   //relationship with product
   public function product()
   {
    return $this->belongsTo(Product::class);
   }

   //relationship with user
   public function user()
   {
      return $this->belongsTo(User::class);
   }

}
