@extends('layouts.admin')

@section('title', 'Support Desk')

@section('content')
<h1 class="h3 mb-3">Support Desk (Super Admin)</h1>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Bar</th><th>Subject</th><th>Priority</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($tickets as $ticket)
                <tr>
                    <td>#{{ $ticket->id }}</td>
                    <td>{{ $ticket->bar->name ?? 'N/A' }}</td>
                    <td>{{ $ticket->subject }}</td>
                    <td><span class="badge bg-{{ $ticket->priority === 'high' ? 'danger' : ($ticket->priority === 'medium' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($ticket->priority) }}</span></td>
                    <td><span class="badge bg-info text-dark">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span></td>
                    <td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
                    <td><a class="btn btn-sm btn-primary" href="{{ route('admin.tickets.show', $ticket) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4">No tickets found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
