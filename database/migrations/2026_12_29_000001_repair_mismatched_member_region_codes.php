<?php

use App\Models\User;
use App\Services\MemberNumbers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'member_number_override') || !Schema::hasTable('member_number_changes')) return;

        User::query()
            ->members()
            ->where('member_number_manual', false)
            ->whereNotNull('province_id')
            ->whereNotNull('member_number_override')
            ->with('province')
            ->chunkById(100, function ($members) {
                $numbers = app(MemberNumbers::class);
                foreach ($members as $member) {
                    $numbers->syncRegionPrefix($member);
                }
            });
    }

    public function down(): void
    {
        // Corrected region prefixes and their audit history are retained.
    }
};
