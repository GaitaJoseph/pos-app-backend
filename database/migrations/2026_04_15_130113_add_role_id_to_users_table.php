<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        // 1. Create the column (placed after 'id' for cleanliness)
        // 2. Set default to 3 (User role) and constrain it to the roles table
        $table->foreignId('role_id')
              ->after('id') 
              ->default(3) 
              ->constrained('roles')
              ->onUpdate('cascade')
              ->onDelete('restrict'); 
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        // Drop the foreign key first, then the column
        $table->dropForeign(['role_id']);
        $table->dropColumn('role_id');
    });
}

};
