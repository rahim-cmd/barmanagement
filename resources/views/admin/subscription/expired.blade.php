@extends('layouts.admin')
@section('title','Subscription Expired')
@section('content')
<div class="alert alert-warning">
    <h4>Subscription Expired</h4>
    <p>Your subscription has expired. Please renew to regain access.</p>
    <a href="{{ route('subscription.renew', $bar) }}" class="btn btn-primary">Renew Now</a>
</div>
@endsection
