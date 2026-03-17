@extends('layouts.admin')

@section('title', 'Liquor Inventory')

@section('content')
<h1>Liquor Inventory</h1>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Add New Liquor Item (Professional Setup)</h5>
        <form method="POST" action="{{ route('inventory.store-item') }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <select name="category_id" class="form-select" required>
                    <option value="">Select Category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="name" class="form-control" placeholder="Liquor Item Name" required>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" min="0" name="price" class="form-control" placeholder="Selling Price" required>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" min="0" name="cost" class="form-control" placeholder="Purchase Cost">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" required>
                    <option value="available">Available</option>
                    <option value="unavailable">Unavailable</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" step="0.01" min="0" name="opening_stock" class="form-control" placeholder="Opening Stock" required>
            </div>
            <div class="col-md-3">
                <input type="number" step="0.01" min="0" name="reorder_level" class="form-control" placeholder="Reorder Level">
            </div>
            <div class="col-md-2">
                <input type="text" name="unit" class="form-control" placeholder="Unit (ml/bottle/peg)">
            </div>
            <div class="col-md-4">
                <input type="text" name="description" class="form-control" placeholder="Description (optional)">
            </div>
            <div class="col-md-12">
                <button class="btn btn-primary">Create Liquor Item & Add Opening Stock</button>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Adjust Existing Liquor Stock</h5>
        <form method="POST" action="{{ route('inventory.adjust') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <select name="menu_item_id" class="form-select" required>
                    <option value="">Select Existing Liquor Item</option>
                    @foreach($liquorItems as $liquor)
                        <option value="{{ $liquor->id }}">{{ $liquor->name }} ({{ $liquor->category->name ?? 'Uncategorized' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select" required>
                    <option value="add">Add Stock</option>
                    <option value="remove">Remove Stock</option>
                    <option value="set">Set Current</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" placeholder="Quantity" required>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" min="0" name="reorder_level" class="form-control" placeholder="Reorder Level">
            </div>
            <div class="col-md-1">
                <input type="text" name="unit" class="form-control" placeholder="Unit">
            </div>
            <div class="col-md-1">
                <button class="btn btn-secondary">Update</button>
            </div>
        </form>
    </div>
</div>

<table class="table table-bordered table-hover">
    <thead>
        <tr>
            <th>Item</th>
            <th>Category</th>
            <th>Opening</th>
            <th>Current</th>
            <th>Reorder</th>
            <th>Unit</th>
            <th>Last Restocked</th>
        </tr>
    </thead>
    <tbody>
        @forelse($inventories as $inventory)
            <tr>
                <td>{{ $inventory->menuItem->name ?? 'Deleted Item' }}</td>
                <td>{{ $inventory->menuItem->category->name ?? '-' }}</td>
                <td>{{ number_format($inventory->opening_stock, 2) }}</td>
                <td class="{{ $inventory->current_stock <= $inventory->reorder_level ? 'text-danger fw-bold' : '' }}">{{ number_format($inventory->current_stock, 2) }}</td>
                <td>{{ number_format($inventory->reorder_level, 2) }}</td>
                <td>{{ $inventory->unit }}</td>
                <td>{{ $inventory->last_restocked_at?->format('Y-m-d H:i') ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center">No liquor inventory records yet.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $inventories->links() }}
@endsection
