<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $fillable = [
        'bar_id',
        'created_by',
        'subject',
        'description',
        'priority',
        'status',
        'closed_by',
        'closed_at',
        'last_bar_admin_response_at',
        'last_super_admin_response_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'last_bar_admin_response_at' => 'datetime',
            'last_super_admin_response_at' => 'datetime',
        ];
    }

    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function histories()
    {
        return $this->hasMany(SupportTicketHistory::class, 'ticket_id')->latest();
    }
}
