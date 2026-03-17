<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicketHistory extends Model
{
    protected $fillable = [
        'ticket_id',
        'actor_user_id',
        'actor_role',
        'action',
        'note',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function ticket()
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
