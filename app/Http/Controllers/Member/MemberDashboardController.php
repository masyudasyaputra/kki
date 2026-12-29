<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ExamCertificate;
use App\Models\ExamParticipant;
use App\Models\EventCertificate;
use App\Support\MemberCardData;
use App\Support\PageSize;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MemberDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load(['beltLevel', 'province', 'city', 'dojo']);
        if ($user->registration_type === 'official') {
            return view('member.official-registration', compact('user'));
        }
        $section = $request->route('section', 'overview');
        $latestVerification = $user->membershipVerifications()->latest('id')->first();
        $examCertificates = ExamCertificate::whereNotNull('sent_at')
            ->whereHas('participant', fn ($query) => $query->where('user_id', $user->id));
        $eventCertificates = EventCertificate::query()->where('status', 'sent')->whereNotNull('sent_at')
            ->whereHas('registration', fn ($query) => $query->where('user_id', $user->id));
        $participants = ExamParticipant::where('user_id', $user->id);
        $payments = $user->payments()->getQuery();
        $summary = [
            'exams' => (clone $participants)->count(),
            'certificates' => (clone $examCertificates)->count() + (clone $eventCertificates)->count(),
            'pending' => (clone $payments)->where('status', 'pending')->count(),
            'amount' => (clone $payments)->where('status', 'pending')->sum('amount'),
        ];
        $myCertificates = collect();
        if ($section === 'certificates') {
            $items = $examCertificates->get()->map(fn ($certificate) => [
                'type' => 'exam', 'certificate' => $certificate, 'title' => $certificate->snapshot['exam_name'] ?? 'Sertifikat ujian',
                'detail' => $certificate->snapshot['rank'] ?? '', 'sent_at' => $certificate->sent_at,
                'url' => route('member.certificates.show', $certificate),
                'preview' => [
                    'name' => $certificate->snapshot['name'] ?? $user->name,
                    'title' => $certificate->snapshot['template']['title'] ?? 'SERTIFIKAT UJIAN',
                    'heading' => $certificate->snapshot['template']['heading'] ?? 'PENGURUS PUSAT KKI',
                    'organization' => $certificate->snapshot['template']['organization'] ?? 'KUSHIN RYU M KARATE-DO INDONESIA',
                    'color' => $certificate->snapshot['template']['color'] ?? '#762137',
                    'background' => $certificate->snapshot['template']['background'] ?? null,
                    'event' => $certificate->snapshot['exam_name'] ?? 'Ujian KKI',
                    'date' => $certificate->snapshot['exam_date'] ?? null,
                    'location' => $certificate->snapshot['location'] ?? null,
                ],
            ])->concat($eventCertificates->with('registration.event')->get()->map(function ($certificate) use ($user) {
                $event = $certificate->registration->event;
                $settings = $event->certificateTemplate?->settings ?? ($certificate->snapshot['certificate_template'] ?? []);
                $certificateData = [
                    'template' => $settings,
                    'name' => $certificate->snapshot['participant_name'] ?? $user->name,
                    'number' => $certificate->number,
                    'member_number' => $certificate->snapshot['member_number'] ?? '',
                    'exam_name' => $certificate->snapshot['event_title'] ?? $event->title,
                    'exam_date' => $certificate->snapshot['event_date'] ?? $event->starts_at->toDateString(),
                    'location' => $certificate->snapshot['event_location'] ?? $event->location,
                    'verification_url' => route('events.certificates.verify', $certificate->verification_token),
                ];
                $pdfPreview = ($settings['render_mode'] ?? 'builtin') === 'pdf' && !empty($settings['pdf_path']) ? [
                    'pdfUrl' => url('storage/'.$settings['pdf_path']),
                    'layout' => $settings['pdf_layout'] ?? [],
                    'values' => \App\Services\CertificatePdfLayout::values($certificateData),
                ] : null;

                return [
                    'type' => 'event', 'certificate' => $certificate, 'title' => $certificateData['exam_name'],
                    'detail' => 'Sertifikat event', 'sent_at' => $certificate->sent_at,
                    'url' => route('member.events.certificates.show', [$event, $certificate]),
                    'pdf_preview' => $pdfPreview,
                    'preview' => [
                        'name' => $certificateData['name'],
                        'title' => $settings['title'] ?? ($event->certificate_type === 'attendance' ? 'SERTIFIKAT KEHADIRAN' : 'SERTIFIKAT PENYELESAIAN'),
                        'heading' => $settings['heading'] ?? 'PENGURUS PUSAT KKI',
                        'organization' => $settings['organization'] ?? 'KUSHIN RYU M KARATE-DO INDONESIA',
                        'color' => $settings['color'] ?? '#762137',
                        'background' => $settings['background'] ?? null,
                        'event' => $certificateData['exam_name'],
                        'date' => $certificateData['exam_date'],
                        'location' => $certificateData['location'],
                    ],
                ];
            }))->sortByDesc(fn ($item) => $item['sent_at']?->timestamp ?? 0)->values();
            $perPage = in_array((string) $request->query('per_page'), ['10', '25', '50', '100'], true)
                ? (int) $request->query('per_page') : 10;
            $page = LengthAwarePaginator::resolveCurrentPage();
            $myCertificates = new LengthAwarePaginator(
                $items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page,
                ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
            );
        }
        $myExams = $section === 'exams' ? PageSize::paginate($participants->with(['exam', 'targetBelt'])->latest('id'), $request) : collect();
        $myPayments = $section === 'payments' ? PageSize::paginate($payments->latest('id'), $request) : collect();
        $cardEligible = \App\Support\MemberCardData::isEligible($user);
        $qrPngBase64 = $section === 'card' && $cardEligible
            ? base64_encode(QrCode::format('svg')->size(200)->errorCorrection('H')->generate(\App\Support\MemberCardData::verificationUrl($user)))
            : null;

        return view('member.dashboard', compact('user', 'section', 'latestVerification', 'summary', 'myCertificates', 'myExams', 'myPayments', 'qrPngBase64', 'cardEligible')
            + app(\App\Services\QualificationBadges::class)->forUser($user));
    }
}
