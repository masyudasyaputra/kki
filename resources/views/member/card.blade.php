@php
    $cardEligible = \App\Support\MemberCardData::isEligible($user);
    $cardData = \App\Support\MemberCardData::forUser($user);
    if ($cardEligible) {
        $cardData['qualification'] = $cardQualificationLabel ?? null;
        $cardData['qr'] = $qrPngBase64 ? 'data:image/svg+xml;base64,'.$qrPngBase64 : null;
    }
    $isSelfView = auth()->id() === $user->id;
    $actor = auth()->user();
    $verificationActionUrl = null;
    $verificationActionLabel = null;
    if (! $isSelfView && $actor) {
        if ($user->registration_type === 'official') {
            if (\App\Services\RoleAccess::reviewsOfficials($actor)
                && app(\App\Services\OfficialReview::class)->applications($actor)->whereKey($user->id)->exists()) {
                $verificationActionUrl = route('admin.official-verifications.show', $user);
                $verificationActionLabel = 'Tinjau & verifikasi pengurus';
            }
        } elseif ($actor->hasRole(['pb', 'super_admin']) || $actor->hasRole(array_keys(\App\Services\MembershipReview::ROLES))) {
            if (app(\App\Services\MembershipReview::class)->members($actor)->whereKey($user->id)->exists()) {
                $verificationActionUrl = route('admin.verifications.show', $user);
                $verificationActionLabel = 'Tinjau & verifikasi anggota';
            }
        }
    }
