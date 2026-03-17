@extends('layouts.client')

@section('title', 'Cook Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">Cook Dashboard</h1>
        <small class="text-muted">Logged in as: {{ auth()->user()->name }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Kitchen Orders</a>
        <a href="{{ route('notifications.index') }}" class="btn btn-outline-dark">Notifications</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100"><div class="card-body"><h6>Food Orders Pending</h6><div id="live-food-pending" class="fs-3 fw-bold">{{ $stats['food_orders_pending'] }}</div></div></div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100"><div class="card-body"><h6>Prepared Today</h6><div id="live-food-prepared" class="fs-3 fw-bold">{{ $stats['food_orders_prepared_today'] }}</div></div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Kitchen Queue</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Ref</th><th>Table</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>{{ $order->order_reference }}</td>
                            <td>{{ $order->table->table_number ?? '-' }}</td>
                            <td><span class="badge bg-warning text-dark">{{ ucfirst($order->status) }}</span></td>
                            <td><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-primary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4">No kitchen orders right now.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Recent Notifications</div>
            <ul class="list-group list-group-flush" id="live-notification-list">
                @forelse($notifications as $notification)
                    <li class="list-group-item">
                        <div class="fw-semibold">{{ $notification->title }}</div>
                        <small class="text-muted">{{ $notification->message }}</small>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No notifications yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function escapeHtml(input) {
        return (input ?? '').toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    window.addEventListener('live:snapshot', function (event) {
        const data = event.detail || {};
        if (data.role !== 'cook') return;

        const dashboard = data.dashboard || {};
        const pendingEl = document.getElementById('live-food-pending');
        const preparedEl = document.getElementById('live-food-prepared');

        if (pendingEl) pendingEl.textContent = dashboard.food_orders_pending ?? 0;
        if (preparedEl) preparedEl.textContent = dashboard.food_orders_prepared_today ?? 0;

        const list = document.getElementById('live-notification-list');
        if (!list) return;

        const notifications = Array.isArray(data.notifications) ? data.notifications.slice(0, 8) : [];
        if (notifications.length === 0) {
            list.innerHTML = '<li class="list-group-item text-muted">No notifications yet.</li>';
            return;
        }

        list.innerHTML = notifications.map(function (notification) {
            return '<li class="list-group-item">'
                + '<div class="fw-semibold">' + escapeHtml(notification.title) + '</div>'
                + '<small class="text-muted">' + escapeHtml(notification.message) + '</small>'
                + '</li>';
        }).join('');
    });
})();
</script>
@endpush
