<x-app-layout>
    <x-slot name="header"><div><h1 class="page-title">Desain sertifikat event</h1><p class="page-subtitle">{{ $event->title }} · pengaturan ini terpisah dari sertifikat ujian.</p></div></x-slot>
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
        <a href="{{ route('admin.events.certificates', $event) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-red-700"><x-sidebar-icon name="arrow-left"/>Kembali ke manajemen sertifikat event</a>
        @if($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        @php($settings = $template?->settings ?? [])
        <form method="POST" action="{{ route('admin.events.template.save', $event) }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">@csrf @method('PUT')
            <section><h2 class="text-base font-bold text-slate-900">Desain untuk event ini</h2><p class="mt-1 text-sm text-slate-500">Desain tersimpan pada event ini dan tidak mengubah template sertifikat UKT.</p></section>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">Nama desain<input name="name" required maxlength="180" value="{{ old('name', $template?->name ?? ('Sertifikat - '.$event->title)) }}" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label>
                <label class="block text-sm font-medium text-slate-700">Jenis desain<select name="render_mode" id="event-certificate-render-mode" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"><option value="builtin" @selected(old('render_mode', $settings['render_mode'] ?? 'builtin') === 'builtin')>Desain bawaan KKI</option><option value="pdf" @selected(old('render_mode', $settings['render_mode'] ?? '') === 'pdf')>PDF khusus event</option></select></label>
            </div>
            <div id="event-certificate-builtin-fields" class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div><h3 class="text-sm font-bold text-slate-800">Konten desain</h3><p class="mt-1 text-xs text-slate-500">Dipakai saat jenis desain bawaan KKI dipilih.</p></div>
                <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-medium text-slate-700">Heading<input name="heading" maxlength="255" value="{{ old('heading', $settings['heading'] ?? 'PENGURUS PUSAT KKI') }}" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label><label class="text-sm font-medium text-slate-700">Organisasi<input name="organization" maxlength="255" value="{{ old('organization', $settings['organization'] ?? 'KUSHIN RYU M KARATE-DO INDONESIA') }}" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label><label class="text-sm font-medium text-slate-700">Judul sertifikat<input name="title" maxlength="100" value="{{ old('title', $settings['title'] ?? ($event->certificate_type === 'attendance' ? 'SERTIFIKAT KEHADIRAN' : 'SERTIFIKAT PENYELESAIAN')) }}" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm"></label><label class="text-sm font-medium text-slate-700">Warna aksen<input type="color" name="color" value="{{ old('color', $settings['color'] ?? '#762137') }}" class="mt-1.5 h-10 w-full rounded-lg border border-slate-300 p-1"></label></div>
                <div class="grid gap-4 sm:grid-cols-2">@foreach(['background' => 'Latar depan', 'back_background' => 'Latar belakang tambahan', 'signature_left' => 'Tanda tangan kiri', 'signature_center' => 'Tanda tangan tengah', 'signature_right' => 'Tanda tangan kanan'] as $field => $label)<label class="text-sm font-medium text-slate-700">{{ $label }}<input type="file" name="{{ $field }}" accept="image/png,image/jpeg" class="mt-1.5 block w-full rounded-lg border border-slate-300 p-2 text-xs">@if(!empty($settings[$field]))<span class="mt-1 block text-xs text-emerald-700">File desain sudah tersimpan.</span>@endif</label>@endforeach</div>
            </div>
            <div id="event-certificate-pdf-fields" class="space-y-3 rounded-xl border border-rose-100 bg-rose-50/60 p-4"><div><h3 class="text-sm font-bold text-slate-800">PDF khusus event</h3><p class="mt-1 text-xs leading-5 text-slate-500">Unggah PDF, lalu susun posisi nama peserta, nomor sertifikat, dan QR verifikasi pada editor desain event.</p></div><label class="block text-sm font-medium text-slate-700">File desain PDF<input type="file" name="template_pdf" accept="application/pdf" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white p-2 text-sm">@if(!empty($settings['pdf_path']))<span class="mt-1 block text-xs text-emerald-700">PDF desain sudah tersimpan; unggah file baru hanya jika ingin menggantinya.</span>@endif</label>@if(!empty($settings['pdf_path']))<a href="{{ route('admin.events.template.layout', $event) }}" class="btn btn-secondary"><x-sidebar-icon name="certificate"/>Buka editor desain PDF event</a>@endif</div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4"><a href="{{ route('admin.events.certificates', $event) }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary"><x-sidebar-icon name="save"/>Simpan desain event</button></div>
        </form>
    </div>
    <script>
        (() => {
            const mode = document.getElementById('event-certificate-render-mode');
            const builtin = document.getElementById('event-certificate-builtin-fields');
            const pdf = document.getElementById('event-certificate-pdf-fields');
            const update = () => { const isPdf = mode.value === 'pdf'; builtin.hidden = isPdf; pdf.hidden = !isPdf; };
            mode.addEventListener('change', update); update();
        })();
    </script>
</x-app-layout>
