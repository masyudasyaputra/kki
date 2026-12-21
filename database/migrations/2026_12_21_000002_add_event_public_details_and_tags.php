<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('organizer_name')->nullable();
            $table->string('organizer_email')->nullable();
            $table->string('organizer_phone', 40)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });
        Schema::create('event_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 70)->unique();
            $table->timestamps();
        });
        Schema::create('event_event_tag', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_tag_id')->constrained('event_tags')->cascadeOnDelete();
            $table->primary(['event_id', 'event_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_event_tag');
        Schema::dropIfExists('event_tags');
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['organizer_name', 'organizer_email', 'organizer_phone', 'latitude', 'longitude']);
        });
    }
};
