<?php

use App\Models\Sell;
use App\Models\User;
use App\Models\Product;
use App\Models\SaleItem;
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
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignIdFor(User::class)->constrained()->onDelete("cascade");
             $table->foreignIdFor(Sell::class)->constrained()->onDelete("cascade");
             $table->foreignIdFor(Product::class)->constrained()->onDelete("cascade"); 
             $table->string("item_name");
             $table->string("unit_price"); 
             $table->integer("quantity");
             $table->string("sub_totals"); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
