@extends('layouts.client')
@section('title','Waiter Dashboard')
@section('content')
<h1>Your Orders</h1>
<p class="text-muted mb-3">Logged in as: {{ auth()->user()->name }}</p>
<table class="table">
    <thead><tr><th>Ref</th><th>Table</th><th>Status</th><th>Total</th><th>Action</th></tr></thead>
    <tbody>
    @foreach($orders as $order)
        <tr>
            <td>{{ $order->order_reference }}</td>
            <td>{{ $order->table->table_number }}</td>
            <td>{{ ucfirst($order->status) }}</td>
            <td>₹{{ number_format($order->total_amount,2) }}</td>
            <td><a href="{{ route('orders.show',$order) }}" class="btn btn-sm btn-primary">View</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
