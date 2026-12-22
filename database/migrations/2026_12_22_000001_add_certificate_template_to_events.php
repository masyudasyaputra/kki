<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('events', 'certificate_template_id') && !Schema::hasColumn('events', 'event_certificate_template_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('certificate_template_id')->nullable()->after('certificate_type')
                    ->constrained('certificate_templates')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'certificate_template_id')) {
            Schema::table('events', function (Blueprint $table) { $table->dropConstrainedForeignId('certificate_template_id'); });
        }
        if (Schema::hasColumn('events', 'event_certificate_template_id')) {
            Schema::table('events', function (Blueprint $table) { $table->dropConstrainedForeignId('event_certificate_template_id'); });
        }
    }
};
