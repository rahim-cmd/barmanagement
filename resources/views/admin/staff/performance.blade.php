@extends('layouts.admin')

@section('title', 'Waiter Performance')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="mb-1">Waiter Performance Report</h3>
        <p class="text-muted mb-0">Track waiter output for payroll and operations.</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('staff.performance') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" class="form-control" value="{{ old('from', $from->toDateString()) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control" value="{{ old('to', $to->toDateString()) }}">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Apply Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('staff.performance') }}">Reset</a>
                <a class="btn btn-success ms-auto" href="{{ route('staff.performance', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'export' => 'csv']) }}">Export CSV</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1">Orders Taken</p>
                <h4 class="mb-0">{{ $summary['orders_taken'] }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1">Orders Served</p>
                <h4 class="mb-0">{{ $summary['orders_served'] }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1">Tables Served</p>
                <h4 class="mb-0">{{ $summary['tables_served'] }}</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1">Served Revenue</p>
                <h4 class="mb-0">Rs. {{ number_format($summary['served_revenue'], 2) }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Performance by Waiter</strong>
        <span class="text-muted small">{{ $from->format('M d, Y') }} - {{ $to->format('M d, Y') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>Waiter</th>
                    <th>Contact</th>
                    <th class="text-end">Taken</th>
                    <th class="text-end">Served</th>
                    <th class="text-end">Tables</th>
                    <th class="text-end">Revenue</th>
                    <th>First Activity</th>
                    <th>Last Activity</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['waiter_name'] }}</td>
                        <td>
                            <div>{{ $row['email'] ?: '-' }}</div>
                            <small class="text-muted">{{ $row['phone'] ?: '-' }}</small>
                        </td>
                        <td class="text-end">{{ $row['orders_taken'] }}</td>
                        <td class="text-end">{{ $row['orders_served'] }}</td>
                        <td class="text-end">{{ $row['tables_served'] }}</td>
                        <td class="text-end">Rs. {{ number_format($row['served_revenue'], 2) }}</td>
                        <td>
                            @if($row['first_order_at'] || $row['first_served_at'])
                                {{ $row['first_order_at'] ? \Illuminate\Support\Carbon::parse($row['first_order_at'])->format('M d, Y h:i A') : \Illuminate\Support\Carbon::parse($row['first_served_at'])->format('M d, Y h:i A') }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if($row['last_served_at'] || $row['last_order_at'])
                                {{ $row['last_served_at'] ? \Illuminate\Support\Carbon::parse($row['last_served_at'])->format('M d, Y h:i A') : \Illuminate\Support\Carbon::parse($row['last_order_at'])->format('M d, Y h:i A') }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No waiter data found for selected range.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
