<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToBar;

class PaymentTransaction extends Model
{
    use BelongsToBar;
    protected $fillable = [
        'bar_id',
        'subscription_id',
        'amount',
        'type',
        'status',
        'payment_gateway',
        'transaction_id',
        'reference_number',
        'gateway_response',
        'error_message',
        'payment_method',
        'processed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeSuccess($query)
    {
        return $query->where('status', 'success');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
