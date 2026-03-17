@extends('layouts.admin')

@section('title', 'Ticket #'.$ticket->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Ticket #{{ $ticket->id }} - {{ $ticket->subject }}</h1>
    <span class="badge bg-info text-dark">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <p class="mb-1"><strong>Bar:</strong> {{ $ticket->bar->name ?? '-' }}</p>
        <p class="mb-1"><strong>Priority:</strong> {{ ucfirst($ticket->priority) }}</p>
        <p class="mb-1"><strong>Created By:</strong> {{ $ticket->creator->name ?? '-' }}</p>
        <p class="mb-0"><strong>Description:</strong> {{ $ticket->description }}</p>
    </div>
</div>

@if(auth()->user()->isSuperAdmin())
<div class="card shadow-sm mb-3">
    <div class="card-header fw-semibold">Update Ticket</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="row g-3">
            @csrf @method('PATCH')
            <div class="col-md-3">
                <select name="status" class="form-select" required>
                    @foreach(['open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed'] as $value => $label)
                        <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-9"><input type="text" name="note" class="form-control" placeholder="Support note"></div>
            <div class="col-12"><button class="btn btn-primary">Update</button></div>
        </form>
    </div>
</div>
@elseif($ticket->status !== 'closed')
<div class="card shadow-sm mb-3">
    <div class="card-header fw-semibold">Close Ticket</div>
    <div class="card-body">
        <form method="POST" action="{{ route('support.tickets.close', $ticket) }}" class="row g-3">
            @csrf @method('PATCH')
            <div class="col-md-9"><input type="text" name="note" class="form-control" placeholder="Closing note (optional)"></div>
            <div class="col-md-3"><button class="btn btn-warning">Close Ticket</button></div>
        </form>
    </div>
</div>
@endif

<div class="card shadow-sm">
    <div class="card-header fw-semibold">Ticket History</div>
    <ul class="list-group list-group-flush">
        @forelse($ticket->histories as $history)
            <li class="list-group-item">
                <div class="fw-semibold">{{ strtoupper($history->action) }}</div>
                <div class="small text-muted">{{ $history->created_at->format('Y-m-d H:i') }} by {{ $history->actor->name ?? $history->actor_role ?? 'System' }}</div>
                @if($history->note)
                    <div>{{ $history->note }}</div>
                @endif
            </li>
        @empty
            <li class="list-group-item text-muted">No history available.</li>
        @endforelse
    </ul>
</div>
@endsection
