@extends('layouts.admin')
@section('title', 'Create Bar')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Register New Bar</h1>
    <a href="{{ route('admin.bars.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

<form method="POST" action="{{ route('admin.bars.store') }}">
    @csrf
    <div class="card mb-3">
        <div class="card-header fw-semibold">Bar Details</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Bar Name</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Bar Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">City</label>
                <input type="text" name="city" value="{{ old('city') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">State</label>
                <input type="text" name="state" value="{{ old('state') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <input type="text" name="country" value="{{ old('country') }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Postal Code</label>
                <input type="text" name="postal_code" value="{{ old('postal_code') }}" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2">{{ old('address') }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-semibold">Owner (Bar Admin)</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Owner Name</label>
                <input type="text" name="owner_name" value="{{ old('owner_name') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Owner Email</label>
                <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Owner Phone</label>
                <input type="text" name="owner_phone" value="{{ old('owner_phone') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Password</label>
                <input type="password" name="owner_password" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="owner_password_confirmation" class="form-control" required>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <button class="btn btn-primary">Create Bar</button>
</form>
@endsection
