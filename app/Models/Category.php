<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;

class Category extends Model
{
    use SoftDeletes, BelongsToBar;

    protected $fillable = [
        'bar_id',
        'name',
        'description',
        'display_order',
        'status',
        'color',
        'icon',
        'created_by',
        'updated_by',
    ];

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
