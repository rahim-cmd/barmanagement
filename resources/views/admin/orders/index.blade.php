@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
<h1>Orders</h1>
<a href="{{ route('orders.create') }}" class="btn btn-primary mb-3">New Order</a>
<table class="table table-hover">
    <thead><tr><th>Ref</th><th>Table</th><th>Waiter</th><th>Status</th><th>Total</th><th>Actions</th></tr></thead>
    <tbody>
    @foreach($orders as $order)
        <tr>
            <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_reference }}</a></td>
            <td>{{ $order->table->table_number }}</td>
            <td>{{ $order->waiter->name ?? '-' }}</td>
            <td>{{ ucfirst($order->status) }}</td>
            <td>₹{{ number_format($order->total_amount,2) }}</td>
            <td>
                <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-info">View</a>
                <form action="{{ route('orders.destroy', $order) }}" method="POST" class="d-inline">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $orders->links() }}
@endsection
