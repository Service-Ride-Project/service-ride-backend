<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #ddd; padding: 4px; text-align: left; vertical-align: top; }
        th.num, td.num { text-align: right; }
        .muted { color: #666; }
        .total td { font-weight: bold; border-top: 2px solid #111; }
    </style>
</head>
<body>
    <h1>Invoice {{ $order->number }}</h1>
    <div class="muted">Completed {{ optional($order->completed_at)->format('d M Y H:i') }}</div>

    <h2>Delivered to</h2>
    <div>{{ $order->address_snapshot['name'] ?? '' }}</div>
    <div>{{ $order->address_snapshot['full_address'] ?? '' }} {{ $order->address_snapshot['postal_code'] ?? '' }}</div>

    @foreach ($order->shops as $shop)
        <h2>{{ $shop->business_name }}</h2>
        <table>
            <thead>
                <tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($shop->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}@if ($item->variant_label) <span class="muted">({{ $item->variant_label }})</span>@endif</td>
                        <td class="num">{{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3">Shipping{{ $shop->courier_snapshot['name'] ?? '' ? ' ('.$shop->courier_snapshot['name'].')' : '' }}</td>
                    <td class="num">{{ number_format((float) $shop->shipping_cost, 2, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

    <h2>Summary</h2>
    <table>
        <tr><td>Subtotal</td><td class="num">{{ number_format((float) $order->subtotal, 2, ',', '.') }}</td></tr>
        <tr><td>Shipping</td><td class="num">{{ number_format((float) $order->shipping_total, 2, ',', '.') }}</td></tr>
        <tr><td>Discounts</td><td class="num">-{{ number_format((float) $order->discount_total, 2, ',', '.') }}</td></tr>
        <tr class="total"><td>Total paid</td><td class="num">{{ number_format((float) $order->grand_total, 2, ',', '.') }}</td></tr>
    </table>
</body>
</html>
