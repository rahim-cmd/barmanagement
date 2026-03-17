<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;

class OrderItem extends Model
{
    use SoftDeletes, BelongsToBar;

    protected $fillable = [
        'order_id',
        'menu_item_id',
        'bar_id',
        'quantity',
        'serving_type',
        'price_snapshot',
        'total',
        'special_instructions',
        'status',
        'prepared_at',
    ];

    protected function casts(): array
    {
        return [
            'price_snapshot' => 'decimal:2',
            'total' => 'decimal:2',
            'prepared_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->total) {
                $model->total = $model->quantity * $model->price_snapshot;
            }
        });
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function bar()
    {
        return $this->belongsTo(Bar::class);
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

    public function scopePrepared($query)
    {
        return $query->where('status', 'prepared');
    }

    public function getTotalPriceAttribute()
    {
        return $this->total;
    }
}