@endphp
@if ($cardEligible)
<div class="membership-studio" data-card="{{ json_encode($cardData, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}" x-data="{
    isDownloading: false,
    async downloadCard(side) {
        if (this.isDownloading) return;
        this.isDownloading = true;
        try {
            await window.downloadKkiMemberCard(JSON.parse(this.$root.dataset.card), side);
        } catch (error) {
            alert(error.message);
        } finally {
            this.isDownloading = false;
        }
    }
}">
    <div class="membership-heading"><div><p>KUSHIN RYU M. KARATE-DO INDONESIA</p><h2>Kartu Anggota <span>KKI</span></h2><p>Identitas karateka. Satu keluarga, satu semangat.</p></div><span class="membership-edition">{{ $user->beltLevel?->display_name ?? 'KARATEKA KKI' }}</span></div>
    <div class="membership-cards">
        @foreach (['front' => 'Sisi depan', 'back' => 'Sisi belakang'] as $side => $sideLabel)
            <section class="membership-side" aria-label="{{ $sideLabel }} kartu anggota">
                <div class="membership-side-heading"><span>{{ $sideLabel }}</span><span>{{ $side === 'front' ? '01' : '02' }}</span></div>
                @include('member.card-face', ['side' => $side])
                <button type="button" class="membership-download" @click="downloadCard('{{ $side }}')" :disabled="isDownloading"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9 2a1 1 0 0 1 2 0v8.586l2.293-2.293a1 1 0 1 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 1.414-1.414L9 10.586V2ZM3 13a1 1 0 0 1 1 1v3h12v-3a1 1 0 1 1 2 0v4a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1Z" /></svg><span x-text="isDownloading ? 'Menyiapkan unduhan…' : 'Unduh {{ $sideLabel }} (PNG)'">Unduh {{ $sideLabel }} (PNG)</span></button>
            </section>
        @endforeach
    </div>
    <p class="membership-download-note">Unduh kedua sisi untuk menyimpan kartu digital Anda. Pindai QR untuk membuka halaman verifikasi anggota dan melihat status terbaru dari sistem KKI.</p>
    @if($showMemberDetails ?? true)
    <section class="membership-details"><div class="membership-details-heading"><h2>Data anggota</h2><a href="{{ route('profile.edit') }}">Perbarui profil <x-solid-arrow /></a></div><dl>
        @foreach (['Nama karateka' => $user->name, 'Nomor anggota' => $cardData['number'], 'Nomor registrasi dojo' => $cardData['dojoNumber'], 'ID akun' => $cardData['accountId'], 'Provinsi' => $cardData['province'], 'Status keanggotaan' => $cardData['status'], 'Verifikasi data' => $cardData['verification'], 'Berlaku hingga' => $cardData['expiry'], 'Tingkatan' => $user->beltLevel?->display_name ?? 'Belum ditentukan', 'Dojo' => $user->dojo?->name ?? 'Belum dipilih', 'Kabupaten / kota' => $user->city?->name ?? 'Belum diisi', 'Kecamatan' => $user->district ?: 'Belum diisi', 'WhatsApp' => $user->whatsapp ?: 'Belum diisi', 'Nama orang tua' => $user->parent_name ?: 'Belum diisi'] as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl></section>
    @endif
</div>
@else
<div class="membership-studio">
    <div class="membership-heading">
        <div>
            <p>KUSHIN RYU M. KARATE-DO INDONESIA</p>
            <h2>Kartu Anggota <span>Belum Tersedia</span></h2>
            <p>Kartu anggota hanya dapat ditampilkan dan diunduh setelah data diverifikasi dan disetujui pengurus KKI.</p>
        </div>
        <span class="membership-edition">{{ mb_strtoupper($cardData['verification']) }}</span>
    </div>
    <section class="rounded-2xl border border-amber-200 bg-amber-50/80 p-6 text-slate-800" role="status" aria-label="Status kartu anggota belum terverifikasi">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Status Verifikasi: {{ $cardData['verification'] }}</p>
                <h3 class="text-base font-bold text-slate-900">Akses &amp; Unduhan Kartu Anggota Terkunci</h3>
                <p class="text-sm leading-6 text-slate-700">
                    @if ($user->registration_type === 'official')
                        Akun pengurus ini belum selesai diverifikasi. Setelah verifikasi keanggotaan dan penetapan pengurus disetujui, kartu anggota akan otomatis tampil dan dapat diunduh.
                    @elseif ($user->verification_status === 'revision')
                        Data keanggotaan memerlukan perbaikan sebelum dapat disetujui. Lengkapi kembali data sesuai catatan verifikator agar kartu anggota dapat diterbitkan.
                    @elseif ($user->verification_status === 'rejected')
                        Pengajuan verifikasi keanggotaan belum disetujui. Hubungi pengurus dojo atau wilayah Anda untuk informasi lebih lanjut.
                    @else
                        Data keanggotaan masih menunggu pemeriksaan pengurus KKI. Kartu anggota dan tombol unduh akan otomatis aktif setelah status berubah menjadi <strong>Terverifikasi</strong>.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($isSelfView)
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary">Periksa &amp; lengkapi profil</a>
                @elseif ($verificationActionUrl)
                    <a href="{{ $verificationActionUrl }}" class="btn btn-primary">{{ $verificationActionLabel }}</a>
                @endif
            </div>
        </div>
    </section>
    @if($showMemberDetails ?? true)
    <section class="membership-details"><div class="membership-details-heading"><h2>Data anggota</h2><a href="{{ route('profile.edit') }}">Perbarui profil <x-solid-arrow /></a></div><dl>
        @foreach (['Nama karateka' => $user->name, 'Nomor anggota' => $cardData['number'], 'Nomor registrasi dojo' => $cardData['dojoNumber'], 'ID akun' => $cardData['accountId'], 'Provinsi' => $cardData['province'], 'Status keanggotaan' => $cardData['status'], 'Verifikasi data' => $cardData['verification'], 'Berlaku hingga' => $cardData['expiry'], 'Tingkatan' => $user->beltLevel?->display_name ?? 'Belum ditentukan', 'Dojo' => $user->dojo?->name ?? 'Belum dipilih', 'Kabupaten / kota' => $user->city?->name ?? 'Belum diisi', 'Kecamatan' => $user->district ?: 'Belum diisi', 'WhatsApp' => $user->whatsapp ?: 'Belum diisi', 'Nama orang tua' => $user->parent_name ?: 'Belum diisi'] as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl></section>
    @endif
</div>
@endif
