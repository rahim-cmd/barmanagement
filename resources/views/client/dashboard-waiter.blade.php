@extends('layouts.client')

@section('title', 'Waiter Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">Waiter Dashboard</h1>
        <small class="text-muted">Logged in as: {{ auth()->user()->name }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.create') }}" class="btn btn-primary">Add Order</a>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Manage Orders</a>
        <a href="{{ route('notifications.index') }}" class="btn btn-outline-dark">Notifications</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body"><h6>Active Orders</h6><div id="live-active-orders" class="fs-3 fw-bold">{{ $stats['active_orders'] }}</div></div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body"><h6>Completed Today</h6><div id="live-completed-today" class="fs-3 fw-bold">{{ $stats['completed_today'] }}</div></div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body"><h6>Bills Generated Today</h6><div id="live-bills-today" class="fs-3 fw-bold">{{ $stats['generated_bills_today'] }}</div></div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">My Orders</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Ref</th><th>Table</th><th>Status</th><th>Total</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>{{ $order->order_reference }}</td>
                            <td>{{ $order->table->table_number ?? '-' }}</td>
                            <td><span class="badge bg-info text-dark">{{ ucfirst($order->status) }}</span></td>
                            <td>₹{{ number_format($order->total_amount, 2) }}</td>
                            <td><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-primary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4">No active orders right now.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Notifications</span>
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <ul class="list-group list-group-flush" id="live-notification-list">
                @forelse($notifications as $notification)
                    <li class="list-group-item">
                        <div class="fw-semibold">{{ $notification->title }}</div>
                        <small class="text-muted d-block">{{ $notification->message }}</small>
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
        if (data.role !== 'waiter') return;

        const dashboard = data.dashboard || {};
        const activeOrders = document.getElementById('live-active-orders');
        const completedToday = document.getElementById('live-completed-today');
        const billsToday = document.getElementById('live-bills-today');

        if (activeOrders) activeOrders.textContent = dashboard.active_orders ?? 0;
        if (completedToday) completedToday.textContent = dashboard.completed_today ?? 0;
        if (billsToday) billsToday.textContent = dashboard.generated_bills_today ?? 0;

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
                + '<small class="text-muted d-block">' + escapeHtml(notification.message) + '</small>'
                + '</li>';
        }).join('');
    });
})();
</script>
@endpush
