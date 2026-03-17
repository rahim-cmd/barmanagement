@extends('layouts.client')

@section('title', 'Bar Admin Password Reset')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Bar Admin Password Reset</h1>
                <p class="text-muted">Enter your bar admin email address. We will send you a secure reset link.</p>

                <form method="POST" action="{{ route('bar-admin.password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email address</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Send reset link</button>
                    <a href="{{ route('login') }}" class="btn btn-link">Back to login</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
