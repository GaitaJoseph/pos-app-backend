<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('my_users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();

            $table->foreignId('owner_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

             //  ensures ONE user can only have ONE owner
            $table->unique('user_id');      

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('my_users');
    }
};