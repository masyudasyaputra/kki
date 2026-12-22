<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCertificate;
use App\Models\EventRegistration;
use App\Models\EventTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventController extends Controller
{
    private function authorizeManager(): void { abort_unless(\App\Services\RoleAccess::managesEvents(auth()->user()), 403, 'Akses manajemen Events hanya untuk pengurus pusat, provinsi, dan pengcab.'); }

    public function index()
    {
        $this->authorizeManager();
        $events = Event::withCount(['registrations', 'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at')])->latest('starts_at')->paginate(20);
        return view('admin.events.index', compact('events'));
    }

    public function create() { $this->authorizeManager(); return view('admin.events.form', ['event' => new Event()]); }

    public function store(Request $request)
    {
        $this->authorizeManager();
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        $data['created_by'] = $request->user()->id;
        if ($request->hasFile('poster')) $data['poster_path'] = $request->file('poster')->store('events/posters', 'public');
        $tags = $data['tags'] ?? [];
        unset($data['tags']);
        $event = Event::create($data);
        $this->syncTags($event, $tags);
        return redirect()->route('admin.events.index')->with('success', 'Acara berhasil dibuat.');
    }

    public function edit(Event $event) { $this->authorizeManager(); $event->load('tags'); return view('admin.events.form', compact('event')); }

    public function update(Request $request, Event $event)
    {
        $this->authorizeManager();
        $data = $this->validated($request);
        $oldPoster = $event->poster_path;
        if ($request->hasFile('poster')) $data['poster_path'] = $request->file('poster')->store('events/posters', 'public');
        $tags = $data['tags'] ?? [];
        unset($data['tags']);
        $event->update($data);
        $this->syncTags($event, $tags);
        if (isset($data['poster_path']) && $oldPoster && $oldPoster !== $data['poster_path'] && str_starts_with($oldPoster, 'events/posters/')) Storage::disk('public')->delete($oldPoster);
        return redirect()->route('admin.events.index')->with('success', 'Acara berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        if ($request->filled('tags_text')) $request->merge(['tags' => array_slice(array_map('trim', explode(',', $request->string('tags_text')->toString())), 0, 8)]);
        return $request->validate(['title' => 'required|string|max:180', 'category' => 'required|string|max:80', 'description' => 'nullable|string|max:10000', 'location' => 'required|string|max:255', 'meeting_url' => 'nullable|url|max:1000', 'organizer_name' => 'nullable|string|max:180', 'organizer_email' => 'nullable|email|max:180', 'organizer_phone' => 'nullable|string|max:40', 'latitude' => 'nullable|numeric|between:-90,90', 'longitude' => 'nullable|numeric|between:-180,180', 'tags' => 'nullable|array|max:8', 'tags.*' => 'nullable|string|max:60', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after_or_equal:starts_at', 'registration_opens_at' => 'nullable|date', 'registration_closes_at' => 'nullable|date|after_or_equal:registration_opens_at', 'capacity' => 'nullable|integer|min:1|max:100000', 'fee_amount' => 'required|numeric|min:0', 'status' => 'required|in:draft,published,closed,completed,cancelled', 'certificate_type' => 'required|in:attendance,completion', 'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:min_width=400,min_height=500,max_width=6000,max_height=7500']);
    }

    private function syncTags(Event $event, array $names): void
    {
        $ids = collect($names)->map(fn ($name) => trim((string) $name))->filter()->unique(fn ($name) => mb_strtolower($name))->map(function ($name) {
            $slug = Str::slug($name);
            return EventTag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        });
        $event->tags()->sync($ids);
    }

    public function registrations(Request $request, Event $event)
    {
        $this->authorizeManager();
        if (!$event->attendance_token) $event->forceFill(['attendance_token' => Str::random(48)])->save();
        $registrations = $event->registrations()->with(['user', 'certificate'])->when($request->filled('search'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$request->search.'%')->orWhere('email', 'like', '%'.$request->search.'%')))->latest()->paginate(30)->withQueryString();
        $attendanceUrl = route('events.attendance', $event->attendance_token);
        $attendanceQr = base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(260)->margin(2)->errorCorrection('H')->generate($attendanceUrl));
        return view('admin.events.registrations', compact('event', 'registrations', 'attendanceUrl', 'attendanceQr'));
    }

    public function certificates(Request $request, Event $event)
    {
        $this->authorizeManager();
        $registrations = $event->registrations()
            ->with(['user', 'certificate'])
            ->where('status', 'registered')
            ->when($request->filled('search'), fn ($query) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', '%'.$request->search.'%')->orWhere('email', 'like', '%'.$request->search.'%')))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $eligibleQuery = fn () => $event->registrations()
            ->where('status', 'registered')
            ->whereNotNull('checked_in_at')
            ->where(fn ($query) => $query->where('fee_amount', '<=', 0)->orWhere('payment_status', 'paid'));

        $eligibleCount = $eligibleQuery()->count();
        $issuedCount = $event->registrations()->whereHas('certificate')->count();
        $sentCount = $event->registrations()->whereHas('certificate', fn ($query) => $query->where('status', 'sent'))->count();

        return view('admin.events.certificates', compact('event', 'registrations', 'eligibleCount', 'issuedCount', 'sentCount'));
    }

    public function checkIn(Event $event, EventRegistration $registration)
    {
        $this->authorizeManager(); abort_unless($registration->event_id === $event->id && $registration->status === 'registered', 404);
        $registration->update(['checked_in_at' => now(), 'checked_in_by' => auth()->id()]);
        return back()->with('success', 'Kehadiran berhasil dicatat.');
    }

    public function payment(Event $event, EventRegistration $registration)
    {
        $this->authorizeManager(); abort_unless($registration->event_id === $event->id, 404);
        $registration->update(['payment_status' => 'paid']);
        return back()->with('success', 'Pembayaran ditandai lunas.');
    }

    public function reviewPayment(Request $request, Event $event, EventRegistration $registration)
    {
        $this->authorizeManager();
        abort_unless($registration->event_id === $event->id && $registration->payment_status === 'proof_submitted' && $registration->payment_proof_path, 404);
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'payment_review_note' => 'nullable|required_if:decision,rejected|string|max:1000']);
        $registration->update([
            'payment_status' => $data['decision'] === 'approved' ? 'paid' : 'rejected',
            'payment_review_note' => $data['payment_review_note'] ?? null,
            'payment_reviewed_by' => auth()->id(),
            'payment_reviewed_at' => now(),
        ]);
        return back()->with('success', $data['decision'] === 'approved' ? 'Bukti pembayaran disetujui; status menjadi lunas.' : 'Bukti ditolak. Anggota dapat mengunggah bukti baru.');
    }

    public function paymentProof(Event $event, EventRegistration $registration)
    {
        $this->authorizeManager();
        abort_unless($registration->event_id === $event->id && $registration->payment_proof_path, 404);
        abort_unless(str_starts_with($registration->payment_proof_path, 'events/payment-proofs/'.$event->id.'/'.$registration->user_id.'/'), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($registration->payment_proof_path), 404);

        $mimeType = $disk->mimeType($registration->payment_proof_path);
        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 415);

        return response()->file($disk->path($registration->payment_proof_path), [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="bukti-pembayaran-event-'.$event->slug.'-'.$registration->user_id.'.'.pathinfo($registration->payment_proof_path, PATHINFO_EXTENSION).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function issueCertificate(Event $event, EventRegistration $registration)
    {
        $this->authorizeManager(); abort_unless($registration->event_id === $event->id && $registration->status === 'registered' && $registration->checked_in_at && ($registration->fee_amount <= 0 || $registration->payment_status === 'paid'), 422, 'Sertifikat hanya bisa diterbitkan untuk peserta hadir dengan pembayaran lunas bila berbayar.');
        $template = $event->certificateTemplate;
        if (($template?->settings['render_mode'] ?? 'builtin') === 'pdf') {
            $layoutKeys = array_column($template->settings['pdf_layout'] ?? [], 'key');
            if (empty($template->settings['pdf_path']) || array_diff(['name', 'number', 'verification_qr'], $layoutKeys)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['certificate' => 'Template PDF belum memiliki koordinat Nama peserta, Nomor sertifikat, dan QR verifikasi. Atur kembali template sebelum menerbitkan sertifikat.']);
            }
        }
        DB::transaction(function () use ($event, $registration) {
            $existing = EventCertificate::where('event_registration_id', $registration->id)->first();
            $version = ($existing?->snapshot['revision'] ?? 0) + 1;
            $snapshot = ['revision' => $version, 'event_title' => $event->title, 'event_date' => $event->starts_at->format('Y-m-d'), 'event_location' => $event->location, 'participant_name' => $registration->user->name, 'member_number' => $registration->user->member_number_override ?? $registration->user->member_number ?? null, 'event_certificate_template_name' => $event->certificateTemplate?->name, 'certificate_template' => $event->certificateTemplate?->settings];
            if ($existing) {
                $history = $existing->previous_versions ?? []; $history[] = ['number' => $existing->number, 'verification_token' => $existing->verification_token, 'snapshot' => $existing->snapshot, 'issued_at' => $existing->issued_at?->toIso8601String()];
                $existing->update(['number' => $existing->number.'-R'.$version, 'verification_token' => Str::random(64), 'snapshot' => $snapshot, 'previous_versions' => $history, 'status' => 'issued', 'issued_at' => now(), 'issued_by' => auth()->id(), 'sent_at' => null, 'sent_by' => null]);
            } else {
                $certificate = EventCertificate::create(['event_registration_id' => $registration->id, 'number' => 'TEMP-'.Str::uuid(), 'verification_token' => Str::random(64), 'snapshot' => $snapshot, 'status' => 'issued', 'issued_at' => now(), 'issued_by' => auth()->id()]);
                $certificate->update(['number' => 'EVT-'.now()->format('Y').'-'.str_pad((string) $certificate->id, 6, '0', STR_PAD_LEFT)]);
            }
        });
        return back()->with('success', 'Sertifikat diterbitkan.');
    }

    public function sendCertificate(Event $event, EventRegistration $registration)
    {
        $this->authorizeManager(); abort_unless($registration->event_id === $event->id, 404);
        $certificate = $registration->certificate; abort_unless($certificate && in_array($certificate->status, ['issued', 'sent'], true), 422);
        $certificate->update(['status' => 'sent', 'sent_at' => now(), 'sent_by' => auth()->id()]);
        return back()->with('success', 'Sertifikat dikirim ulang dan tersedia kembali di akun anggota.');
    }
}
