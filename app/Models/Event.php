<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Event extends Model
{
    protected $fillable = ['title', 'slug', 'attendance_token', 'category', 'description', 'poster_path', 'location', 'meeting_url', 'organizer_name', 'organizer_email', 'organizer_phone', 'latitude', 'longitude', 'starts_at', 'ends_at', 'registration_opens_at', 'registration_closes_at', 'capacity', 'fee_amount', 'status', 'certificate_type', 'event_certificate_template_id', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_opens_at' => 'datetime', 'registration_closes_at' => 'datetime', 'fee_amount' => 'decimal:2'];
    }

    public function registrations() { return $this->hasMany(EventRegistration::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function certificateTemplate() { return $this->belongsTo(EventCertificateTemplate::class, 'event_certificate_template_id'); }
    public function tags() { return $this->belongsToMany(EventTag::class, 'event_event_tag'); }
    public function isRegistrationOpen(): bool
    {
        // Event datetimes come from datetime-local inputs and are stored as
        // Jakarta wall time. Compare those values in the same timezone instead
        // of comparing them to the application's UTC clock.
        $now = now('Asia/Jakarta');
        $opensAt = $this->registration_opens_at
            ? Carbon::parse($this->registration_opens_at->format('Y-m-d H:i:s'), 'Asia/Jakarta')
            : null;
        $closesAt = $this->registration_closes_at
            ? Carbon::parse($this->registration_closes_at->format('Y-m-d H:i:s'), 'Asia/Jakarta')
            : null;

        return $this->status === 'published'
            && (!$opensAt || $now->greaterThanOrEqualTo($opensAt))
            && (!$closesAt || $now->lessThanOrEqualTo($closesAt))
            && (!$this->capacity || $this->registrations()->where('status', 'registered')->count() < $this->capacity);
    }
}
