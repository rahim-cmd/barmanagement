@extends('layouts.client')
@section('title','Bills')
@section('content')
<h1>Bills</h1>
<table class="table">
    <thead><tr><th>Number</th><th>Order</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    @foreach($bills as $bill)
        <tr>
            <td><a href="{{ route('bills.show',$bill) }}">{{ $bill->bill_number }}</a></td>
            <td>{{ $bill->order->order_reference ?? '-' }}</td>
            <td>₹{{ number_format($bill->total,2) }}</td>
            <td>{{ ucfirst($bill->status) }}</td>
            <td>
                <a class="btn btn-sm btn-info" href="{{ route('bills.show',$bill) }}">View</a>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $bills->links() }}
@endsection
