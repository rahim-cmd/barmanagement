<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\SupportTicketHistory;
use App\Models\User;
use Illuminate\Console\Command;

class AutoCloseSupportTickets extends Command
{
    protected $signature = 'app:auto-close-support-tickets';

    protected $description = 'Automatically close resolved support tickets after 3 days without bar admin response';

    public function handle(): int
    {
        $cutoff = now()->subDays(3);

        $tickets = SupportTicket::where('status', 'resolved')
            ->whereNotNull('last_super_admin_response_at')
            ->where('last_super_admin_response_at', '<=', $cutoff)
            ->where(function ($query) {
                $query->whereNull('last_bar_admin_response_at')
                    ->orWhereColumn('last_bar_admin_response_at', '<', 'last_super_admin_response_at');
            })
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->update([
                'status' => 'closed',
                'closed_by' => 'auto',
                'closed_at' => now(),
            ]);

            SupportTicketHistory::create([
                'ticket_id' => $ticket->id,
                'actor_role' => 'system',
                'action' => 'auto_closed',
                'note' => 'Automatically closed after 3 days without bar admin response.',
            ]);

            $barAdmins = User::where('bar_id', $ticket->bar_id)
                ->where('role', 'bar_admin')
                ->get();

            foreach ($barAdmins as $admin) {
                Notification::create([
                    'bar_id' => $ticket->bar_id,
                    'user_id' => $admin->id,
                    'type' => 'support_ticket_auto_closed',
                    'title' => 'Ticket Auto Closed',
                    'message' => "Ticket #{$ticket->id} has been automatically closed due to no response.",
                    'action_url' => route('support.tickets.show', $ticket),
                    'related_id' => $ticket->id,
                ]);
            }
        }

        $this->info("Auto-closed {$tickets->count()} ticket(s).");

        return self::SUCCESS;
    }
}
