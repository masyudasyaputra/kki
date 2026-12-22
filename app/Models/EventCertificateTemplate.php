<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventCertificateTemplate extends Model
{
    protected $fillable = ['name', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function event() { return $this->hasOne(Event::class, 'event_certificate_template_id'); }
}
