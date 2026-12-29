<?php

namespace App\Support;

use App\Models\User;
use App\Services\MembershipReview;

class DashboardDestination
{
    public static function url(User $user): string
    {
        // Primary structural roles own the landing page; extra task roles must not
        // pull an existing administrator away from their management dashboard.
        $primaryRole = (string) $user->role;
        if (in_array($primaryRole, ['super_admin', 'pb', 'pengprov', 'admin_pengprov', 'pengcab', 'admin_pengcab', 'admin_dojo'], true)) {
            return route('admin.dashboard', [], false);
        }
        if (in_array($primaryRole, array_keys(\App\Services\RoleAccess::SERVICE_POSITIONS), true)) {
            return route('admin.services.index', [], false);
        }

        $route = match (true) {
            $user->hasRole(['super_admin', 'pb']) => 'admin.dashboard',
            $user->hasRole(\App\Services\RoleAccess::OFFICIAL_REVIEWERS) && !$user->hasRole(['pengprov', 'admin_pengprov', 'pengcab', 'admin_pengcab']) => 'admin.official-verifications.index',
            $user->hasRole('dewan_guru_pusat') => 'admin.oversight',
            $user->hasRole(['pengprov', 'admin_pengprov', 'pengcab', 'admin_pengcab', 'admin_dojo']) => 'admin.dashboard',
            $user->hasRole(['verifikator_ujian_pb', 'pengelola_sertifikat_pb', 'panitia_ujian', 'penguji']) => 'admin.exam-reviews.index',
            $user->hasRole(array_keys(MembershipReview::ROLES)) => 'admin.verifications.index',
            default => 'member.dashboard',
        };

        return route($route, [], false);
    }
}
