<?php

namespace App\Support;

use App\Models\User;

class MemberCardData
{
    public static function isEligible(User $user): bool
    {
        if ($user->verification_status !== 'approved') {
            return false;
        }

        if ($user->registration_type === 'official') {
            $schema = $user->getConnection()->getSchemaBuilder();
            if ($schema->hasTable('officials') && $schema->hasColumn('officials', 'user_id')) {
                return $user->relationLoaded('official')
                    ? $user->official !== null
                    : $user->official()->exists();
            }
        }

        return true;
    }

    public static function verificationUrl(User $user): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('members.verify', ['member' => $user->id]);
    }

    public static function forUser(User $user): array
    {
        return [
            'accountId' => (string) $user->id,
            'verified' => self::isEligible($user),
            'name' => $user->name,
            'number' => $user->member_number ?: 'Belum diterbitkan',
            'dojo' => $user->dojo?->name ?? 'Belum dipilih',
            'dojoNumber' => $user->dojo?->registration_number ?? 'Belum tercatat',
            'rank' => $user->beltLevel?->display_name ?? 'Belum ditentukan',
            'province' => $user->province?->name ?? 'Belum diisi',
            'city' => $user->city?->name ?? 'Belum diisi',
            'status' => $user->expired_at?->isPast() ? 'Masa berlaku habis' : ($user->is_active ? 'Aktif' : 'Tidak aktif'),
            'verification' => match ($user->verification_status) {
                'approved' => 'Terverifikasi',
                'revision' => 'Perlu perbaikan',
                'rejected' => 'Ditolak',
                'pending' => 'Menunggu verifikasi',
                default => 'Belum diverifikasi',
            },
            'expiry' => $user->expired_at?->format('d/m/Y') ?? 'Belum tercatat',
            'theme' => MemberCardTheme::forBelt($user->beltLevel?->name),
            'logo' => asset('images/logo-kki-dark.png'),
            'photo' => $user->photo ? url('storage/'.$user->photo) : null,
        ];
    }
}
