<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\BelongsToBar;

class Table extends Model
{
    use SoftDeletes, BelongsToBar;

    protected $table = 'tables';

    protected $fillable = [
        'bar_id',
        'table_number',
        'capacity',
        'status',
        'waiter_id',
        'notes',
        'color',
        'location_description',
        'created_by',
        'updated_by',
    ];

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function waiter()
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function waiterAssignments()
    {
        return $this->hasMany(WaiterTableAssignment::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeOccupied($query)
    {
        return $query->where('status', 'occupied');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['available', 'occupied', 'reserved']);
    }
}
