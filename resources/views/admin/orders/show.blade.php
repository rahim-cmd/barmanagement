@extends('layouts.admin')

@section('title', 'Order Details')

@section('content')
<h1>Order {{ $order->order_reference }}</h1>
<p><strong>Table:</strong> {{ $order->table->table_number }}</p>
<p><strong>Status:</strong> {{ ucfirst($order->status) }}</p>
<p><strong>Total:</strong> ₹{{ number_format($order->total_amount,2) }}</p>

<h4>Items</h4>
<table class="table table-bordered">
    <thead><tr><th>Item</th><th>Serving</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
    <tbody>
    @foreach($order->orderItems as $item)
        @continue(auth()->user()->isCook() && ($item->menuItem?->item_type ?? 'food') !== 'food')
        <tr>
            <td>{{ $item->menuItem->name ?? 'Deleted' }}</td>
            <td>{{ ucfirst($item->serving_type ?? (($item->menuItem?->item_type ?? 'food') === 'liquor' ? 'peg' : 'full')) }}</td>
            <td>₹{{ number_format($item->price_snapshot,2) }}</td>
            <td>{{ $item->quantity }}</td>
            <td>₹{{ number_format($item->total,2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="btn-group mt-3" role="group">
    @if($order->status === 'pending' && auth()->user()->can('markPreparing', $order))
        <form method="POST" action="{{ route('orders.mark-preparing', $order) }}">@csrf<button class="btn btn-warning">Mark Preparing</button></form>
    @endif
    @if($order->status === 'preparing' && auth()->user()->can('markPrepared', $order))
        <form method="POST" action="{{ route('orders.mark-prepared', $order) }}">@csrf<button class="btn btn-info">Mark Prepared</button></form>
    @endif
    @if(in_array($order->status,['preparing','prepared']) && auth()->user()->can('markServed', $order))
        <form method="POST" action="{{ route('orders.mark-served', $order) }}">@csrf<button class="btn btn-success">Mark Served</button></form>
    @endif
    @if($order->status !== 'completed' && auth()->user()->can('generateBill', $order))
        <form method="POST" action="{{ route('orders.generate-bill', $order) }}">@csrf<button class="btn btn-primary">Generate Bill</button></form>
    @endif
</div>

@can('addItems', $order)
    <hr>
    <h5>Add Items {{ $order->hasGeneratedBill() ? '(Bill will be updated)' : '' }}</h5>
    <form method="POST" action="{{ route('orders.add-items', $order) }}">
        @csrf
        <div id="items-container">
            <div class="item-row d-flex mb-2">
                <select name="items[0][menu_item_id]" class="form-select me-2" required>
                    <option value="">Select item</option>
                    @foreach(($categories ?? []) as $cat)
                        <optgroup label="{{ $cat->name }}">
                            @foreach($cat->menuItems as $menuItem)
                                <option value="{{ $menuItem->id }}" data-item-type="{{ $menuItem->item_type ?? 'food' }}">
                                    {{ $menuItem->name }}
                                    @if(($menuItem->item_type ?? 'food') === 'liquor')
                                        - Peg ₹{{ number_format($menuItem->peg_price ?? $menuItem->price, 2) }} / Bottle ₹{{ number_format($menuItem->bottle_price ?? 0, 2) }}
                                    @else
                                        - Full ₹{{ number_format($menuItem->price, 2) }} / Half ₹{{ number_format($menuItem->half_price ?? 0, 2) }}
                                    @endif
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <select name="items[0][serving_type]" class="form-select me-2 serving-select" required>
                    <option value="full">Full</option>
                    <option value="half">Half</option>
                </select>
                <input type="number" name="items[0][quantity]" class="form-control me-2" value="1" min="1" required>
                <button class="btn btn-danger btn-sm remove-item" type="button">&times;</button>
            </div>
        </div>
        <button type="button" id="add-item" class="btn btn-secondary mb-3">Add Another Item</button>
        <div><button class="btn btn-primary">Add Items</button></div>
    </form>

    @push('scripts')
    <script>
    let itemIndex = 1;
    function refreshServingOptions(row) {
        const itemSelect = row.querySelector('select[name*="[menu_item_id]"]');
        const servingSelect = row.querySelector('.serving-select');
        const itemType = itemSelect?.selectedOptions?.[0]?.dataset?.itemType || 'food';

        const options = itemType === 'liquor'
            ? [{ value: 'peg', label: 'Peg' }, { value: 'bottle', label: 'Bottle' }]
            : [{ value: 'full', label: 'Full' }, { value: 'half', label: 'Half' }];

        servingSelect.innerHTML = options.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');
    }

    document.getElementById('add-item')?.addEventListener('click', function () {
        const container = document.getElementById('items-container');
        const row = container.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('select, input').forEach(el => {
            const name = el.getAttribute('name');
            el.setAttribute('name', name.replace(/\d+/, itemIndex));
            if (el.tagName === 'INPUT') el.value = 1;
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
        });
        refreshServingOptions(row);
        container.appendChild(row);
        itemIndex++;
    });

    document.getElementById('items-container')?.addEventListener('change', function (e) {
        if (e.target.matches('select[name*="[menu_item_id]"]')) {
            refreshServingOptions(e.target.closest('.item-row'));
        }
    });

    document.getElementById('items-container')?.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-item')) {
            const rows = document.querySelectorAll('#items-container .item-row');
            if (rows.length > 1) {
                e.target.closest('.item-row').remove();
            }
        }
    });

    document.querySelectorAll('#items-container .item-row').forEach(refreshServingOptions);
    </script>
    @endpush
@endcan
@endsection
