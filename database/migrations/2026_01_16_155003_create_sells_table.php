<?php

use App\Models\User;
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
        Schema::create('sells', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignIdFor(User::class)->constrained()->onDelete("cascade");
            $table->decimal( "cart_total",10,2);
            $table->decimal("paid_amount",10,2); 
            $table->decimal("discount",10,2);
            $table->decimal("balance",10,2);
            $table->string("paymentMethod");
            $table->string("buyer_name");
            $table->string("buyer_phone");
            $table->string("buyer_contact")->nullable();
            $table->string("seller_name");
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sells');
    }
};
