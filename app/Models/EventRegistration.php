<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRegistration extends Model
{
    protected $fillable = ['event_id', 'user_id', 'status', 'payment_status', 'fee_amount', 'payment_proof_path', 'payment_review_note', 'payment_reviewed_by', 'payment_reviewed_at', 'checked_in_at', 'checked_in_by', 'status_updated_by'];
    protected function casts(): array { return ['checked_in_at' => 'datetime', 'payment_reviewed_at' => 'datetime', 'fee_amount' => 'decimal:2']; }
    public function event() { return $this->belongsTo(Event::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function certificate() { return $this->hasOne(EventCertificate::class); }
    public function paymentReviewer() { return $this->belongsTo(User::class, 'payment_reviewed_by'); }
}
