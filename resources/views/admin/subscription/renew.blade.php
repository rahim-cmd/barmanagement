@extends('layouts.admin')
@section('title','Renew Subscription')
@section('content')
<h1>Renew {{ $bar->name }} Subscription</h1>
<form method="POST" action="{{ route('subscription.renew.process', $bar) }}">
    @csrf
    <div class="mb-3">
        <label class="form-label">Payment Method</label>
        <select name="payment_method" class="form-select" required>
            <option value="razorpay">Razorpay</option>
            <option value="stripe">Stripe</option>
        </select>
    </div>
    <button class="btn btn-success">Proceed to Payment</button>
</form>
@endsection
