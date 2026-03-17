@extends('layouts.admin')
@section('title','Edit Bill '.$bill->bill_number)
@section('content')
<h1>Edit Bill {{ $bill->bill_number }}</h1>
<form method="POST" action="{{ route('bills.update',$bill) }}">
    @csrf @method('PATCH')
    <div class="mb-3">
        <label class="form-label">Discount</label>
        <input type="number" step="0.01" name="discount" value="{{ old('discount',$bill->discount) }}" class="form-control">
        @error('discount')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">Tax</label>
        <input type="number" step="0.01" name="tax" value="{{ old('tax',$bill->tax) }}" class="form-control">
        @error('tax')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control">{{ old('notes',$bill->notes) }}</textarea>
        @error('notes')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary">Save</button>
    <a href="{{ route('bills.show',$bill) }}" class="btn btn-link">Cancel</a>
</form>
@endsection
