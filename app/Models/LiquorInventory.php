<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiquorInventory extends Model
{
    protected $fillable = [
        'bar_id',
        'menu_item_id',
        'opening_stock',
        'current_stock',
        'reorder_level',
        'unit',
        'last_restocked_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_stock' => 'decimal:2',
            'current_stock' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'last_restocked_at' => 'datetime',
        ];
    }

    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }
}
