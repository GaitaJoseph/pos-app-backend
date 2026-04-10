<?php
use App\Models\User;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('malfunctioneds', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->foreignIdFor(User::class)->constrained()->onDelete('cascade');
            $table->foreignIdFor(Product::class)->constrained()->onDelete('cascade');
            $table->string('name');
            $table->integer('quantity')->default(0);
            $table->decimal('selling_price', 10, 2)->default(0);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->integer('total_number_this_product_damaged')->default(0);
            $table->decimal('total_cost_for_all_damages', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('malfunctioneds');
    }
};
