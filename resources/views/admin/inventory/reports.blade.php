@extends('layouts.admin')

@section('title', 'Liquor Sales Reports')

@section('content')
<h1>Liquor Sales Reports</h1>

@if($itemSales->isEmpty())
    <div class="alert alert-info">
        No data is here right now. Add liquor items and complete some sales to see this report.
    </div>
@endif

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5>Daily Sale</h5>
                <h3>₹{{ number_format($dailySale, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5>Weekly Sale</h5>
                <h3>₹{{ number_format($weeklySale, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5>Monthly Sale</h5>
                <h3>₹{{ number_format($monthlySale, 2) }}</h3>
            </div>
        </div>
    </div>
</div>

<form method="GET" action="{{ route('inventory.reports') }}" class="row g-3 mb-4">
    <div class="col-md-3">
        <label class="form-label">From</label>
        <input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">To</label>
        <input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}">
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-primary">Generate Report</button>
    </div>
</form>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Liquor Item</th>
            <th>Quantity Sold</th>
            <th>Sales Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse($itemSales as $sale)
            <tr>
                <td>{{ $sale->item_name }}</td>
                <td>{{ number_format($sale->qty_sold, 2) }}</td>
                <td>₹{{ number_format($sale->sales_amount, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="text-center">No data is here right now. Add liquor stock/items and sales first.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
