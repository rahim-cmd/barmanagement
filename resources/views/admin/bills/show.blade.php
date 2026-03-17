@extends('layouts.admin')
@section('title','Bill '.$bill->bill_number)
@section('content')
<h1>Bill {{ $bill->bill_number }}</h1>
<p><strong>Order:</strong> {{ $bill->order->order_reference ?? 'N/A' }}</p>
<p><strong>Status:</strong> {{ ucfirst($bill->status) }}</p>
<p><strong>Total:</strong> ₹{{ number_format($bill->total,2) }}</p>

@if($bill->status == 'generated')
    <a class="btn btn-primary" href="{{ route('bills.edit',$bill) }}">Edit</a>
    <form method="POST" action="{{ route('bills.mark-paid',$bill) }}" class="d-inline">
        @csrf
        <button class="btn btn-success">Mark Paid</button>
    </form>
@endif
<a class="btn btn-secondary" href="{{ route('bills.print',$bill) }}" target="_blank">Print Thermal Receipt</a>
@endsection
