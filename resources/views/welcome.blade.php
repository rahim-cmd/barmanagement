@extends('layouts.client')

@section('title', config('app.name'))

@section('content')
<div class="text-center mt-5">
    <h1>Welcome to {{ config('app.name') }}</h1>
    <p class="lead">Manage your bar with ease.</p>
    <p>
        <a href="{{ route('login') }}" class="btn btn-primary me-2">Login</a>
        <a href="{{ route('register.bar') }}" class="btn btn-success">Register Your Bar</a>
    </p>
</div>
@endsection
