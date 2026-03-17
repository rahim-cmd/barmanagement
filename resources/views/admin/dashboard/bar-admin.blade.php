@extends('layouts.admin')

@section('title', 'Bar Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">{{ $bar->name }} Dashboard</h1>
        <small class="text-muted">Logged in as: {{ auth()->user()->name }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.create') }}" class="btn btn-primary">New Order</a>
        <a href="{{ route('support.tickets.index') }}" class="btn btn-outline-secondary">Support Tickets</a>
        <a href="{{ route('inventory.index') }}" class="btn btn-outline-dark">Inventory</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Today's Sales</h6><div class="fs-4 fw-bold">₹<span id="live-todays-sales">{{ number_format($stats['todays_sales'],2) }}</span></div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Pending Orders</h6><div id="live-pending-orders" class="fs-4 fw-bold">{{ $stats['pending_orders'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Active Staff</h6><div class="fs-4 fw-bold">{{ $stats['staff_count'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Open Tickets</h6><div id="live-open-tickets" class="fs-4 fw-bold">{{ $stats['open_tickets'] }}</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Recent Orders</div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Ref</th><th>Table</th><th>Status</th><th>Total</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_reference }}</a></td>
                            <td>{{ $order->table->table_number ?? '-' }}</td>
                            <td>{{ ucfirst($order->status) }}</td>
                            <td>₹{{ number_format($order->total_amount,2) }}</td>
                            <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">View</a>
                                    @if($order->status !== 'completed' && !$order->hasGeneratedBill() && auth()->user()->can('generateBill', $order))
                                        <form method="POST" action="{{ route('orders.generate-bill', $order) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-primary">Generate Bill</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4">No recent orders.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Latest Notifications</div>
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
        if (data.role !== 'bar_admin') return;

        const dashboard = data.dashboard || {};
        const pendingOrders = document.getElementById('live-pending-orders');
        const openTickets = document.getElementById('live-open-tickets');
        const todaysSales = document.getElementById('live-todays-sales');

        if (pendingOrders) pendingOrders.textContent = dashboard.pending_orders ?? 0;
        if (openTickets) openTickets.textContent = dashboard.open_tickets ?? 0;
        if (todaysSales) todaysSales.textContent = Number(dashboard.todays_sales ?? 0).toFixed(2);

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
