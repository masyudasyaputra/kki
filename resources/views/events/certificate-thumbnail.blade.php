<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        *{box-sizing:border-box}html,body{width:1120px;height:790px;margin:0;overflow:hidden;background:#fff}body{font-family:Arial,Helvetica,sans-serif;color:#292329}.sheet{position:relative;isolation:isolate;width:1120px;height:790px;overflow:hidden;padding:58px 76px;background:#fffdf9;text-align:center}.frame{position:absolute;z-index:-1;inset:26px;border:8px double var(--accent);outline:1px solid #d8c5ca}.background{position:absolute;z-index:-2;inset:0;width:100%;height:100%;object-fit:cover}.head img{width:68px;height:68px;object-fit:contain}.eyebrow{margin:12px 0 6px;color:var(--accent);font-size:15px;font-weight:800;letter-spacing:4px}.org{margin:0;font-family:Georgia,serif;font-size:25px;letter-spacing:1px}.title{margin:26px 0 0;color:var(--accent);font-family:Georgia,serif;font-size:34px;letter-spacing:3px}.intro{margin:24px 0 8px;color:#74686c;font-size:18px}.name{margin:0;color:var(--accent);font-family:Georgia,serif;font-size:44px}.event{margin:10px 0 8px;font-size:22px;font-weight:700}.meta{margin:0;color:#6c6265;font-size:15px}.foot{position:absolute;right:80px;bottom:58px;left:80px;display:grid;grid-template-columns:1fr 120px 1fr;align-items:end;gap:25px}.sign{display:flex;min-height:100px;flex-direction:column;justify-content:end;align-items:center;gap:5px;font-size:13px}.sign img{max-width:130px;max-height:48px;object-fit:contain}.sign strong{border-bottom:1px solid #817478;padding-bottom:4px}.sign span,.number{color:#756a6e;font-size:11px}.qr{width:72px;height:72px;margin:0 auto 7px;border:5px solid #fff;outline:1px solid #d9d3d5;background:repeating-conic-gradient(#332b2e 0 25%,#fff 0 50%) 0/12px 12px}.number{font-family:monospace}
    </style>
</head>
<body>
@php
    $snapshot = $certificate->snapshot ?? [];
    $settings = array_merge([
        'heading' => 'PENGURUS PUSAT KKI',
        'organization' => 'KUSHIN RYU M KARATE-DO INDONESIA',
        'title' => $event->certificate_type === 'attendance' ? 'SERTIFIKAT KEHADIRAN' : 'SERTIFIKAT PENYELESAIAN',
        'color' => '#762137',
    ], $templateSettings ?? []);
@endphp
<main class="sheet" style="--accent:{{ $settings['color'] }}">
    @if(!empty($settings['background']))<img class="background" src="{{ asset('storage/'.$settings['background']) }}" alt="">@endif
    <div class="frame"></div>
    <header class="head"><img src="{{ asset('images/logo-kki.png') }}" alt=""><p class="eyebrow">{{ $settings['heading'] }}</p><h1 class="org">{{ $settings['organization'] }}</h1><h2 class="title">{{ $settings['title'] }}</h2></header>
    <p class="intro">Diberikan kepada</p>
    <h3 class="name">{{ $snapshot['participant_name'] ?? 'Nama anggota' }}</h3>
    <p class="intro">atas partisipasi dalam kegiatan</p>
    <p class="event">{{ $snapshot['event_title'] ?? $event->title }}</p>
    <p class="meta">{{ \Illuminate\Support\Carbon::parse($snapshot['event_date'] ?? $event->starts_at)->locale('id')->translatedFormat('d F Y') }} · {{ $snapshot['event_location'] ?? $event->location }}</p>
    <footer class="foot">
        <div class="sign">@if(!empty($settings['signature_left']))<img src="{{ asset('storage/'.$settings['signature_left']) }}" alt="">@endif<strong>{{ $settings['signer_left_name'] ?? 'Pengurus KKI' }}</strong><span>{{ $settings['signer_left_title'] ?? 'Pengurus KKI' }}</span></div>
        <div><div class="qr"></div><span class="number">{{ $certificate->number }}</span></div>
        <div class="sign">@if(!empty($settings['signature_right']))<img src="{{ asset('storage/'.$settings['signature_right']) }}" alt="">@endif<strong>{{ $settings['signer_right_name'] ?? 'Panitia acara' }}</strong><span>{{ $settings['signer_right_title'] ?? 'Penyelenggara' }}</span></div>
    </footer>
</main>
</body>
</html>
