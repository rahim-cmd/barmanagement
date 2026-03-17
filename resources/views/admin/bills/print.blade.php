<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Thermal Bill {{ $bill->bill_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 2mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Courier New", monospace;
            width: 76mm;
            margin: 0 auto;
            color: #000;
            font-size: 11px;
            line-height: 1.35;
        }
        .center { text-align: center; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .items-header, .item-row { display: grid; grid-template-columns: 1fr 34px 52px; column-gap: 6px; }
        .items-header { font-weight: 700; margin-bottom: 2px; }
        .qty, .amount { text-align: right; }
        .totals .row { margin: 2px 0; }
        .grand { font-weight: 700; font-size: 13px; }
        .muted { color: #000; opacity: .75; }
        .mt-4 { margin-top: 8px; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body onload="window.print()">
    <div class="center">
        <strong>{{ $bill->order->bar->name ?? config('app.name') }}</strong><br>
        <span class="muted">THERMAL RECEIPT</span>
    </div>

    <div class="line"></div>

    <div class="row"><span>Bill:</span><span class="nowrap">{{ $bill->bill_number }}</span></div>
    <div class="row"><span>Order:</span><span class="nowrap">{{ $bill->order->order_reference ?? 'N/A' }}</span></div>
    <div class="row"><span>Table:</span><span>{{ $bill->order->table->table_number ?? 'N/A' }}</span></div>
    <div class="row"><span>Date:</span><span>{{ $bill->created_at->format('d-m-Y H:i') }}</span></div>
    @if($bill->paid_at)
        <div class="row"><span>Paid At:</span><span>{{ $bill->paid_at->format('d-m-Y H:i') }}</span></div>
    @endif

    <div class="line"></div>

    <div class="items-header">
        <span>Item</span>
        <span class="qty">Qty</span>
        <span class="amount">Amt</span>
    </div>
    @foreach($bill->order->orderItems as $it)
        <div class="item-row">
            <span>{{ $it->menuItem->name ?? 'Deleted Item' }}</span>
            <span class="qty">{{ $it->quantity }}</span>
            <span class="amount">{{ number_format($it->total, 2) }}</span>
        </div>
    @endforeach

    <div class="line"></div>

    <div class="totals">
        <div class="row"><span>Subtotal</span><span>{{ number_format($bill->subtotal, 2) }}</span></div>
        <div class="row"><span>Tax</span><span>{{ number_format($bill->tax, 2) }}</span></div>
        <div class="row"><span>Discount</span><span>-{{ number_format($bill->discount, 2) }}</span></div>
        <div class="row grand"><span>Total</span><span>₹{{ number_format($bill->total, 2) }}</span></div>
    </div>

    <div class="line"></div>

    <div class="center mt-4">
        <div>Thank you for visiting</div>
        <div class="muted">Powered by {{ config('app.name') }}</div>
    </div>
</body>
</html>
