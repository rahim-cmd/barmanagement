@extends('layouts.admin')

@section('title', 'New Order')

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

<div class="card mb-3">
    <div class="card-header">Add Table</div>
    <div class="card-body">
        <div id="table-form-response" class="mb-2"></div>
        <form method="POST" action="{{ route('tables.store') }}" class="row g-2" id="add-table-form">
            @csrf
            <div class="col-md-2">
                <input type="text" name="table_number" class="form-control" placeholder="Table no. (e.g. T1)" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="capacity" class="form-control" min="1" max="20" value="2" required>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="available">Available</option>
                    <option value="reserved">Reserved</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="location_description" class="form-control" placeholder="Location (optional)">
            </div>
            <div class="col-md-3">
                <input type="text" name="notes" class="form-control" placeholder="Notes (optional)">
            </div>
            <div class="col-md-12">
                <button type="submit" class="btn btn-outline-primary btn-sm" id="add-table-submit">Add Table</button>
                <small class="text-muted ms-2">New table is added instantly and auto-selected below.</small>
            </div>
        </form>
    </div>
</div>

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
const tableForm = document.getElementById('add-table-form');
const tableResponse = document.getElementById('table-form-response');
const tableSelect = document.getElementById('table_id');
const tableSubmit = document.getElementById('add-table-submit');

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

tableForm.addEventListener('submit', async function (event) {
    event.preventDefault();

    const originalLabel = tableSubmit.textContent;
    tableSubmit.disabled = true;
    tableSubmit.textContent = 'Adding...';
    tableResponse.innerHTML = '';

    try {
        const response = await fetch(tableForm.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(tableForm),
        });

        const payload = await response.json();

        if (!response.ok) {
            const messages = Object.values(payload.errors || {})
                .flat()
                .map(message => `<li>${message}</li>`)
                .join('');

            tableResponse.innerHTML = `<div class="alert alert-danger mb-0"><ul class="mb-0">${messages || '<li>Unable to add table.</li>'}</ul></div>`;
            return;
        }

        const table = payload.table;
        const label = `${table.table_number} (${table.capacity} ppl)`;
        let option = tableSelect.querySelector(`option[value="${table.id}"]`);

        if (!option) {
            option = document.createElement('option');
            option.value = table.id;
            option.textContent = label;
            tableSelect.appendChild(option);
        } else {
            option.textContent = label;
        }

        tableSelect.value = String(table.id);
        tableForm.reset();

        const capacityInput = tableForm.querySelector('input[name="capacity"]');
        if (capacityInput) {
            capacityInput.value = 2;
        }

        tableResponse.innerHTML = `<div class="alert alert-success mb-0">${payload.message || 'Table added.'}</div>`;
    } catch (error) {
        tableResponse.innerHTML = '<div class="alert alert-danger mb-0">Something went wrong while adding table.</div>';
    } finally {
        tableSubmit.disabled = false;
        tableSubmit.textContent = originalLabel;
    }
});
</script>
@endpush
@endsection
