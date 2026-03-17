@extends('layouts.admin')

@section('title', 'Staff Management')

@section('content')
<h1>Staff Management</h1>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Add Staff Member</h5>
        <form method="POST" action="{{ route('staff.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <input type="text" name="name" class="form-control" placeholder="Full name" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
                <input type="email" name="email" class="form-control" placeholder="Email" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="phone" class="form-control" placeholder="Phone" value="{{ old('phone') }}">
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select" required>
                    <option value="waiter" @selected(old('role') === 'waiter')>Waiter</option>
                    <option value="cook" @selected(old('role') === 'cook')>Cook</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <div class="col-md-2">
                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm Password" required>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary">Add Staff</button>
            </div>
        </form>
        @if ($errors->any())
            <div class="text-danger mt-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>

<table class="table table-bordered table-hover">
    <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Orders Taken Today</th>
            <th>Orders Served Today</th>
            <th>Tables Served Today</th>
            <th>Last Served At</th>
            <th>Status</th>
            <th>Added On</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse($staff as $member)
            <tr>
                <td>{{ $member->name }}</td>
                <td>{{ $member->email }}</td>
                <td>{{ $member->phone ?? '-' }}</td>
                <td>{{ ucfirst($member->role) }}</td>
                <td>{{ $member->role === 'waiter' ? $member->orders_taken_today : '-' }}</td>
                <td>{{ $member->role === 'waiter' ? $member->orders_served_today : '-' }}</td>
                <td>{{ $member->role === 'waiter' ? $member->tables_served_today : '-' }}</td>
                <td>{{ $member->role === 'waiter' && $member->last_served_at ? \Carbon\Carbon::parse($member->last_served_at)->format('Y-m-d H:i') : '-' }}</td>
                <td>
                    <span class="badge {{ $member->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $member->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td>{{ $member->created_at->format('Y-m-d H:i') }}</td>
                <td>
                    <form method="POST" action="{{ route('staff.toggle-status', $member) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm {{ $member->is_active ? 'btn-warning' : 'btn-success' }}">
                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center">No waiter/cook staff added yet.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $staff->links() }}
@endsection
