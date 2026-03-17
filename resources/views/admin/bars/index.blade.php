@extends('layouts.admin')
@section('title', 'Bars Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">Bars Management</h1>
        <small class="text-muted">Superadmin control panel for all registered bars and subscriptions.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.bars.create') }}" class="btn btn-primary">Register New Bar</a>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Open Reports</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Total Bars</small><div class="h5 mb-0">{{ $stats['total_bars'] }}</div></div></div></div>
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Active</small><div class="h5 mb-0">{{ $stats['active_subscriptions'] }}</div></div></div></div>
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Trial</small><div class="h5 mb-0">{{ $stats['trial_bars'] }}</div></div></div></div>
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Expired</small><div class="h5 mb-0">{{ $stats['expired_bars'] }}</div></div></div></div>
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Pending Approval</small><div class="h5 mb-0">{{ $stats['pending_approvals'] }}</div></div></div></div>
    <div class="col-md-2"><div class="card"><div class="card-body"><small>Revenue</small><div class="h6 mb-0">₹{{ number_format($stats['total_platform_revenue'], 2) }}</div></div></div></div>
</div>

<div class="mb-3 d-flex gap-2">
    <a href="{{ route('admin.bars.index', ['filter' => 'all']) }}" class="btn btn-sm {{ ($filter ?? 'all') === 'all' ? 'btn-dark' : 'btn-outline-dark' }}">All Bars</a>
    <a href="{{ route('admin.bars.index', ['filter' => 'pending_approval']) }}" class="btn btn-sm {{ ($filter ?? 'all') === 'pending_approval' ? 'btn-warning' : 'btn-outline-warning' }}">Pending Approvals</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead>
            <tr>
                <th>Bar</th>
                <th>Owner</th>
                <th>Status</th>
                <th>Subscription</th>
                <th>Staff</th>
                <th>Orders</th>
                <th>Revenue</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($bars as $bar)
                <tr>
                    <td>
                        <a href="{{ route('admin.bars.show', $bar) }}" class="fw-semibold">{{ $bar->name }}</a>
                        <div><small class="text-muted">{{ $bar->email }}</small></div>
                    </td>
                    <td>{{ $bar->owner?->name ?? 'N/A' }}</td>
                    <td>
                        <span class="badge bg-{{ $bar->status === 'active' ? 'success' : ($bar->status === 'suspended' ? 'warning text-dark' : 'secondary') }}">
                            {{ ucfirst($bar->status) }}
                        </span>
                        @if($bar->lock_reason === 'Awaiting superadmin approval')
                            <span class="badge bg-warning text-dark">Pending Approval</span>
                        @endif
                        @if($bar->is_locked)
                            <span class="badge bg-danger">Locked</span>
                        @endif
                    </td>
                    <td>{{ ucfirst($bar->subscription_status) }}</td>
                    <td>{{ $bar->users_count }}</td>
                    <td>{{ $bar->orders_count }}</td>
                    <td>₹{{ number_format($bar->paid_revenue ?? 0, 2) }}</td>
                    <td class="d-flex flex-wrap gap-1">
                        @if($bar->lock_reason === 'Awaiting superadmin approval')
                            <form method="POST" action="{{ route('admin.bars.activate', $bar) }}">
                                @csrf
                                <button class="btn btn-sm btn-success">Approve</button>
                            </form>
                        @endif
                        <a class="btn btn-sm btn-primary" href="{{ route('admin.bars.show', $bar) }}">View</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.bars.edit', $bar) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.bars.destroy', $bar) }}" onsubmit="return confirm('Delete this bar?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No bars found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $bars->links() }}</div>
@endsection
