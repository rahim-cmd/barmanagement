@extends('layouts.admin')
@section('title','Subscription')
@section('content')
<h1>Subscription for {{ $bar->name }}</h1>
<p><strong>Status:</strong> {{ ucfirst($subscription->status ?? 'none') }}</p>
<p><strong>Started:</strong> {{ $subscription->started_at?->format('Y-m-d') }}</p>
<p><strong>Expires:</strong> {{ $subscription->expires_at?->format('Y-m-d') }}</p>
<a href="{{ route('subscription.renew', $bar) }}" class="btn btn-primary">Renew / Pay</a>

<h2 class="mt-4">Payment History</h2>
<table class="table table-sm">
    <thead><tr><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($paymentHistory as $tr)
        <tr>
            <td>{{ $tr->created_at->format('Y-m-d') }}</td>
            <td>₹{{ number_format($tr->amount,2) }}</td>
            <td>{{ ucfirst($tr->status) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $paymentHistory->links() }}
@endsection
