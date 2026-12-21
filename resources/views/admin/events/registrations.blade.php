<x-app-layout>
    <x-slot name="header"><div><h1 class="page-title">Peserta Events</h1><p class="page-subtitle">{{ $event->title }}</p></div></x-slot>
    <div class="py-6"><div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('admin.events.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-red-700"><x-sidebar-icon name="close" class="h-4 w-4 rotate-45"/>Kembali ke Events</a>
        <section class="grid gap-3 sm:grid-cols-3"><div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terdaftar</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $event->registrations()->where('status', 'registered')->count() }}</p></div><div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hadir</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $event->registrations()->whereNotNull('checked_in_at')->count() }}</p></div><div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal acara</p><p class="mt-1 font-semibold text-slate-900">{{ $event->starts_at->format('d M Y · H:i') }}</p></div></section>
        <section class="event-attendance-share"><div><span class="event-attendance-kicker"><x-sidebar-icon name="scan"/> Presensi anggota</span><h2>Link & QR presensi acara</h2><p>Anggota login ke SIM KKI, membuka tautan ini, lalu mengonfirmasi kehadiran. QR dapat dicetak atau ditampilkan di lokasi acara.</p><label for="event-attendance-url">Tautan presensi</label><div class="event-attendance-url"><input id="event-attendance-url" readonly value="{{ $attendanceUrl }}"><button type="button" class="event-icon-button" onclick="navigator.clipboard.writeText(document.getElementById('event-attendance-url').value).then(()=>this.querySelector('span').textContent='Tersalin')"><x-sidebar-icon name="copy"/><span>Salin</span></button></div></div><div class="event-attendance-qr"><img src="data:image/svg+xml;base64,{{ $attendanceQr }}" alt="QR presensi {{ $event->title }}"><a href="data:image/svg+xml;base64,{{ $attendanceQr }}" download="qr-presensi-{{ $event->slug }}.svg" class="event-icon-button"><x-sidebar-icon name="download"/><span>Unduh QR</span></a></div></section>
        <form method="GET" class="flex max-w-xl gap-2"><label class="sr-only" for="event-registration-search">Cari peserta</label><input id="event-registration-search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email peserta" class="form-input min-w-0 flex-1 rounded-lg border-slate-300"><button class="btn btn-secondary"><x-sidebar-icon name="search"/>Cari</button>@if(request()->filled('search'))<a class="btn btn-secondary" href="{{ route('admin.events.registrations', $event) }}" aria-label="Hapus pencarian"><x-sidebar-icon name="close"/>Reset</a>@endif</form>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Anggota</th><th class="px-5 py-3">Pembayaran</th><th class="px-5 py-3">Kehadiran</th><th class="px-5 py-3">Sertifikat</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($registrations as $registration)
            <tr class="align-top transition hover:bg-slate-50/70"><td class="px-5 py-4"><p class="font-semibold text-slate-900">{{ $registration->user->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $registration->user->email }}</p><p class="mt-1 text-xs text-slate-500">{{ $registration->user->member_number ?? 'Nomor anggota belum tersedia' }}</p></td>
                @php
                    $paymentBadgeClass = match ($registration->payment_status) {
                        'paid', 'not_required' => 'bg-emerald-50 text-emerald-700',
                        'pending', 'proof_submitted' => 'bg-amber-50 text-amber-800',
                        'rejected' => 'bg-rose-50 text-rose-700',
                        default => 'bg-slate-100 text-slate-700',
                    };
                    $paymentLabel = ['paid'=>'Lunas','pending'=>'Belum ada bukti','proof_submitted'=>'Perlu diperiksa','rejected'=>'Bukti ditolak','not_required'=>'Gratis'][$registration->payment_status] ?? $registration->payment_status;
                @endphp
                <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $paymentBadgeClass }}">{{ $paymentLabel }}</span>
                    @if($registration->fee_amount > 0)
                        <p class="mt-1 text-xs text-slate-500">Rp {{ number_format($registration->fee_amount, 0, ',', '.') }}</p>
                    @endif
                    @if($registration->payment_review_note)
                        <p class="mt-2 max-w-48 text-xs text-rose-700">{{ $registration->payment_review_note }}</p>
                    @endif
                </td>
                <td class="px-5 py-4">@if($registration->checked_in_at)<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700"><x-sidebar-icon name="check"/>Hadir</span><p class="mt-1 text-xs text-slate-500">{{ $registration->checked_in_at->format('d/m/Y H:i') }}</p>@else<span class="text-sm text-slate-500">Belum check-in</span>@endif</td>
                @php
                    $certificateBadgeClass = $registration->certificate?->status === 'sent'
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'bg-sky-50 text-sky-700';
                @endphp
                <td class="px-5 py-4">
                    @if($registration->certificate)
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $certificateBadgeClass }}">{{ $registration->certificate->status === 'sent' ? 'Terkirim' : 'Terbit' }}</span>
                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $registration->certificate->number }}</p>
                    @else
                        <span class="text-sm text-slate-500">Belum diterbitkan</span>
                    @endif
                </td>
                <td class="px-5 py-4"><div class="flex flex-wrap justify-end gap-2">
                    @if(!$registration->checked_in_at)<form method="POST" action="{{ route('admin.events.check-in', [$event,$registration]) }}">@csrf<button class="event-icon-button" aria-label="Catat kehadiran {{ $registration->user->name }}" title="Check-in"><x-sidebar-icon name="check"/><span>Check-in</span></button></form>@endif
                    @if($registration->payment_status==='proof_submitted')<button type="button" class="event-icon-button" data-event-proof-open data-proof-url="{{ route('admin.events.payment.proof', [$event,$registration]) }}" data-participant="{{ $registration->user->name }}" aria-haspopup="dialog" aria-controls="event-payment-proof-dialog"><x-sidebar-icon name="eye"/><span>Lihat bukti</span></button><form method="POST" action="{{ route('admin.events.payment.review', [$event,$registration]) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="event-icon-button border-emerald-200 text-emerald-700 hover:bg-emerald-50" aria-label="Setujui bukti pembayaran {{ $registration->user->name }}"><x-sidebar-icon name="check"/><span>Setujui</span></button></form><form method="POST" action="{{ route('admin.events.payment.review', [$event,$registration]) }}" class="flex gap-1"><input type="hidden" name="decision" value="rejected"><input name="payment_review_note" required maxlength="1000" placeholder="Alasan penolakan" class="w-36 rounded border border-slate-300 px-2 text-xs"><button class="event-icon-button border-rose-200 text-rose-700 hover:bg-rose-50" aria-label="Tolak bukti pembayaran {{ $registration->user->name }}"><x-sidebar-icon name="close"/><span>Tolak</span></button></form>@elseif($registration->payment_status==='pending')<form method="POST" action="{{ route('admin.events.payment', [$event,$registration]) }}">@csrf<button class="event-icon-button" aria-label="Catat pembayaran manual {{ $registration->user->name }} lunas" title="Tandai lunas"><x-sidebar-icon name="receipt"/><span>Catat manual</span></button></form>@endif
                    @if($registration->checked_in_at && ($registration->fee_amount <= 0 || $registration->payment_status === 'paid'))<form method="POST" action="{{ route('admin.events.certificate.issue', [$event,$registration]) }}">@csrf<button class="event-icon-button" aria-label="Terbitkan sertifikat {{ $registration->user->name }}" title="Terbitkan sertifikat"><x-sidebar-icon name="certificate"/><span>{{ $registration->certificate ? 'Revisi' : 'Terbitkan' }}</span></button></form>@if($registration->certificate?->status==='issued')<form method="POST" action="{{ route('admin.events.certificate.send', [$event,$registration]) }}">@csrf<button class="event-icon-button border-emerald-200 text-emerald-700 hover:bg-emerald-50" aria-label="Kirim sertifikat {{ $registration->user->name }}" title="Kirim sertifikat"><x-sidebar-icon name="save"/><span>Kirim</span></button></form>@endif @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-14 text-center"><span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-500"><x-sidebar-icon name="people" class="h-6 w-6"/></span><h2 class="mt-3 font-semibold text-slate-800">{{ request()->filled('search') ? 'Peserta tidak ditemukan' : 'Belum ada peserta terdaftar' }}</h2><p class="mt-1 text-sm text-slate-500">{{ request()->filled('search') ? 'Coba nama atau email yang berbeda.' : 'Peserta anggota yang mendaftar akan muncul di daftar ini.' }}</p></td></tr>
        @endforelse
        </tbody></table></div></div>{{ $registrations->links() }}
    </div></div>
    <dialog id="event-payment-proof-dialog" class="cert-dialog event-proof-dialog" aria-labelledby="event-payment-proof-title">
        <div class="cert-dialog-heading">
            <div><h2 id="event-payment-proof-title">Bukti pembayaran</h2><p id="event-payment-proof-participant">Pratinjau bukti transfer peserta</p></div>
            <button type="button" class="cert-dialog-close" data-event-proof-close aria-label="Tutup pratinjau">×</button>
        </div>
        <div class="event-proof-preview"><iframe id="event-payment-proof-frame" title="Pratinjau bukti pembayaran" src="about:blank"></iframe></div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('event-payment-proof-dialog');
            const frame = document.getElementById('event-payment-proof-frame');
            const participant = document.getElementById('event-payment-proof-participant');
            if (!dialog || !frame || !participant) return;

            document.querySelectorAll('[data-event-proof-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    frame.src = button.dataset.proofUrl;
                    participant.textContent = button.dataset.participant || 'Pratinjau bukti transfer peserta';
                    dialog.showModal();
                });
            });

            dialog.querySelector('[data-event-proof-close]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('close', () => { frame.src = 'about:blank'; });
        })();
    </script>
</x-app-layout>
