@extends('layouts.admin')
@section('title','Menu Management')
@section('content')
<h1>Menu</h1>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<h2>Categories</h2>
<form method="POST" action="{{ route('categories.store') }}" class="row g-3 mb-4">
    @csrf
    <div class="col-md-4">
        <input type="text" name="name" class="form-control" placeholder="Category name" required>
    </div>
    <div class="col-md-4">
        <input type="text" name="description" class="form-control" placeholder="Description">
    </div>
    <div class="col-md-2">
        <input type="color" name="color" class="form-control form-control-color" title="Choose color">
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary">Add Category</button>
    </div>
</form>

<table class="table table-bordered mb-5">
    <thead><tr><th>Name</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    @foreach($categories as $cat)
        <tr>
            <td>{{ $cat->name }}</td>
            <td>{{ $cat->description }}</td>
            <td>{{ $cat->status }}</td>
            <td>
                <form method="POST" action="{{ route('categories.update',$cat) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <input type="hidden" name="name" value="{{ $cat->name }}">
                    <input type="hidden" name="description" value="{{ $cat->description }}">
                    <input type="hidden" name="status" value="{{ $cat->status == 'active' ? 'inactive' : 'active' }}">
                    <button class="btn btn-sm btn-secondary">Toggle Status</button>
                </form>
                <form method="POST" action="{{ route('categories.destroy',$cat) }}" class="d-inline">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger" onclick="return confirm('Delete category?')">Delete</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<h2>Add Menu Item</h2>
<div class="alert alert-info py-2">
    <strong>Pricing guide:</strong>
    For <strong>food</strong>, set <strong>Price</strong> as Full price and optionally set Half price.
    For <strong>liquor</strong>, set Peg price and/or Bottle price. <strong>Cost</strong> is your purchase/preparation cost.
</div>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Add Food Item</div>
            <div class="card-body">
                <div class="menu-item-response mb-2"></div>
                <form method="POST" action="{{ route('menu-items.store') }}" data-ajax-menu-item enctype="multipart/form-data" class="row g-2">
                    @csrf
                    <input type="hidden" name="item_type" value="food">
                    <div class="col-12">
                        <select name="category_id" class="form-select" required>
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="name" class="form-control" placeholder="Food item name" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="price" class="form-control" placeholder="Full Price" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="half_price" class="form-control" placeholder="Half Price"></div>
                    <div class="col-6"><input type="number" step="0.01" name="cost" class="form-control" placeholder="Cost"></div>
                    <div class="col-6"><input type="number" name="preparation_time" class="form-control" min="1" placeholder="Preparation time (mins)"></div>
                    <div class="col-6">
                        <select name="status" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="unavailable">Unavailable</option>
                        </select>
                    </div>
                    <div class="col-6 d-flex align-items-center">
                        <input type="hidden" name="is_veg" value="0">
                        <input type="checkbox" name="is_veg" value="1" class="form-check-input me-2"> Veg
                    </div>
                    <div class="col-12"><textarea name="description" class="form-control" rows="2" placeholder="Description"></textarea></div>
                    <div class="col-12"><button class="btn btn-success" type="submit">Add Food Item</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Add Liquor Item</div>
            <div class="card-body">
                <div class="menu-item-response mb-2"></div>
                <form method="POST" action="{{ route('menu-items.store') }}" data-ajax-menu-item enctype="multipart/form-data" class="row g-2">
                    @csrf
                    <input type="hidden" name="item_type" value="liquor">
                    <div class="col-12">
                        <select name="category_id" class="form-select" required>
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="name" class="form-control" placeholder="Liquor name" required></div>
                    <div class="col-6"><input type="number" step="0.01" name="peg_price" class="form-control" placeholder="Peg Price"></div>
                    <div class="col-6"><input type="number" step="0.01" name="bottle_price" class="form-control" placeholder="Bottle Price"></div>
                    <div class="col-6"><input type="number" step="0.01" name="cost" class="form-control" placeholder="Cost"></div>
                    <div class="col-6">
                        <select name="status" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="unavailable">Unavailable</option>
                        </select>
                    </div>
                    <div class="col-12"><textarea name="description" class="form-control" rows="2" placeholder="Brand / size notes"></textarea></div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Add Liquor Item</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const forms = document.querySelectorAll('form[data-ajax-menu-item]');

    document.querySelectorAll('[data-edit-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const rowId = button.getAttribute('data-edit-toggle');
            const row = document.getElementById(rowId);
            if (!row) {
                return;
            }

            row.classList.toggle('d-none');
        });
    });

    document.querySelectorAll('[data-edit-cancel]').forEach(function (button) {
        button.addEventListener('click', function () {
            const rowId = button.getAttribute('data-edit-cancel');
            const row = document.getElementById(rowId);
            if (!row) {
                return;
            }

            row.classList.add('d-none');
        });
    });

    forms.forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const responseBox = form.closest('.card-body').querySelector('.menu-item-response');
            const submitButton = form.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;

            responseBox.innerHTML = '';
            submitButton.disabled = true;
            submitButton.textContent = 'Saving...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const payload = await response.json();

                if (!response.ok) {
                    const errors = payload.errors || {};
                    const items = Object.values(errors).flat().map(function (message) {
                        return '<li>' + message + '</li>';
                    }).join('');

                    responseBox.innerHTML = '<div class="alert alert-danger mb-0"><ul class="mb-0">'
                        + (items || '<li>Unable to save item.</li>')
                        + '</ul></div>';
                    return;
                }

                responseBox.innerHTML = '<div class="alert alert-success mb-0">'
                    + (payload.message || 'Item added successfully!')
                    + '</div>';

                form.reset();
                setTimeout(function () {
                    window.location.reload();
                }, 700);
            } catch (error) {
                responseBox.innerHTML = '<div class="alert alert-danger mb-0">Something went wrong while saving.</div>';
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            }
        });
    });
})();
</script>
@endpush

