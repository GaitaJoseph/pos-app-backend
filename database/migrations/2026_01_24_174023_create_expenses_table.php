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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
             $table->foreignIdFor(User::class)->constrained()->onDelete('cascade');
             $table->string("type" )->default("bill");
             $table->string("reason" );
             $table->string("receiver");
             $table->decimal("required_amount",10,2); 
             $table->decimal("amount_paid"); 
             $table->decimal("balance"); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
