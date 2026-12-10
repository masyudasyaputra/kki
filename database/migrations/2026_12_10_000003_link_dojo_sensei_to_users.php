<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dojos', fn (Blueprint $table) => $table->foreignId('sensei_user_id')->nullable()->constrained('users')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('dojos', fn (Blueprint $table) => $table->dropConstrainedForeignId('sensei_user_id'));
    }
};
