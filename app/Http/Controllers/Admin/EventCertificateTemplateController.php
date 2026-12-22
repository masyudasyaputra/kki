<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCertificateTemplate;
use App\Services\CertificatePdfLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EventCertificateTemplateController extends Controller
{
    private function authorizeManager(): void
    {
        abort_unless(\App\Services\RoleAccess::managesEvents(auth()->user()), 403);
    }

    public function edit(Event $event)
    {
        $this->authorizeManager();
        $template = $event->certificateTemplate;

        return view('admin.events.certificate-template', compact('event', 'template'));
    }

    public function save(Request $request, Event $event)
    {
        $this->authorizeManager();
        $existing = $event->certificateTemplate;
        $request->merge(['render_mode' => $request->input('render_mode', 'builtin')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'render_mode' => ['required', Rule::in(['builtin', 'pdf'])],
            'template_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'heading' => ['required_unless:render_mode,pdf', 'nullable', 'string', 'max:255'],
            'organization' => ['required_unless:render_mode,pdf', 'nullable', 'string', 'max:255'],
            'title' => ['required_unless:render_mode,pdf', 'nullable', 'string', 'max:100'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:5120'],
            'back_background' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:5120'],
            'signature_left' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'signature_center' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'signature_right' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        if ($data['render_mode'] === 'pdf' && !$request->hasFile('template_pdf') && empty($existing?->settings['pdf_path'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['template_pdf' => 'Unggah PDF desain sertifikat untuk event ini.']);
        }

        $settings = array_merge([
            'heading' => 'PENGURUS PUSAT KKI',
            'organization' => 'KUSHIN RYU M KARATE-DO INDONESIA',
            'title' => $event->certificate_type === 'attendance' ? 'SERTIFIKAT KEHADIRAN' : 'SERTIFIKAT PENYELESAIAN',
            'color' => '#762137',
            'render_mode' => 'builtin',
            'pdf_layout' => [],
            'pdf_pages' => [],
        ], $existing?->settings ?? [], collect($data)->except(['name', 'template_pdf', 'background', 'back_background', 'signature_left', 'signature_center', 'signature_right'])->all());
        $settings['render_mode'] = $data['render_mode'];

        $directory = 'events/certificate-templates/'.$event->id;
        if ($request->hasFile('template_pdf')) {
            $oldPdf = $settings['pdf_path'] ?? null;
            $settings['pdf_path'] = $request->file('template_pdf')->store($directory, 'public');
            $settings['pdf_layout'] = [];
            $settings['pdf_pages'] = [];
        }
        foreach (['background', 'back_background', 'signature_left', 'signature_center', 'signature_right'] as $field) {
            if ($request->hasFile($field)) {
                $oldPath = $settings[$field] ?? null;
                $settings[$field] = $request->file($field)->store($directory, 'public');
            }
        }

        $template = DB::transaction(function () use ($event, $data, $settings) {
            $template = $event->certificateTemplate()->first();
            if (!$template) $template = EventCertificateTemplate::create(['name' => $data['name'], 'settings' => $settings]);
            else $template->update(['name' => $data['name'], 'settings' => $settings]);
            if ((int) $event->event_certificate_template_id !== (int) $template->id) {
                $event->update(['event_certificate_template_id' => $template->id]);
            }
            return $template;
        });

        return $data['render_mode'] === 'pdf'
            ? redirect()->route('admin.events.template.layout', $event)->with('success', 'Desain PDF event tersimpan. Atur posisi isian sertifikat.')
            : redirect()->route('admin.events.certificates', $event)->with('success', 'Desain sertifikat khusus event berhasil disimpan.');
    }

    public function layout(Event $event)
    {
        $this->authorizeManager();
        $template = $event->certificateTemplate;
        abort_unless($template && !empty($template->settings['pdf_path']), 404);

        $values = CertificatePdfLayout::sample('kyu');
        $values['name'] = 'NAMA PESERTA';
        $values['number'] = 'EVT-2026-000001';
        $values['member_number'] = 'KKI-000001';
        $values['exam_name'] = $event->title;
        $values['exam_date'] = $event->starts_at->format('Y-m-d');
        $values['location'] = $event->location;
        $fields = CertificatePdfLayout::fields();
        $fields['exam_name'] = 'Nama event';
        $fields['exam_date'] = 'Tanggal event';
        $fields['location'] = 'Lokasi event';
        $editorConfig = [
            'pdfUrl' => url('storage/'.$template->settings['pdf_path']),
            'fields' => $fields,
            'values' => $values,
            'layout' => $template->settings['pdf_layout'] ?? [],
            'saveUrl' => route('admin.events.template.layout.save', $event),
            'csrf' => csrf_token(),
            'version' => hash('sha256', json_encode($template->settings)),
        ];
        $backUrl = route('admin.events.template.edit', $event);
        $backLabel = 'Kembali ke desain event';
        $editorTitle = 'Template Sertifikat Event';

        return view('admin.events.certificate-pdf-layout', compact('event', 'template', 'editorConfig', 'backUrl', 'backLabel', 'editorTitle'));
    }

    public function saveLayout(Request $request, Event $event)
    {
        $this->authorizeManager();
        $data = $request->validate([
            'version' => ['required', 'string', 'size:64'],
            'pages' => ['required', 'array', 'min:1', 'max:10'],
            'pages.*' => ['required', 'array:width,height'],
            'pages.*.width' => ['required', 'numeric', 'min:20', 'max:1200'], 'pages.*.height' => ['required', 'numeric', 'min:20', 'max:1200'],
            'layout' => ['required', 'array', 'min:1', 'max:150'],
            'layout.*' => ['required', 'array:key,page,x,y,width,height,font_size,line_height,wrap,align,font,bold,color,text'],
            'layout.*.key' => ['required', Rule::in(array_keys(CertificatePdfLayout::fields()))],
            'layout.*.page' => ['required', 'integer', 'min:1', 'max:10'],
            'layout.*.x' => ['required', 'numeric', 'min:0', 'max:1200'], 'layout.*.y' => ['required', 'numeric', 'min:0', 'max:1200'],
            'layout.*.width' => ['required', 'numeric', 'min:1', 'max:1200'], 'layout.*.height' => ['sometimes', 'numeric', 'min:1', 'max:1200'],
            'layout.*.font_size' => ['required', 'numeric', 'min:4', 'max:72'],
            'layout.*.line_height' => ['sometimes', 'numeric', 'min:4', 'max:144'], 'layout.*.wrap' => ['sometimes', 'boolean'],
            'layout.*.align' => ['required', Rule::in(['left', 'center', 'right'])], 'layout.*.font' => ['required', Rule::in(['serif', 'sans', 'mono'])],
            'layout.*.bold' => ['required', 'boolean'], 'layout.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'layout.*.text' => ['nullable', 'string', 'max:1000'],
        ]);
        foreach ($data['layout'] as $row) {
            $page = $data['pages'][$row['page'] - 1] ?? null;
            $height = in_array($row['key'], ['verification_qr', 'signer_left_qr', 'signer_center_qr', 'signer_right_qr'], true)
                ? (float) ($row['height'] ?? 0) : (float) $row['font_size'] * 25.4 / 72;
            if (!$page || $height <= 0 || $row['x'] + $row['width'] > $page['width'] + .1 || $row['y'] + $height > $page['height'] + .1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['layout' => 'Posisi teks harus berada di dalam halaman PDF.']);
            }
        }

        return DB::transaction(function () use ($event, $data) {
            $template = $event->certificateTemplate()->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(hash('sha256', json_encode($template->settings)), $data['version']), 409, 'Desain event berubah. Muat ulang sebelum menyimpan.');
            abort_unless(!empty($template->settings['pdf_path']), 422);
            $settings = $template->settings;
            $settings['pdf_layout'] = $data['layout'];
            $settings['pdf_pages'] = $data['pages'];
            $settings['render_mode'] = 'pdf';
            $template->update(['settings' => $settings]);

            return response()->json(['message' => 'Koordinat desain sertifikat event berhasil disimpan.', 'version' => hash('sha256', json_encode($settings))]);
        });
    }
}
