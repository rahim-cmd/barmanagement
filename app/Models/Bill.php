<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;
use App\Traits\LogsActivity;

class Bill extends Model
{
    use SoftDeletes, BelongsToBar, LogsActivity;

    protected $fillable = [
        'bar_id',
        'order_id',
        'bill_number',
        'subtotal',
        'tax',
        'discount',
        'total',
        'status',
        'payment_method',
        'notes',
        'printed_at',
        'paid_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'printed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->bill_number) {
                $model->bill_number = 'BILL-' . date('YmdHis') . '-' . random_int(1000, 9999);
            }
        });
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Scopes
    public function scopeGenerated($query)
    {
        return $query->where('status', 'generated');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    // Methods
    public function canBeModified()
    {
        return $this->status === 'generated' && !$this->paid_at;
    }

    public function markAsPaid($paymentMethod = null)
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_method' => $paymentMethod ?? $this->payment_method,
        ]);
    }
}
