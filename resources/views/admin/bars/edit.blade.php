@extends('layouts.admin')
@section('title', 'Edit Bar')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Edit Bar: {{ $bar->name }}</h1>
    <a href="{{ route('admin.bars.show', $bar) }}" class="btn btn-outline-secondary">Back</a>
</div>

<form method="POST" action="{{ route('admin.bars.update', $bar) }}">
    @csrf
    @method('PUT')

    <div class="card mb-3">
        <div class="card-header fw-semibold">Bar Details</div>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Bar Name</label>
                <input type="text" name="name" value="{{ old('name', $bar->name) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Bar Email</label>
                <input type="email" name="email" value="{{ old('email', $bar->email) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $bar->phone) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">City</label>
                <input type="text" name="city" value="{{ old('city', $bar->city) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">State</label>
                <input type="text" name="state" value="{{ old('state', $bar->state) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <input type="text" name="country" value="{{ old('country', $bar->country) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Postal Code</label>
                <input type="text" name="postal_code" value="{{ old('postal_code', $bar->postal_code) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    @foreach(['active', 'inactive', 'suspended'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $bar->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2">{{ old('address', $bar->address) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $bar->description) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-semibold">Owner (Bar Admin)</div>
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label">Owner Name</label>
                <input type="text" name="owner_name" value="{{ old('owner_name', $owner?->name) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Owner Email</label>
                <input type="email" name="owner_email" value="{{ old('owner_email', $owner?->email) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Owner Phone</label>
                <input type="text" name="owner_phone" value="{{ old('owner_phone', $owner?->phone) }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">New Owner Password (optional)</label>
                <input type="password" name="owner_password" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="owner_password_confirmation" class="form-control">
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

    <button class="btn btn-primary">Save Changes</button>
</form>
@endsection
