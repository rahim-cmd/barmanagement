@extends('layouts.admin')

@section('title', 'Super Admin Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">Platform Command Center</h1>
        <small class="text-muted">Logged in as: {{ auth()->user()->name }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.bars.create') }}" class="btn btn-success">Register New Bar</a>
        <a href="{{ route('admin.bars.index') }}" class="btn btn-primary">Manage Bars</a>
        <a href="{{ route('admin.tickets.index') }}" class="btn btn-outline-danger">Support Desk</a>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Revenue Reports</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Total Bars</h6><div class="fs-4 fw-bold">{{ $stats['total_bars'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Active Subscriptions</h6><div class="fs-4 fw-bold">{{ $stats['active_subscriptions'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Pending Approvals</h6><div class="fs-4 fw-bold">{{ $stats['pending_approvals'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Open Support Tickets</h6><div id="live-open-tickets" class="fs-4 fw-bold">{{ $stats['open_tickets'] }}</div></div></div></div>
    <div class="col-12 col-md-6 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><h6>Monthly Revenue</h6><div class="fs-4 fw-bold">₹{{ number_format($stats['monthly_revenue'],2) }}</div></div></div></div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Pending Bar Approvals</span>
        <a href="{{ route('admin.bars.index', ['filter' => 'pending_approval']) }}" class="btn btn-sm btn-outline-warning">View All Pending</a>
    </div>
    <div class="table-responsive">
        <table class="table table-striped mb-0 align-middle">
            <thead><tr><th>Bar</th><th>Owner</th><th>Registered</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($pendingBars as $bar)
                <tr>
                    <td><a href="{{ route('admin.bars.show', $bar) }}">{{ $bar->name }}</a></td>
                    <td>{{ $bar->owner?->name ?? 'N/A' }}</td>
                    <td>{{ $bar->created_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.bars.activate', $bar) }}">
                            @csrf
                            <button class="btn btn-sm btn-success">Approve Now</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3">No pending approvals.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Recent Bars</div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Created</th></tr></thead>
                    <tbody>
                    @forelse($recentBars as $bar)
                        <tr>
                            <td><a href="{{ route('admin.bars.show', $bar) }}">{{ $bar->name }}</a></td>
                            <td>{{ $bar->email }}</td>
                            <td>{{ $bar->subscription_status }}</td>
                            <td>{{ $bar->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4">No bars found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Latest Support Tickets</div>
            <ul class="list-group list-group-flush" id="live-ticket-list">
                @forelse($recentTickets as $ticket)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">#{{ $ticket->id }} {{ $ticket->subject }}</div>
                            <small class="text-muted">{{ $ticket->bar->name ?? 'N/A' }} • {{ ucfirst($ticket->priority) }}</small>
                        </div>
                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-primary">Open</a>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No tickets yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Recent Payments</div>
            <ul class="list-group list-group-flush">
                @forelse($recentPayments as $p)
                    <li class="list-group-item">
                        <div class="fw-semibold">{{ $p->bar->name ?? 'N/A' }} • ₹{{ number_format($p->amount,2) }}</div>
                        <small class="text-muted">{{ $p->status }} • {{ $p->created_at->diffForHumans() }}</small>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No payments yet.</li>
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
        if (data.role !== 'super_admin') return;

        const dashboard = data.dashboard || {};
        const openTickets = document.getElementById('live-open-tickets');
        if (openTickets) openTickets.textContent = dashboard.open_tickets ?? 0;

        const list = document.getElementById('live-ticket-list');
        if (!list) return;

        const tickets = Array.isArray(dashboard.latest_tickets) ? dashboard.latest_tickets : [];
        if (tickets.length === 0) {
            list.innerHTML = '<li class="list-group-item text-muted">No tickets yet.</li>';
            return;
        }

        list.innerHTML = tickets.map(function (ticket) {
            const url = ticket.url ? ' href="' + escapeHtml(ticket.url) + '"' : '';
            return '<li class="list-group-item d-flex justify-content-between align-items-center">'
                + '<div><div class="fw-semibold">#' + escapeHtml(ticket.id) + ' ' + escapeHtml(ticket.subject) + '</div>'
                + '<small class="text-muted">' + escapeHtml(ticket.bar_name || 'N/A') + ' • ' + escapeHtml((ticket.priority || '').charAt(0).toUpperCase() + (ticket.priority || '').slice(1)) + '</small></div>'
                + '<a class="btn btn-sm btn-primary"' + url + '>Open</a></li>';
        }).join('');
    });
})();
</script>
@endpush
