<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('event_certificate_templates')) {
            Schema::create('event_certificate_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->json('settings');
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('events', 'event_certificate_template_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('event_certificate_template_id')->nullable()->unique()
                    ->constrained('event_certificate_templates')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('events', 'certificate_template_id')) {
            $rows = \Illuminate\Support\Facades\DB::table('events as e')
                ->join('certificate_templates as ct', 'ct.id', '=', 'e.certificate_template_id')
                ->select('e.id', 'ct.name', 'ct.settings')->get();
            foreach ($rows as $row) {
                $templateId = \Illuminate\Support\Facades\DB::table('event_certificate_templates')->insertGetId([
                    'name' => $row->name, 'settings' => $row->settings, 'created_at' => now(), 'updated_at' => now(),
                ]);
                \Illuminate\Support\Facades\DB::table('events')->where('id', $row->id)->update(['event_certificate_template_id' => $templateId]);
            }
            Schema::table('events', function (Blueprint $table) { $table->dropConstrainedForeignId('certificate_template_id'); });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'event_certificate_template_id')) {
            Schema::table('events', function (Blueprint $table) { $table->dropConstrainedForeignId('event_certificate_template_id'); });
        }
        Schema::dropIfExists('event_certificate_templates');
    }
};
