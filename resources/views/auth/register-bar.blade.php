@extends('layouts.client')

@section('title', 'Register Bar')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Register Your Bar</div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.bar.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="bar_name" class="form-label">Bar Name</label>
                        <input id="bar_name" type="text" class="form-control" name="bar_name" value="{{ old('bar_name') }}" required autofocus>
                        @error('bar_name')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="bar_email" class="form-label">Bar Email</label>
                        <input id="bar_email" type="email" class="form-control" name="bar_email" value="{{ old('bar_email') }}" required>
                        @error('bar_email')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="owner_name" class="form-label">Owner Name</label>
                        <input id="owner_name" type="text" class="form-control" name="owner_name" value="{{ old('owner_name') }}" required>
                        @error('owner_name')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="owner_email" class="form-label">Owner Email</label>
                        <input id="owner_email" type="email" class="form-control" name="owner_email" value="{{ old('owner_email') }}" required>
                        @error('owner_email')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" type="text" class="form-control" name="phone" value="{{ old('phone') }}" required>
                        @error('phone')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" class="form-control" name="address" rows="2" required>{{ old('address') }}</textarea>
                        @error('address')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input id="city" type="text" class="form-control" name="city" value="{{ old('city') }}" required>
                            @error('city')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="state" class="form-label">State</label>
                            <input id="state" type="text" class="form-control" name="state" value="{{ old('state') }}" required>
                            @error('state')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input id="country" type="text" class="form-control" name="country" value="{{ old('country') }}" required>
                            @error('country')<div class="text-danger">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" class="form-control" name="password" required>
                        @error('password')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Register</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