@foreach($categories as $cat)
    <h3>{{ $cat->name }}</h3>
    <table class="table table-sm mb-4">
        <thead><tr><th>Item</th><th>Type</th><th>Price Details</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($cat->menuItems as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td>{{ ucfirst($item->item_type ?? 'food') }}</td>
                <td>
                    @if(($item->item_type ?? 'food') === 'liquor')
                        Peg: ₹{{ number_format($item->peg_price ?? $item->price, 2) }}<br>
                        Bottle: {{ $item->bottle_price !== null ? '₹'.number_format($item->bottle_price, 2) : '-' }}
                    @else
                        Full: ₹{{ number_format($item->price,2) }}<br>
                        Half: ₹{{ number_format($item->half_price ?? 0,2) }}
                    @endif
                </td>
                <td>{{ $item->status }}</td>
                <td>
                    <button type="button" class="btn btn-sm btn-info" data-edit-toggle="edit-item-{{ $item->id }}">Edit {{ ($item->item_type ?? 'food') === 'liquor' ? 'Liquor' : 'Food' }}</button>
                    <form method="POST" action="{{ route('menu-items.update',$item) }}" class="d-inline">
                        @csrf @method('PATCH')
                        <input type="hidden" name="category_id" value="{{ $item->category_id }}">
                        <input type="hidden" name="item_type" value="{{ $item->item_type ?? 'food' }}">
                        <input type="hidden" name="name" value="{{ $item->name }}">
                        <input type="hidden" name="price" value="{{ $item->price }}">
                        <input type="hidden" name="status" value="{{ $item->status == 'available' ? 'unavailable' : 'available' }}">
                        <button class="btn btn-sm btn-secondary">Toggle Status</button>
                    </form>
                    <form method="POST" action="{{ route('menu-items.destroy',$item) }}" class="d-inline">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger" onclick="return confirm('Delete item?')">Delete</button>
                    </form>
                </td>
            </tr>
            <tr id="edit-item-{{ $item->id }}" class="d-none bg-light">
                <td colspan="5">
                    @if(($item->item_type ?? 'food') === 'liquor')
                        <form method="POST" action="{{ route('menu-items.update',$item) }}" class="row g-2 align-items-end">
                            @csrf @method('PATCH')
                            <input type="hidden" name="item_type" value="liquor">
                            <div class="col-md-3">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" value="{{ $item->name }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select" required>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected($category->id == $item->category_id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Peg Price</label>
                                <input type="number" step="0.01" name="peg_price" class="form-control" value="{{ $item->peg_price }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Bottle Price</label>
                                <input type="number" step="0.01" name="bottle_price" class="form-control" value="{{ $item->bottle_price }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Cost</label>
                                <input type="number" step="0.01" name="cost" class="form-control" value="{{ $item->cost }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="available" @selected($item->status === 'available')>Available</option>
                                    <option value="unavailable" @selected($item->status === 'unavailable')>Unavailable</option>
                                </select>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button class="btn btn-primary" type="submit">Save Liquor</button>
                                <button class="btn btn-outline-secondary" type="button" data-edit-cancel="edit-item-{{ $item->id }}">Cancel</button>
                            </div>
                        </form>
                    @else
                        <form method="POST" action="{{ route('menu-items.update',$item) }}" class="row g-2 align-items-end">
                            @csrf @method('PATCH')
                            <input type="hidden" name="item_type" value="food">
                            <div class="col-md-3">
                                <label class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" value="{{ $item->name }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select" required>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected($category->id == $item->category_id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Full</label>
                                <input type="number" step="0.01" name="price" class="form-control" value="{{ $item->price }}" required>
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Half</label>
                                <input type="number" step="0.01" name="half_price" class="form-control" value="{{ $item->half_price }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Cost</label>
                                <input type="number" step="0.01" name="cost" class="form-control" value="{{ $item->cost }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Prep</label>
                                <input type="number" name="preparation_time" min="1" class="form-control" value="{{ $item->preparation_time }}">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">Veg</label>
                                <select name="is_veg" class="form-select">
                                    <option value="1" @selected($item->is_veg)>Yes</option>
                                    <option value="0" @selected(!$item->is_veg)>No</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="available" @selected($item->status === 'available')>Available</option>
                                    <option value="unavailable" @selected($item->status === 'unavailable')>Unavailable</option>
                                </select>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button class="btn btn-success" type="submit">Save Food</button>
                                <button class="btn btn-outline-secondary" type="button" data-edit-cancel="edit-item-{{ $item->id }}">Cancel</button>
                            </div>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endforeach
@endsection
