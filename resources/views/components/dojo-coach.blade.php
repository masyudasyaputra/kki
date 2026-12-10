@props(['dojo'])
<div class="pp-coach">
    @if($dojo->sensei_photo_url)
        <img src="{{ $dojo->sensei_photo_url }}" alt="Foto pelatih {{ $dojo->sensei_name }}" width="48" height="56" loading="lazy" class="pp-coach-photo">
    @else
        <span class="pp-coach-photo pp-coach-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($dojo->sensei_name ?: 'P', 0, 1)) }}</span>
    @endif
    <span>{{ $dojo->sensei_name ?: 'Informasi pelatih belum tersedia' }}</span>
</div>
