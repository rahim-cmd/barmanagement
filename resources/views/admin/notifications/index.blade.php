@extends('layouts.admin')

@section('title', 'Notifications')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Notifications</h1>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="btn btn-outline-secondary">Mark All Read</button></form>
</div>

<div class="card shadow-sm">
    <ul class="list-group list-group-flush">
        @forelse($notifications as $notification)
            <li class="list-group-item d-flex justify-content-between align-items-start {{ $notification->read_at ? '' : 'bg-light' }}">
                <div class="me-3">
                    <div class="fw-semibold">{{ $notification->title }}</div>
                    <div class="text-muted small">{{ $notification->message }}</div>
                    <div class="small text-secondary">{{ $notification->created_at->diffForHumans() }}</div>
                </div>
                <div class="d-flex gap-2">
                    @if($notification->action_url)
                        <a href="{{ $notification->action_url }}" class="btn btn-sm btn-primary">Open</a>
                    @endif
                    @if(!$notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-dark">Read</button></form>
                    @endif
                </div>
            </li>
        @empty
            <li class="list-group-item text-center text-muted py-4">No notifications available.</li>
        @endforelse
    </ul>
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
