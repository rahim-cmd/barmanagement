<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;

class MenuItem extends Model
{
    use SoftDeletes, BelongsToBar;

    protected $fillable = [
        'bar_id',
        'category_id',
        'item_type',
        'name',
        'description',
        'price',
        'half_price',
        'peg_price',
        'bottle_price',
        'image_path',
        'status',
        'is_veg',
        'preparation_time',
        'display_order',
        'ingredients',
        'cost',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'half_price' => 'decimal:2',
            'peg_price' => 'decimal:2',
            'bottle_price' => 'decimal:2',
            'cost' => 'decimal:2',
            'is_veg' => 'boolean',
        ];
    }

    public function resolvePriceByServing(?string $servingType): float
    {
        $serving = strtolower((string) ($servingType ?: ''));

        if ($this->item_type === 'liquor') {
            if ($serving === 'bottle' && $this->bottle_price !== null) {
                return (float) $this->bottle_price;
            }

            if ($serving === 'peg' && $this->peg_price !== null) {
                return (float) $this->peg_price;
            }

            return (float) ($this->peg_price ?? $this->bottle_price ?? $this->price);
        }

        if ($serving === 'half' && $this->half_price !== null) {
            return (float) $this->half_price;
        }

        return (float) $this->price;
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function liquorInventory()
    {
        return $this->hasOne(LiquorInventory::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeVeg($query)
    {
        return $query->where('is_veg', true);
    }

    public function scopeNonVeg($query)
    {
        return $query->where('is_veg', false);
    }

    public function scopeLiquor($query)
    {
        return $query->where('item_type', 'liquor');
    }
}
