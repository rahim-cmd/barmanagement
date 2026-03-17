@extends('layouts.admin')
@section('title','Reports')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Superadmin Reports</h1>
    <a href="{{ route('admin.bars.index') }}" class="btn btn-outline-secondary">Back to Bars</a>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">Generate Module Reports</div>
    <div class="card-body d-flex flex-wrap gap-2">
        @foreach(['bars' => 'Bars', 'staff' => 'Staff', 'menu_items' => 'Menu Items', 'orders' => 'Orders', 'bills' => 'Bills', 'subscriptions' => 'Subscriptions', 'payments' => 'Payments', 'tickets' => 'Support Tickets'] as $key => $label)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports.export', ['module' => $key]) }}">Export {{ $label }} CSV</a>
        @endforeach
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Bars</small><div class="h5 mb-0">{{ $moduleCounts['bars'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Staff</small><div class="h5 mb-0">{{ $moduleCounts['staff'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Menu Items</small><div class="h5 mb-0">{{ $moduleCounts['menu_items'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Orders</small><div class="h5 mb-0">{{ $moduleCounts['orders'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Bills</small><div class="h5 mb-0">{{ $moduleCounts['bills'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Subscriptions</small><div class="h5 mb-0">{{ $moduleCounts['subscriptions'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Transactions</small><div class="h5 mb-0">{{ $moduleCounts['transactions'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Tickets</small><div class="h5 mb-0">{{ $moduleCounts['tickets'] }}</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Monthly Revenue</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Month</th><th>Amount</th></tr></thead>
                    <tbody>
                    @forelse($monthlyRevenue as $row)
                        <tr>
                            <td>{{ $row->month_key }}</td>
                            <td>₹{{ number_format($row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-muted">No paid bills yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Top Bars by Revenue</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Bar</th><th>Revenue</th></tr></thead>
                    <tbody>
                    @forelse($topBars as $bar)
                        <tr>
                            <td><a href="{{ route('admin.bars.show', $bar) }}">{{ $bar->name }}</a></td>
                            <td>₹{{ number_format($bar->bills_sum_total ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-muted">No data available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header fw-semibold">Recent Payment Transactions</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Bar</th><th>Amount</th><th>Gateway</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($recentTransactions as $transaction)
                <tr>
                    <td>{{ $transaction->bar?->name ?? 'N/A' }}</td>
                    <td>₹{{ number_format($transaction->amount, 2) }}</td>
                    <td>{{ strtoupper($transaction->payment_gateway) }}</td>
                    <td>{{ ucfirst($transaction->status) }}</td>
                    <td>{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No transactions found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
