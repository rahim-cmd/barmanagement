<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;
use App\Traits\LogsActivity;

class Order extends Model
{
    use SoftDeletes, BelongsToBar, LogsActivity;

    protected $fillable = [
        'bar_id',
        'table_id',
        'waiter_id',
        'served_by',
        'status',
        'total_amount',
        'discount',
        'tax',
        'prepared_at',
        'served_at',
        'special_instructions',
        'order_reference',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'prepared_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->order_reference) {
                $model->order_reference = 'ORD-' . date('YmdHis') . '-' . random_int(1000, 9999);
            }
        });
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function waiter()
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function servedBy()
    {
        return $this->belongsTo(User::class, 'served_by');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function bill()
    {
        return $this->hasOne(Bill::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePreparing($query)
    {
        return $query->where('status', 'preparing');
    }

    public function scopeServed($query)
    {
        return $query->where('status', 'served');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Methods
    public function calculateTotal()
    {
        $itemsTotal = $this->orderItems()->sum(\DB::raw('quantity * price_snapshot'));
        return $itemsTotal - $this->discount + $this->tax;
    }

    public function markAsPreparing()
    {
        $this->update(['status' => 'preparing']);
    }

    public function markAsPrepared()
    {
        $this->update(['status' => 'prepared', 'prepared_at' => now()]);
    }

    public function markAsServed()
    {
        $this->update(['status' => 'served', 'served_at' => now()]);
    }

    public function hasGeneratedBill(): bool
    {
        return $this->bill()->where('status', 'generated')->exists();
    }

    public function hasPaidBill(): bool
    {
        return $this->bill()->where('status', 'paid')->exists();
    }

    public function hasFoodItems(): bool
    {
        return $this->orderItems()
            ->whereHas('menuItem', function ($query) {
                $query->where('item_type', 'food');
            })
            ->exists();
    }

    public function hasOnlyLiquorItems(): bool
    {
        return $this->orderItems()->exists() && !$this->hasFoodItems();
    }
}
