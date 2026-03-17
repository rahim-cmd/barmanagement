@extends('layouts.admin')
@section('title', 'Bar Details')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-0">{{ $bar->name }}</h1>
        <small class="text-muted">{{ $bar->email }} • {{ $bar->city }} {{ $bar->country ? ', ' . $bar->country : '' }}</small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.bars.edit', $bar) }}" class="btn btn-outline-secondary">Edit Bar</a>
        <a href="{{ route('admin.bars.index') }}" class="btn btn-outline-dark">Back to Bars</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Staff</small><div class="h5 mb-0">{{ $stats['staff_count'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Menu Items</small><div class="h5 mb-0">{{ $stats['menu_items_count'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Orders</small><div class="h5 mb-0">{{ $stats['orders_count'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><small>Paid Revenue</small><div class="h5 mb-0">₹{{ number_format($stats['paid_revenue'], 2) }}</div></div></div></div>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">Status & Subscription Controls</div>
    <div class="card-body">
        <div class="mb-3">
            <strong>Status:</strong> {{ ucfirst($bar->status) }} |
            <strong>Subscription:</strong> {{ ucfirst($bar->subscription_status) }} |
            <strong>Locked:</strong> {{ $bar->is_locked ? 'Yes' : 'No' }}
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <form method="POST" action="{{ route('admin.bars.activate', $bar) }}">@csrf<button class="btn btn-success btn-sm">Activate</button></form>
            <form method="POST" action="{{ route('admin.bars.suspend', $bar) }}" class="d-flex gap-2">
                @csrf
                <input class="form-control form-control-sm" name="reason" placeholder="Suspend reason">
                <button class="btn btn-warning btn-sm">Suspend</button>
            </form>
            <form method="POST" action="{{ route('admin.bars.unlock', $bar) }}">@csrf<button class="btn btn-primary btn-sm">Unlock</button></form>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <form method="POST" action="{{ route('admin.bars.extend-trial', $bar) }}" class="border rounded p-2">
                    @csrf
                    <label class="form-label form-label-sm">Extend Trial (days)</label>
                    <input type="number" name="days" min="1" max="30" class="form-control form-control-sm mb-2" value="7" required>
                    <button class="btn btn-outline-secondary btn-sm w-100">Extend Trial</button>
                </form>
            </div>
            <div class="col-md-4">
                <form method="POST" action="{{ route('admin.bars.extend-subscription', $bar) }}" class="border rounded p-2">
                    @csrf
                    <label class="form-label form-label-sm">Manual Subscription Extension (days)</label>
                    <input type="number" name="days" min="1" max="365" class="form-control form-control-sm mb-2" value="30" required>
                    <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Notes (optional)">
                    <button class="btn btn-outline-primary btn-sm w-100">Extend Without Payment</button>
                </form>
            </div>
            <div class="col-md-4">
                <form method="POST" action="{{ route('admin.bars.renew-with-gateway', $bar) }}" class="border rounded p-2">
                    @csrf
                    <label class="form-label form-label-sm">Renew Using Payment Gateway</label>
                    <select name="payment_gateway" class="form-select form-select-sm mb-2" required>
                        <option value="razorpay">Razorpay</option>
                        <option value="stripe">Stripe</option>
                    </select>
                    <button class="btn btn-outline-success btn-sm w-100">Process Renewal</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Staff Management</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bars.staff.store', $bar) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-4"><input class="form-control form-control-sm" name="name" placeholder="Name" required></div>
                    <div class="col-md-4"><input class="form-control form-control-sm" name="email" placeholder="Email" required></div>
                    <div class="col-md-4"><input class="form-control form-control-sm" name="phone" placeholder="Phone"></div>
                    <div class="col-md-4">
                        <select name="role" class="form-select form-select-sm" required>
                            <option value="bar_admin">Bar Admin</option>
                            <option value="waiter">Waiter</option>
                            <option value="cook">Cook</option>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="password" name="password" class="form-control form-control-sm" placeholder="Password" required></div>
                    <div class="col-md-3"><input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Confirm" required></div>
                    <div class="col-md-2 d-flex align-items-center">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input me-1" type="checkbox" name="is_active" value="1" checked> Active
                    </div>
                    <div class="col-md-12"><button class="btn btn-sm btn-primary">Add Staff</button></div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                        @forelse($staff as $member)
                            <tr>
                                <td>{{ $member->name }}<br><small class="text-muted">{{ $member->email }}</small></td>
                                <td>{{ $member->role }}</td>
                                <td>{{ $member->is_active ? 'Active' : 'Inactive' }}</td>
                                <td class="d-flex flex-wrap gap-1">
                                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#staff-edit-{{ $member->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.bars.staff.destroy', [$bar, $member]) }}" onsubmit="return confirm('Delete this staff member?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="staff-edit-{{ $member->id }}">
                                <td colspan="4">
                                    <form method="POST" action="{{ route('admin.bars.staff.update', [$bar, $member]) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-3"><input class="form-control form-control-sm" name="name" value="{{ $member->name }}" required></div>
                                        <div class="col-md-3"><input class="form-control form-control-sm" name="email" value="{{ $member->email }}" required></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" name="phone" value="{{ $member->phone }}"></div>
                                        <div class="col-md-2">
                                            <select name="role" class="form-select form-select-sm" required>
                                                @foreach(['bar_admin', 'waiter', 'cook'] as $role)
                                                    <option value="{{ $role }}" @selected($member->role === $role)>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-center gap-1">
                                            <input type="hidden" name="is_active" value="0">
                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($member->is_active)> Active
                                        </div>
                                        <div class="col-md-3"><input type="password" name="password" class="form-control form-control-sm" placeholder="New password"></div>
                                        <div class="col-md-3"><input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Confirm"></div>
                                        <div class="col-md-3"><button class="btn btn-sm btn-success">Save</button></div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No staff found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-semibold">Menu & Category Management</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bars.categories.store', $bar) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-4"><input class="form-control form-control-sm" name="name" placeholder="Category name" required></div>
                    <div class="col-md-4"><input class="form-control form-control-sm" name="description" placeholder="Description"></div>
                    <div class="col-md-2">
                        <select name="status" class="form-select form-select-sm"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add Category</button></div>
                </form>

                <form method="POST" action="{{ route('admin.bars.menu-items.store', $bar) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-3">
                        <select name="category_id" class="form-select form-select-sm" required>
                            <option value="">Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><input class="form-control form-control-sm" name="name" placeholder="Item name" required></div>
                    <div class="col-md-2"><input class="form-control form-control-sm" name="price" type="number" step="0.01" min="0" placeholder="Price" required></div>
                    <div class="col-md-2">
                        <select name="item_type" class="form-select form-select-sm"><option value="food">Food</option><option value="liquor">Liquor</option></select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add Item</button></div>
                    <div class="col-md-3"><input class="form-control form-control-sm" name="cost" type="number" step="0.01" min="0" placeholder="Cost"></div>
                    <div class="col-md-3"><input class="form-control form-control-sm" name="preparation_time" type="number" min="1" placeholder="Prep time"></div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm"><option value="available">Available</option><option value="unavailable">Unavailable</option></select>
                    </div>
                    <div class="col-md-3 d-flex align-items-center">
                        <input type="hidden" name="is_veg" value="0">
                        <input type="checkbox" class="form-check-input me-1" name="is_veg" value="1"> Veg
                    </div>
                </form>

                <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead>
                        <tbody>
                        @forelse($menuItems as $item)
                            <tr>
                                <td>{{ $item->name }}<br><small class="text-muted">{{ $item->item_type }} • {{ $item->status }}</small></td>
                                <td>{{ $item->category?->name }}</td>
                                <td>₹{{ number_format($item->price, 2) }}</td>
                                <td class="d-flex gap-1">
                                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#menu-edit-{{ $item->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.bars.menu-items.destroy', [$bar, $item]) }}" onsubmit="return confirm('Delete this menu item?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="menu-edit-{{ $item->id }}">
                                <td colspan="4">
                                    <form method="POST" action="{{ route('admin.bars.menu-items.update', [$bar, $item]) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-3">
                                            <select name="category_id" class="form-select form-select-sm" required>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}" @selected($item->category_id === $category->id)>{{ $category->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3"><input class="form-control form-control-sm" name="name" value="{{ $item->name }}" required></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" name="price" type="number" step="0.01" value="{{ $item->price }}" required></div>
                                        <div class="col-md-2">
                                            <select name="item_type" class="form-select form-select-sm">
                                                <option value="food" @selected($item->item_type === 'food')>Food</option>
                                                <option value="liquor" @selected($item->item_type === 'liquor')>Liquor</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="available" @selected($item->status === 'available')>Available</option>
                                                <option value="unavailable" @selected($item->status === 'unavailable')>Unavailable</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" name="cost" type="number" step="0.01" value="{{ $item->cost }}" placeholder="Cost"></div>
                                        <div class="col-md-2"><input class="form-control form-control-sm" name="preparation_time" type="number" value="{{ $item->preparation_time }}" placeholder="Prep"></div>
                                        <div class="col-md-2 d-flex align-items-center"><input type="hidden" name="is_veg" value="0"><input type="checkbox" class="form-check-input me-1" name="is_veg" value="1" @checked($item->is_veg)>Veg</div>
                                        <div class="col-md-3"><input class="form-control form-control-sm" name="description" value="{{ $item->description }}" placeholder="Description"></div>
                                        <div class="col-md-2"><button class="btn btn-success btn-sm">Save</button></div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No menu items found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header fw-semibold">Orders Management</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.bars.orders.store', $bar) }}" class="row g-2 mb-3">
            @csrf
            <div class="col-md-2">
                <select name="table_id" class="form-select form-select-sm" required>
                    <option value="">Table</option>
                    @foreach($tables as $table)
                        <option value="{{ $table->id }}">{{ $table->table_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="waiter_id" class="form-select form-select-sm" required>
                    <option value="">Waiter / Admin</option>
                    @foreach($barAdminsAndWaiters as $staffMember)
                        <option value="{{ $staffMember->id }}">{{ $staffMember->name }} ({{ $staffMember->role }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" required>
                    @foreach(['pending', 'preparing', 'prepared', 'served', 'completed', 'cancelled'] as $status)
                        <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="number" min="0" step="0.01" name="total_amount" class="form-control form-control-sm" placeholder="Total"></div>
            <div class="col-md-2"><input type="number" min="0" step="0.01" name="tax" class="form-control form-control-sm" placeholder="Tax"></div>
            <div class="col-md-1"><button class="btn btn-primary btn-sm w-100">Add</button></div>
            <div class="col-md-3"><input type="number" min="0" step="0.01" name="discount" class="form-control form-control-sm" placeholder="Discount"></div>
            <div class="col-md-9"><input type="text" name="special_instructions" class="form-control form-control-sm" placeholder="Special instructions"></div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Ref</th><th>Table</th><th>Waiter</th><th>Status</th><th>Total</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->order_reference }}</td>
                        <td>{{ $order->table?->table_number }}</td>
                        <td>{{ $order->waiter?->name }}</td>
                        <td>{{ ucfirst($order->status) }}</td>
                        <td>₹{{ number_format($order->total_amount, 2) }}</td>
                        <td class="d-flex gap-1">
                            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#order-edit-{{ $order->id }}">Edit</button>
                            <form method="POST" action="{{ route('admin.bars.orders.destroy', [$bar, $order]) }}" onsubmit="return confirm('Delete this order?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="order-edit-{{ $order->id }}">
                        <td colspan="6">
                            <form method="POST" action="{{ route('admin.bars.orders.update', [$bar, $order]) }}" class="row g-2">
                                @csrf
                                @method('PUT')
                                <div class="col-md-2">
                                    <select name="table_id" class="form-select form-select-sm" required>
                                        @foreach($tables as $table)
                                            <option value="{{ $table->id }}" @selected($order->table_id === $table->id)>{{ $table->table_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="waiter_id" class="form-select form-select-sm" required>
                                        @foreach($barAdminsAndWaiters as $staffMember)
                                            <option value="{{ $staffMember->id }}" @selected($order->waiter_id === $staffMember->id)>{{ $staffMember->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select form-select-sm" required>
                                        @foreach(['pending', 'preparing', 'prepared', 'served', 'completed', 'cancelled'] as $status)
                                            <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="total_amount" value="{{ $order->total_amount }}"></div>
                                <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="tax" value="{{ $order->tax }}"></div>
                                <div class="col-md-2"><input class="form-control form-control-sm" type="number" step="0.01" name="discount" value="{{ $order->discount }}"></div>
                                <div class="col-md-10"><input class="form-control form-control-sm" name="special_instructions" value="{{ $order->special_instructions }}" placeholder="Special instructions"></div>
                                <div class="col-md-2"><button class="btn btn-success btn-sm">Save</button></div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">No orders found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger mt-3">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
