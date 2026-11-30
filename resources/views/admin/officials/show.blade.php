<x-app-layout>
    <x-slot name="header"><div><h1 class="page-title">Detail Pengurus</h1><p class="page-subtitle">Profil dan informasi kepengurusan KKI</p></div></x-slot>
    @php
        $account = $official->user;
        $levelLabel = ['pusat' => 'Pengurus Pusat', 'provinsi' => 'Pengprov', 'pengcab' => 'Pengcab'][$official->level] ?? $official->level;
    @endphp
    <div class="member-detail-page" x-data="{ tab: 'personal' }">
        <nav class="member-detail-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('admin.officials.index') }}">Manajemen Pengurus</a><span aria-hidden="true">/</span><span aria-current="page">Detail pengurus</span></nav>
        <section class="member-detail-hero" aria-label="Ringkasan pengurus">
            @if($official->photo_url)
                <img src="{{ $official->photo_url }}" alt="Foto {{ $official->name }}" class="h-32 w-24 shrink-0 rounded-xl object-cover" />
            @else
                <span class="flex h-32 w-24 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-3xl font-bold text-slate-500">{{ mb_strtoupper(mb_substr($official->name, 0, 1)) }}</span>
            @endif
            <div class="member-detail-identity"><p class="member-detail-eyebrow">Kushin Ryu M Karate-Do Indonesia</p><h2>{{ $official->name }}</h2><span class="member-detail-number">{{ $official->official_number ?: 'Nomor belum diterbitkan' }}</span>
                <div class="member-detail-badges"><span>{{ $official->position }}</span><span>{{ $levelLabel }}</span>@include('admin.officials._badge_status')</div>
            </div>
            <div class="member-detail-actions"><a href="{{ route('admin.officials.edit', $official) }}" class="btn btn-secondary">Edit pengurus</a><a href="{{ route('admin.officials.index') }}" class="btn btn-secondary">Kembali ke daftar</a></div>
        </section>
        <div class="member-detail-tabs" role="tablist" aria-label="Informasi pengurus">
            @foreach(['personal' => 'Data pribadi', 'appointment' => 'Kepengurusan', 'document' => 'Dokumen SK'] as $key => $label)
                <button type="button" role="tab" id="official-tab-{{ $key }}" aria-controls="official-panel-{{ $key }}" :aria-selected="(tab === '{{ $key }}').toString()" @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div id="official-panel-personal" role="tabpanel" aria-labelledby="official-tab-personal" x-show="tab === 'personal'" class="member-detail-grid">
            <x-member-detail-section title="Profil pengurus" :items="['Nama lengkap' => $official->name, 'Nomor pengurus' => $official->official_number, 'Jabatan' => $official->position, 'Akun terhubung' => $account?->name ?: 'Belum terhubung']" />
            <x-member-detail-section title="Alamat dan kontak" :items="['WhatsApp / telepon' => $official->phone_number ?: $account?->whatsapp, 'Email' => $account?->email, 'Alamat' => $account?->address, 'Kecamatan' => $account?->district, 'Kabupaten / kota' => $official->city?->name, 'Provinsi' => $official->province?->name]" />
        </div>
        <div id="official-panel-appointment" role="tabpanel" aria-labelledby="official-tab-appointment" x-show="tab === 'appointment'" x-cloak class="member-detail-grid">
            <x-member-detail-section title="Data kepengurusan" :items="['Nomor pengurus' => $official->official_number, 'Jabatan organisasi' => $official->position, 'Tingkat kepengurusan' => $levelLabel, 'Nomor SK' => $official->sk_number, 'Masa bakti hingga' => $official->sk_expiry_date ? \Carbon\Carbon::parse($official->sk_expiry_date)->format('d/m/Y') : null, 'Tanggal tercatat' => $official->created_at?->format('d/m/Y')]" />
            <x-member-detail-section title="Wilayah tugas" :items="['Tingkat kepengurusan' => $levelLabel, 'Provinsi' => $official->level === 'pusat' ? 'Seluruh Indonesia' : $official->province?->name, 'Kabupaten / kota' => $official->level === 'pusat' ? 'Seluruh Indonesia' : ($official->level === 'provinsi' ? 'Seluruh kabupaten / kota di provinsi' : $official->city?->name)]" />
        </div>
        <div id="official-panel-document" role="tabpanel" aria-labelledby="official-tab-document" x-show="tab === 'document'" x-cloak class="member-detail-card-panel">
            @if($official->sk_document_path)
                <x-official-sk-preview :official="$official" />
            @else
                <section class="member-detail-section"><h2>Dokumen SK pengurus</h2><p class="member-detail-note">Belum ada lampiran dokumen SK.</p></section>
            @endif
        </div>
    </div>
</x-app-layout>
