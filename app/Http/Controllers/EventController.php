<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCertificate;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::query()->where('status', 'published')->where('starts_at', '>=', now()->subDay())->when(request()->filled('tag'), fn ($query) => $query->whereHas('tags', fn ($tags) => $tags->where('slug', request('tag'))))->withCount(['registrations as registered_count' => fn ($q) => $q->where('status', 'registered')])->orderBy('starts_at')->paginate(12)->withQueryString();
        return view('events.index', compact('events'));
    }

    public function show(Event $event)
    {
        abort_unless($event->status === 'published' || (auth()->check() && auth()->user()->hasRole(['pb', 'super_admin'])), 404);
        $event->load(['tags'])->loadCount(['registrations as registered_count' => fn ($q) => $q->where('status', 'registered')]);
        $registration = auth()->check() ? $event->registrations()->where('user_id', auth()->id())->first() : null;
        $relatedEvents = Event::query()->where('status', 'published')->whereKeyNot($event->id)->where('starts_at', '>=', now()->subDay())->when($event->tags->isNotEmpty(), fn ($query) => $query->whereHas('tags', fn ($tags) => $tags->whereIn('event_tags.id', $event->tags->modelKeys())))->with('tags')->withCount(['registrations as registered_count' => fn ($q) => $q->where('status', 'registered')])->orderBy('starts_at')->limit(3)->get();
        return view('events.show', compact('event', 'registration', 'relatedEvents'));
    }

    public function register(Request $request, Event $event)
    {
        $user = $request->user();
        if (!$user->hasRole('member') || $user->registration_type === 'official') {
            return response()->view('events.registration-denied', [
                'event' => $event,
                'reason' => 'Pendaftaran acara hanya tersedia untuk anggota karateka yang terdaftar di SIM KKI.',
            ], 403);
        }
        if (!$user->is_active || (array_key_exists('verification_status', $user->getAttributes()) && $user->verification_status !== 'approved')) {
            return response()->view('events.registration-denied', [
                'event' => $event,
                'reason' => 'Keanggotaan harus aktif dan terverifikasi untuk mendaftar acara.',
            ], 403);
        }

        $registration = \Illuminate\Support\Facades\DB::transaction(function () use ($event, $user) {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->isRegistrationOpen(), 422, 'Pendaftaran acara sedang tidak dibuka atau kuota telah penuh.');
            return \App\Models\EventRegistration::firstOrCreate(
                ['event_id' => $locked->id, 'user_id' => $user->id],
                ['status' => 'registered', 'payment_status' => $locked->fee_amount > 0 ? 'pending' : 'not_required', 'fee_amount' => $locked->fee_amount]
            );
        });
        if (!$registration->wasRecentlyCreated) return back()->with('error', 'Akun Anda sudah terdaftar pada acara ini.');
        return redirect()->route('events.show', $event)->with('success', 'Pendaftaran acara berhasil.');
    }

    public function uploadPaymentProof(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($user->hasRole('member') && $user->registration_type !== 'official' && $user->is_active && (!array_key_exists('verification_status', $user->getAttributes()) || $user->verification_status === 'approved'), 403);
        $data = $request->validate(['payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120']);
        $registration = EventRegistration::query()->where('event_id', $event->id)->where('user_id', $user->id)->where('status', 'registered')->firstOrFail();
        abort_unless($registration->fee_amount > 0 && in_array($registration->payment_status, ['pending', 'rejected'], true), 422, 'Bukti pembayaran tidak dapat diunggah untuk status pendaftaran ini.');

        $oldPath = $registration->payment_proof_path;
        $path = $data['payment_proof']->store('events/payment-proofs/'.$event->id.'/'.$user->id, 'local');
        $registration->update(['payment_proof_path' => $path, 'payment_status' => 'proof_submitted', 'payment_review_note' => null, 'payment_reviewed_by' => null, 'payment_reviewed_at' => null]);
        if ($oldPath && str_starts_with($oldPath, 'events/payment-proofs/')) Storage::disk('local')->delete($oldPath);

        return redirect()->route('events.show', $event)->with('success', 'Bukti pembayaran berhasil dikirim dan menunggu pemeriksaan panitia.');
    }

    public function attendance(Request $request, string $token)
    {
        $event = Event::query()->where('attendance_token', $token)->where('status', 'published')->firstOrFail();
        $user = $request->user();
        $eligible = $user->hasRole('member') && $user->registration_type !== 'official' && $user->is_active && (!array_key_exists('verification_status', $user->getAttributes()) || $user->verification_status === 'approved');
        if (!$eligible) return response()->view('events.attendance-denied', ['event' => $event, 'reason' => 'Tautan ini hanya dapat digunakan oleh akun anggota karateka yang aktif dan terverifikasi.'], 403);
        $registration = $event->registrations()->where('user_id', $user->id)->where('status', 'registered')->first();
        if (!$registration) return response()->view('events.attendance-denied', ['event' => $event, 'reason' => 'Akun ini belum terdaftar sebagai peserta acara. Gunakan akun yang mendaftar untuk melakukan presensi.'], 403);
        return view('events.attendance', compact('event', 'registration', 'token'));
    }

    public function checkIn(Request $request, string $token)
    {
        $event = Event::query()->where('attendance_token', $token)->where('status', 'published')->firstOrFail();
        $user = $request->user();
        abort_unless($user->hasRole('member') && $user->registration_type !== 'official' && $user->is_active && (!array_key_exists('verification_status', $user->getAttributes()) || $user->verification_status === 'approved'), 403, 'Presensi hanya tersedia untuk anggota aktif dan terverifikasi.');
        $registration = EventRegistration::query()->where('event_id', $event->id)->where('user_id', $user->id)->where('status', 'registered')->firstOrFail();
        abort_if($registration->checked_in_at, 409, 'Kehadiran akun ini sudah tercatat.');
        $registration->update(['checked_in_at' => now(), 'checked_in_by' => $user->id]);
        return redirect()->route('events.attendance', $token)->with('success', 'Kehadiran Anda berhasil dicatat.');
    }

    public function certificate(Event $event, EventCertificate $certificate)
    {
        abort_unless($certificate->registration->event_id === $event->id && $certificate->registration->user_id === auth()->id() && $certificate->status === 'sent', 404);
        $templateSettings = $event->certificateTemplate?->settings ?? ($certificate->snapshot['certificate_template'] ?? []);
        if (($templateSettings['render_mode'] ?? 'builtin') === 'pdf' && !empty($templateSettings['pdf_path'])) {
            $snapshot = $certificate->snapshot;
            $data = [
                'template' => $templateSettings,
                'name' => $snapshot['participant_name'] ?? auth()->user()->name,
                'number' => $certificate->number,
                'member_number' => $snapshot['member_number'] ?? '',
                'exam_name' => $snapshot['event_title'] ?? $event->title,
                'exam_date' => $snapshot['event_date'] ?? $event->starts_at->toDateString(),
                'location' => $snapshot['event_location'] ?? $event->location,
                'verification_url' => route('events.certificates.verify', $certificate->verification_token),
            ];
            $pdfConfig = [
                'pdfUrl' => url('storage/'.$templateSettings['pdf_path']),
                'layout' => $templateSettings['pdf_layout'] ?? [],
                'values' => \App\Services\CertificatePdfLayout::values($data),
                'draft' => false,
                'filename' => preg_replace('/[^a-zA-Z0-9_-]/', '-', $certificate->number).'.pdf',
            ];

            return view('events.certificate-pdf', compact('event', 'certificate', 'pdfConfig'));
        }

        return view('events.certificate', compact('event', 'certificate', 'templateSettings'));
    }

    public function certificateThumbnail(Event $event, EventCertificate $certificate)
    {
        abort_unless($certificate->registration->event_id === $event->id && $certificate->registration->user_id === auth()->id() && $certificate->status === 'sent', 404);
        $templateSettings = $event->certificateTemplate?->settings ?? ($certificate->snapshot['certificate_template'] ?? []);

        return view('events.certificate-thumbnail', compact('event', 'certificate', 'templateSettings'));
    }

    public function verifyCertificate(string $token)
    {
        $certificate = EventCertificate::query()->where('verification_token', $token)->where('status', 'sent')->with('registration.event')->firstOrFail();
        return view('events.verify-certificate', compact('certificate'));
    }
}
