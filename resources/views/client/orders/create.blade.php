@extends('layouts.client')
@section('title','Place Order')
@section('content')
<h1>Create Order</h1>
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<form method="POST" action="{{ route('orders.store') }}">
    @csrf
    <div class="mb-3">
        <label for="table_id" class="form-label">Table</label>
        <select id="table_id" name="table_id" class="form-select" required>
            <option value="">-- select --</option>
            @foreach($tables as $t)
                <option value="{{ $t->id }}">{{ $t->table_number }} ({{ $t->capacity }} ppl)</option>
            @endforeach
        </select>
        @error('table_id')<div class="text-danger">{{ $message }}</div>@enderror
    </div>

    <h4>Items</h4>
    <div id="items-container">
        <div class="item-row d-flex mb-2">
            <select name="items[0][menu_item_id]" class="form-select me-2" required>
                <option value="">Select item</option>
                @foreach($categories as $cat)
                    <optgroup label="{{ $cat->name }}">
                        @foreach($cat->menuItems as $item)
                            <option
                                value="{{ $item->id }}"
                                data-item-type="{{ $item->item_type ?? 'food' }}"
                                data-full-price="{{ $item->price }}"
                                data-half-price="{{ $item->half_price }}"
                                data-peg-price="{{ $item->peg_price }}"
                                data-bottle-price="{{ $item->bottle_price }}"
                            >
                                {{ $item->name }}
                                @if(($item->item_type ?? 'food') === 'liquor')
                                    - Peg ₹{{ number_format($item->peg_price ?? $item->price, 2) }} / Bottle ₹{{ number_format($item->bottle_price ?? 0, 2) }}
                                @else
                                    - Full ₹{{ number_format($item->price, 2) }} / Half ₹{{ number_format($item->half_price ?? 0, 2) }}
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
            <button class="btn btn-danger btn-sm remove-item">&times;</button>
        </div>
    </div>
    <button type="button" id="add-item" class="btn btn-secondary mb-3">Add Another Item</button>

    <div class="mb-3">
        <label for="special_instructions" class="form-label">Special Instructions</label>
        <textarea name="special_instructions" id="special_instructions" class="form-control"></textarea>
    </div>

    <button class="btn btn-primary">Submit order</button>
</form>

@push('scripts')
<script>
let itemIndex = 1;
const container = document.getElementById('items-container');

function refreshServingOptions(row) {
    const itemSelect = row.querySelector('select[name*="[menu_item_id]"]');
    const servingSelect = row.querySelector('.serving-select');
    const selectedOption = itemSelect?.selectedOptions?.[0];
    const itemType = selectedOption?.dataset?.itemType || 'food';

    const options = itemType === 'liquor'
        ? [
            { value: 'peg', label: 'Peg' },
            { value: 'bottle', label: 'Bottle' },
        ]
        : [
            { value: 'full', label: 'Full' },
            { value: 'half', label: 'Half' },
        ];

    servingSelect.innerHTML = options.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');
}

document.getElementById('add-item').addEventListener('click', function(){
    const row = container.querySelector('.item-row').cloneNode(true);
    row.querySelectorAll('select, input').forEach(el => {
        const name = el.getAttribute('name');
        el.setAttribute('name', name.replace(/\d+/, itemIndex));
        if(el.tagName === 'INPUT') el.value = 1;
        if(el.tagName === 'SELECT') el.selectedIndex = 0;
    });
    refreshServingOptions(row);
    container.appendChild(row);
    itemIndex++;
});

container.addEventListener('change', function (e) {
    if (e.target.matches('select[name*="[menu_item_id]"]')) {
        refreshServingOptions(e.target.closest('.item-row'));
    }
});

container.addEventListener('click', function(e){
    if(e.target.classList.contains('remove-item')){
        const rows = container.querySelectorAll('.item-row');
        if (rows.length > 1) {
            e.target.closest('.item-row').remove();
        }
    }
});

container.querySelectorAll('.item-row').forEach(refreshServingOptions);
</script>
@endpush
@endsection
