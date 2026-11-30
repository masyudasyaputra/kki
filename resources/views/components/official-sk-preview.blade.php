@props(['official'])
@if($official?->sk_document_path)
    @php($skUrl = route('admin.sk-documents.show', ['entity' => 'official', 'id' => $official->id]))
    <section class="mt-4 min-w-0 rounded-xl border border-slate-200 bg-white p-4" aria-label="Preview dokumen SK pengurus">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Dokumen SK pengurus</h3>
        @if(strtolower(pathinfo($official->sk_document_path, PATHINFO_EXTENSION)) === 'pdf')
            <iframe src="{{ $skUrl }}#view=FitH&amp;navpanes=0&amp;pagemode=none" title="Preview SK pengurus" loading="lazy" style="display:block;width:100%;height:600px;border:0;border-radius:8px"></iframe>
        @else
            <img src="{{ $skUrl }}" alt="Dokumen SK pengurus" loading="lazy" style="display:block;width:100%;max-height:800px;object-fit:contain;border-radius:8px" />
        @endif
        <a href="{{ $skUrl }}" target="_blank" rel="noopener" class="btn btn-secondary mt-3">Buka dokumen SK</a>
        <p class="mt-2 text-xs text-slate-500">Jika preview tidak tampil, gunakan tombol Buka dokumen SK.</p>
    </section>
@endif
