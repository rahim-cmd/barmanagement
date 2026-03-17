<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaiterTableAssignment extends Model
{
    protected $table = 'waiter_table_assignments';

    protected $fillable = [
        'bar_id',
        'waiter_id',
        'table_id',
        'assigned_at',
        'released_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function waiter()
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'assigned');
    }

    public function scopeReleased($query)
    {
        return $query->where('status', 'released');
    }

    // Methods
    public function release()
    {
        $this->update([
            'status' => 'released',
            'released_at' => now(),
        ]);
    }
}
