<?php

use App\Models\User;
use App\Models\Category;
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->onDelete('cascade');
            $table->foreignIdFor(Category::class)->constrained()->onDelete('cascade');
            $table->decimal("quantity",10,2)->default(0);
            $table->string("name");
            $table->decimal("purchasingPrice",10,2)->default(0);
            $table->decimal("sellingPrice",10,2)->default(0);
            $table->string("size")->nullable();
            $table->text("description")->nullable();
            $table->string("supplier")->nullable();
            $table->decimal("amountPaidToSupplier",10,2)->default(0);
            $table->string("image")->nullable();
            $table->timestamps();
        });
       
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
