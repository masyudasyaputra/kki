@props(['entity', 'record' => null, 'path' => null, 'label' => 'Dokumen SK'])
@php($existingPath = $path ?? $record?->sk_document_path)
<div class="min-w-0" x-data="{
    preview: null, pdf: false, error: '',
    selectFile(event) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = null; this.error = '';
        const file = event.target.files[0];
        if (!file) return;
        if (!['application/pdf', 'image/jpeg', 'image/png'].includes(file.type) || file.size > 10 * 1024 * 1024) {
            this.error = 'Pilih PDF, JPG, atau PNG maksimal 10 MB.';
            event.target.value = ''; return;
        }
        this.pdf = file.type === 'application/pdf';
        this.preview = URL.createObjectURL(file);
    },
    destroy() { if (this.preview) URL.revokeObjectURL(this.preview); }
}">
<div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
    <label class="block text-xs font-semibold text-slate-700">{{ $label }}
        <input type="file" name="sk_document" @change="selectFile($event)" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" class="mt-2 block w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-xs text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-[#f4e9ea] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#641b2d]">
    </label>
    <p class="mt-1.5 text-[11px] text-slate-500">PDF, JPG, atau PNG · maksimal 10 MB. Berkas hanya dapat dibuka oleh pengguna yang berwenang.</p>
    @if($existingPath)
        <a href="{{ route('admin.sk-documents.show', ['entity' => $entity, 'id' => $record->id]) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-[#762137] hover:underline">
            <x-sidebar-icon name="certificate" class="h-4 w-4" /> Lihat dokumen SK tersimpan
        </a>
    @endif
</div>
<p x-show="error" x-text="error" x-cloak role="alert" class="mt-2 text-sm text-red-700"></p>
<x-input-error :messages="$errors->get('sk_document')" class="mt-2" />
<template x-if="preview">
    <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4" aria-label="Preview SK yang dipilih">
        <h3 class="mb-3 text-sm font-bold">Preview SK yang dipilih</h3>
        <template x-if="pdf"><iframe :src="preview + '#view=FitH&navpanes=0&pagemode=none'" title="Preview SK yang dipilih" style="display:block;width:100%;height:600px;border:0;border-radius:8px"></iframe></template>
        <template x-if="!pdf"><img :src="preview" alt="Preview SK yang dipilih" style="display:block;width:100%;max-height:800px;object-fit:contain;border-radius:8px" /></template>
        <a :href="preview" target="_blank" rel="noopener" class="btn btn-secondary mt-3">Buka preview SK</a>
        <p class="mt-2 text-xs text-slate-500">Berkas belum disimpan. Simpan formulir untuk menyimpan dokumen ini.</p>
    </section>
</template>
@if($entity === 'official' && $existingPath)
    <div x-show="!preview">
    <x-official-sk-preview :official="$record" />
    </div>
@endif
</div>
