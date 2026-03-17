<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bill {{ $bill->bill_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        table, th, td { border: 1px solid #000; }
        th, td { padding: 4px; text-align: left; }
    </style>
</head>
<body>
    <h2>Bill #{{ $bill->bill_number }}</h2>
    <p><strong>Date:</strong> {{ $bill->created_at->format('Y-m-d H:i') }}</p>
    <table>
        <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
        <tbody>
        @foreach($bill->order->orderItems as $it)
            <tr>
                <td>{{ $it->menuItem->name ?? 'Deleted' }}</td>
                <td>{{ $it->quantity }}</td>
                <td>{{ number_format($it->price_snapshot,2) }}</td>
                <td>{{ number_format($it->total,2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p><strong>Subtotal:</strong> ₹{{ number_format($bill->subtotal,2) }}</p>
    <p><strong>Tax:</strong> ₹{{ number_format($bill->tax,2) }}</p>
    <p><strong>Discount:</strong> ₹{{ number_format($bill->discount,2) }}</p>
    <h3>Total ₹{{ number_format($bill->total,2) }}</h3>
</body>
</html>
