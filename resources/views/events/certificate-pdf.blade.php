<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat {{ $certificate->number }}</title>
    @vite('resources/js/certificate-pdf.js')
    <style>body{margin:0;background:#f1f3f5;color:#1f2937;font:14px Arial,sans-serif}.toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:13px 20px;background:white;box-shadow:0 2px 12px #0f172a12}.toolbar a,.toolbar button{border:0;border-radius:8px;background:#762137;padding:11px 15px;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}.toolbar a{background:#f5ecef;color:#762137}.toolbar button:disabled{opacity:.5;cursor:wait}.toolbar strong{margin-right:auto}#pdf-result{display:block;width:100%;height:calc(100vh - 70px);border:0}#output-status{font-size:12px;color:#64748b}#pdf-status{margin:0;padding:12px 20px;color:#b91c1c}#pdf-status:empty{display:none}</style>
</head>
<body>
    <script type="application/json" id="certificate-output-config">@json($pdfConfig)</script>
    <div class="toolbar"><a href="{{ route('events.show', $event) }}">Kembali ke acara</a><strong>{{ $certificate->number }}</strong><button type="button" id="download-pdf" disabled>Unduh sertifikat</button><button type="button" id="print-pdf" disabled>Cetak</button><span id="output-status" role="status">Menyiapkan sertifikat PDF…</span></div>
    <p id="pdf-status" role="alert"></p>
    <iframe id="pdf-result" title="Sertifikat acara PDF"></iframe>
</body>
</html>
