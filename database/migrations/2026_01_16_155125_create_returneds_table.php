<?php

use App\Models\User;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('returneds', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table-> foreignIdFor(User::class)->constrained()->onDelete('cascade');
            $table-> foreignIdFor(Product::class)->constrained()->onDelete('cascade');
            $table-> string('buyer_phone');
            $table-> integer('quantity') ; 
            $table-> decimal( 'selling_price',10,2);
            $table-> decimal( 'total_cost',10,2) ;
            $table-> integer('total_number_this_product_returned');
            $table-> decimal('total_cost_for_all_returned',10,2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('returneds');
    }
};
