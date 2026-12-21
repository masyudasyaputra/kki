<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('kegiatan');
            $table->text('description')->nullable();
            $table->string('poster_path')->nullable();
            $table->string('location');
            $table->string('meeting_url')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->decimal('fee_amount', 15, 2)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->string('certificate_type', 30)->default('attendance');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('registered')->index();
            $table->string('payment_status', 20)->default('not_required');
            $table->decimal('fee_amount', 15, 2)->default(0);
            $table->dateTime('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('status_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
            $table->index(['event_id', 'status', 'payment_status']);
        });

        Schema::create('event_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('verification_token', 64)->unique();
            $table->json('snapshot');
            $table->string('file_path')->nullable();
            $table->string('status', 20)->default('issued')->index();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->constrained('users');
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('previous_versions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_certificates');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
    }
};
