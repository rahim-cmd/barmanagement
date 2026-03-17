@extends('layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Support Tickets</h1>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold">Raise New Ticket</div>
    <div class="card-body">
        <form method="POST" action="{{ route('support.tickets.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4"><input type="text" name="subject" class="form-control" placeholder="Issue subject" required></div>
            <div class="col-md-3">
                <select name="priority" class="form-select" required>
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
            <div class="col-md-12"><textarea name="description" class="form-control" rows="3" placeholder="Describe the issue in detail" required></textarea></div>
            <div class="col-md-12"><button class="btn btn-primary">Submit Ticket</button></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Subject</th><th>Priority</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($tickets as $ticket)
                <tr>
                    <td>#{{ $ticket->id }}</td>
                    <td>{{ $ticket->subject }}</td>
                    <td><span class="badge bg-{{ $ticket->priority === 'high' ? 'danger' : ($ticket->priority === 'medium' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($ticket->priority) }}</span></td>
                    <td><span class="badge bg-info text-dark">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span></td>
                    <td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
                    <td><a class="btn btn-sm btn-primary" href="{{ route('support.tickets.show', $ticket) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-4">No support tickets yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
