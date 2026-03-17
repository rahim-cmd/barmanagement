<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\SupportTicketHistory;
use App\Models\User;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function barIndex()
    {
        $bar = auth()->user()->bar;

        $tickets = SupportTicket::with(['creator'])
            ->where('bar_id', $bar->id)
            ->latest()
            ->paginate(15);

        return view('admin.support.bar-index', compact('tickets'));
    }

    public function barStore(Request $request)
    {
        $bar = auth()->user()->bar;

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'priority' => 'required|in:low,medium,high',
        ]);

        $ticket = SupportTicket::create([
            'bar_id' => $bar->id,
            'created_by' => auth()->id(),
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => 'open',
            'last_bar_admin_response_at' => now(),
        ]);

        SupportTicketHistory::create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => auth()->id(),
            'actor_role' => auth()->user()->role,
            'action' => 'created',
            'note' => $validated['description'],
        ]);

        $superAdmins = User::where('role', 'super_admin')->get();
        foreach ($superAdmins as $superAdmin) {
            Notification::create([
                'bar_id' => $bar->id,
                'user_id' => $superAdmin->id,
                'type' => 'support_ticket_created',
                'title' => 'New Support Ticket',
                'message' => "Ticket from {$bar->name}: {$ticket->subject}",
                'action_url' => route('admin.tickets.show', $ticket),
                'related_id' => $ticket->id,
            ]);
        }

        return back()->with('success', 'Support ticket submitted successfully.');
    }

    public function barShow(SupportTicket $ticket)
    {
        if ($ticket->bar_id !== auth()->user()->bar_id) {
            abort(403);
        }

        $ticket->load(['creator', 'histories.actor']);

        return view('admin.support.show', compact('ticket'));
    }

    public function barClose(Request $request, SupportTicket $ticket)
    {
        if ($ticket->bar_id !== auth()->user()->bar_id) {
            abort(403);
        }

        $validated = $request->validate([
            'note' => 'nullable|string|max:2000',
        ]);

        $ticket->update([
            'status' => 'closed',
            'closed_by' => 'bar_admin',
            'closed_at' => now(),
            'last_bar_admin_response_at' => now(),
        ]);

        SupportTicketHistory::create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => auth()->id(),
            'actor_role' => auth()->user()->role,
            'action' => 'closed_by_bar_admin',
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('success', 'Ticket closed successfully.');
    }

    public function superIndex()
    {
        $tickets = SupportTicket::with(['bar', 'creator'])
            ->latest()
            ->paginate(25);

        return view('admin.support.super-index', compact('tickets'));
    }

    public function superShow(SupportTicket $ticket)
    {
        $ticket->load(['bar', 'creator', 'histories.actor']);

        return view('admin.support.show', compact('ticket'));
    }

    public function superUpdate(Request $request, SupportTicket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'note' => 'nullable|string|max:2000',
        ]);

        $payload = [
            'status' => $validated['status'],
            'last_super_admin_response_at' => now(),
        ];

        if ($validated['status'] === 'closed') {
            $payload['closed_by'] = 'super_admin';
            $payload['closed_at'] = now();
        }

        $ticket->update($payload);

        SupportTicketHistory::create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => auth()->id(),
            'actor_role' => auth()->user()->role,
            'action' => 'status_updated',
            'note' => $validated['note'] ?? null,
            'meta' => ['status' => $validated['status']],
        ]);

        $barAdmins = User::where('bar_id', $ticket->bar_id)
            ->where('role', 'bar_admin')
            ->get();

        foreach ($barAdmins as $admin) {
            Notification::create([
                'bar_id' => $ticket->bar_id,
                'user_id' => $admin->id,
                'type' => 'support_ticket_updated',
                'title' => 'Support Ticket Updated',
                'message' => "Ticket #{$ticket->id} status changed to {$validated['status']}",
                'action_url' => route('support.tickets.show', $ticket),
                'related_id' => $ticket->id,
            ]);
        }

        return back()->with('success', 'Ticket updated successfully.');
    }
}
