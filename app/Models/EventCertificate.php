<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventCertificate extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['snapshot' => 'array', 'previous_versions' => 'array', 'issued_at' => 'datetime', 'sent_at' => 'datetime']; }
    public function registration() { return $this->belongsTo(EventRegistration::class, 'event_registration_id'); }
}
