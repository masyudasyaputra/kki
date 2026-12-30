@php
    $isDojoManagerOnly = $isDojoManagerOnly ?? false;
    $canEditRegion = $canEditRegion ?? (auth()->user()->role !== 'pengcab' && ! $isDojoManagerOnly);
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">
                    Edit Data Dojo
                </h1>
                <p class="page-subtitle">
                    Modifikasi data: <span class="font-semibold text-slate-700">{{ $dojo->name }}</span>
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if ($isDojoManagerOnly)
                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                    Anda dapat memperbarui identitas dojo, kontak, alamat latihan, serta data pelatih manual. Legalitas SK dan wilayah dojo tetap dikelola oleh Pengcab / Pengprov / PB.
                </div>
            @endif

            {{-- Pesan Error Validasi --}}
            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                    <div class="flex gap-3">
                        <svg class="h-5 w-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="min-w-0">
                            <h3 class="text-xs font-bold text-red-800">Terdapat kesalahan pada isian form:</h3>
                            <ul class="mt-1 list-disc list-inside text-xs text-red-700 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                {{-- Header Form --}}
                <div class="px-6 py-5 border-b border-slate-200/80 flex items-center justify-between gap-4">
<div>
                        <h2 class="text-sm font-bold text-slate-900">Formulir Pembaruan Data Dojo</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui data identitas, SK, atau lokasi dojo</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                        No. Registrasi: {{ $dojo->registration_number }}
                    </span>
                </div>

                <form action="{{ route('admin.dojos.update', $dojo->id) }}" method="POST" enctype="multipart/form-data" x-data="{}" @sensei-selected="const field = $el.querySelector('input[name=sensei_name]'); if ($event.detail.id) field.value = $event.detail.name; field.readOnly = !!$event.detail.id" class="p-6 sm:p-8 space-y-8">
                    @csrf
                    @method('PUT')

                    {{-- Section 1: Informasi Utama --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100">
                            <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center">1</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Identitas Dojo</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Nama Dojo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="name" value="{{ old('name', $dojo->name) }}"
                                    class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all"
                                    required>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Nomor Kontak / Telepon Dojo
                                </label>
                                <input type="text" name="phone_number" value="{{ old('phone_number', $dojo->phone_number) }}"
                                    class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all"
                                    placeholder="0812xxxxxxxx">
                            </div>

                            @if (! $isDojoManagerOnly)
                                <div class="md:col-span-2"><div class="mb-4"><x-dojo-sensei-select :dojo="$dojo" :users="$senseiUsers" /></div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Nama Sensei / Kepala Pelatih
                                    </label>
                                    <input type="text" name="sensei_name" value="{{ old('sensei_name', $dojo->sensei_name) }}"
                                        class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all">
                                </div>
                                <div>
                                    <label for="sensei_photo" class="block text-xs font-semibold text-slate-700 mb-1.5">Foto pelatih</label>
                                    @if(isset($dojo) && $dojo->sensei_photo_path)<img src="{{ asset('storage/'.$dojo->sensei_photo_path) }}" alt="Foto pelatih saat ini" width="60" height="72" class="mb-2 rounded-lg object-cover">@endif
                                    <input id="sensei_photo" name="sensei_photo" type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
                                    <p class="mt-2 text-xs text-slate-500">JPG, PNG, atau WebP, maksimal 2 MB. Foto ditampilkan pada direktori publik.</p>
                                    <x-input-error :messages="$errors->get('sensei_photo')" class="mt-2" />
                                </div>
                            @elseif ($dojo->sensei_user_id)
                                <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-xs font-semibold text-slate-700">Kepala Pelatih / Sensei Terhubung</p>
                                    <div class="mt-3 flex items-center gap-3.5">
                                        @if ($dojo->sensei_photo_url)
                                            <img src="{{ $dojo->sensei_photo_url }}" alt="Foto {{ $dojo->sensei_name }}" class="h-14 w-12 shrink-0 rounded-lg border border-slate-200 object-cover">
                                        @endif
                                        <div class="min-w-0 text-xs text-slate-600">
                                            <p class="font-bold text-slate-900">{{ $dojo->sensei_name ?: 'Belum ditetapkan' }}</p>
                                            <p class="mt-0.5">Nama dan foto pelatih mengikuti akun pengguna yang terhubung.</p>
                                            @if ((int) $dojo->sensei_user_id === (int) auth()->id())
                                                <a href="{{ route('profile.edit') }}" class="mt-1.5 inline-block font-semibold text-[#762137] underline">Perbarui nama &amp; foto di Profil Saya</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Nama Sensei / Kepala Pelatih
                                    </label>
                                    <input type="text" name="sensei_name" value="{{ old('sensei_name', $dojo->sensei_name) }}"
                                        class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all">
                                </div>
                                <div class="md:col-span-2">
                                    <label for="sensei_photo" class="block text-xs font-semibold text-slate-700 mb-1.5">Foto pelatih</label>
                                    @if(isset($dojo) && $dojo->sensei_photo_path)<img src="{{ asset('storage/'.$dojo->sensei_photo_path) }}" alt="Foto pelatih saat ini" width="60" height="72" class="mb-2 rounded-lg object-cover">@endif
                                    <input id="sensei_photo" name="sensei_photo" type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
                                    <p class="mt-2 text-xs text-slate-500">JPG, PNG, atau WebP, maksimal 2 MB. Foto ditampilkan pada direktori publik.</p>
                                    <x-input-error :messages="$errors->get('sensei_photo')" class="mt-2" />
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Section 2: Legalitas --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100">
                            <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center">2</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Legalitas & Masa Berlaku SK</h3>
                        </div>

                        @if ($isDojoManagerOnly)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="bg-slate-50 p-3.5 rounded-lg border border-slate-200/80">
                                    <span class="text-[10px] font-semibold text-slate-400 uppercase">Nomor SK Resmi</span>
                                    <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $dojo->sk_number ?: 'Belum terbit' }}</p>
                                </div>
                                <div class="bg-slate-50 p-3.5 rounded-lg border border-slate-200/80">
                                    <span class="text-[10px] font-semibold text-slate-400 uppercase">Tanggal Berakhir SK</span>
                                    <p class="text-xs font-bold text-slate-800 mt-0.5">
                                        {{ $dojo->sk_expiry_date ? \Carbon\Carbon::parse($dojo->sk_expiry_date)->format('d/m/Y') : '-' }}
                                    </p>
                                </div>
                            </div>
                            @if ($dojo->sk_document_path)
                                <p class="text-xs text-slate-600">
                                    <a href="{{ route('admin.sk-documents.show', ['entity' => 'dojo', 'id' => $dojo->id]) }}" target="_blank" rel="noopener" class="font-semibold text-[#762137] underline">Lihat dokumen SK Dojo tersimpan</a>
                                </p>
                            @endif
                            <p class="text-[11px] text-slate-500">Pembaruan Nomor SK, masa berlaku, dan dokumen SK dikelola oleh Pengcab / Pengprov / PB.</p>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Nomor SK Resmi
                                    </label>
                                    <input type="text" name="sk_number" value="{{ old('sk_number', $dojo->sk_number) }}"
                                        class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Tanggal Berakhir SK <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="sk_expiry_date" value="{{ old('sk_expiry_date', $dojo->sk_expiry_date) }}"
                                        class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all"
                                        required>
                                    <p class="mt-1.5 text-[11px] text-slate-400 italic">
                                        * Dojo otomatis non-aktif jika melewati tanggal berakhir ini.
                                    </p>
                                </div>
                            </div>
                            <x-sk-document-upload entity="dojo" :record="$dojo" label="Unggah / ganti dokumen SK Dojo" />
                        @endif
                    </div>

                    {{-- Section 3: Wilayah --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100">
                            <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center">3</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Lokasi & Wilayah</h3>
                        </div>

                        @if (! $canEditRegion)
                            <input type="hidden" name="province_id" value="{{ $dojo->province_id ?? $dojo->city?->province_id ?? auth()->user()->province_id }}">
                            <input type="hidden" name="city_id" value="{{ $dojo->city_id ?? auth()->user()->city_id }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-2">
                                <div class="bg-slate-50 p-3.5 rounded-lg border border-slate-200/80">
                                    <span class="text-[10px] font-semibold text-slate-400 uppercase">Provinsi</span>
                                    <p class="text-xs font-bold text-slate-800 mt-0.5">
                                        {{ $dojo->province?->name ?? $dojo->city?->province?->name ?? auth()->user()->province?->name ?? '-' }}
                                    </p>
                                </div>
                                <div class="bg-slate-50 p-3.5 rounded-lg border border-slate-200/80">
                                    <span class="text-[10px] font-semibold text-slate-400 uppercase">Kota/Cabang</span>
                                    <p class="text-xs font-bold text-slate-800 mt-0.5">
                                        {{ $dojo->city?->name ?? auth()->user()->city?->name ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Provinsi
                                    </label>
                                    <select id="province_id" name="province_id"
                                        class="w-full h-10 px-3 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all">
                                        @foreach ($provinces as $p)
                                            <option value="{{ $p->id }}" {{ old('province_id', $dojo->province_id) == $p->id ? 'selected' : '' }}>
                                                {{ $p->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Kota / Cabang
                                    </label>
                                    <select name="city_id" id="city_id"
                                        class="w-full h-10 px-3 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all"
                                        required>
                                        @foreach ($cities as $c)
                                            <option value="{{ $c->id }}" {{ old('city_id', $dojo->city_id) == $c->id ? 'selected' : '' }}>
                                                {{ $c->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Alamat Lengkap Latihan <span class="text-red-500">*</span>
                            </label>
                            <textarea name="address" rows="3"
                                class="w-full p-3.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 shadow-sm transition-all"
                                required>{{ old('address', $dojo->address) }}</textarea>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                        <a href="{{ route('admin.dojos.index') }}"
                            class="btn btn-secondary">
                            Batal
                        </a>
                        <button type="submit"
                            class="btn btn-primary inline-flex">
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($canEditRegion)
        <script>
            document.getElementById('province_id')?.addEventListener('change', function() {
                const provinceId = this.value;
                const citySelect = document.getElementById('city_id');
                citySelect.innerHTML = '<option value="">Memuat data...</option>';

                fetch(`/api/cities/${provinceId}`)
                    .then(res => res.json())
                    .then(data => {
                        citySelect.innerHTML = '<option value="">Pilih Kota</option>';
                        data.forEach(city => {
                            citySelect.innerHTML += `<option value="${city.id}">${city.name}</option>`;
                        });
                    })
                    .catch(() => {
                        citySelect.innerHTML = '<option value="">Gagal memuat data</option>';
                    });
            });
        </script>
    @endif
</x-app-layout>
