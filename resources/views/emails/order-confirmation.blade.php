<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Confirmation</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f4f3f1; margin: 0; padding: 24px; color: #111318; }
        .wrap { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; }
        .head { background: #111318; color: #fff; padding: 24px; }
        .head h1 { margin: 0; font-size: 20px; }
        .body { padding: 24px; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items td, table.items th { padding: 8px; border-bottom: 1px solid #eee; font-size: 13px; }
        table.items th { text-align: left; color: #888; font-size: 11px; text-transform: uppercase; }
        .tot { margin-top: 16px; font-size: 14px; }
        .tot b { float: right; }
        .tot .grand { font-size: 16px; font-weight: bold; border-top: 1px solid #eee; padding-top: 8px; }
        .btn { display: inline-block; margin-top: 20px; background: #111318; color: #fff; text-decoration: none; padding: 12px 22px; border-radius: 10px; font-size: 14px; }
        .muted { color: #888; font-size: 12px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="head">
            <h1>Rilito — Order Confirmation</h1>
            <p style="margin:6px 0 0;font-size:13px;color:#c8c3bd;">Thanks for shopping with us, {{ $order->name }}!</p>
        </div>
        <div class="body">
            <p>Your order <b>{{ $order->oid }}</b> has been placed successfully.</p>
            <p class="muted">Placed {{ \Carbon\Carbon::parse($order->date)->format('d M Y, h:i A') }} · {{ $order->payment === 'cod' ? 'Cash on Delivery' : 'bKash / QR' }}</p>

            <table class="items">
                <thead><tr><th>Item</th><th>Size</th><th>Qty</th><th>Price</th></tr></thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td>{{ $item['size'] ?? 'One Size' }}</td>
                        <td>{{ $item['qty'] }}</td>
                        <td>৳{{ number_format((float) $item['price'] * (int) $item['qty']) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="tot">
                <div>Subtotal <b>৳{{ number_format($order->subtotal) }}</b></div>
                @if($order->discount)
                <div>Discount <b style="color:#0a7d47;">−৳{{ number_format($order->discount) }}</b></div>
                @endif
                <div>Shipping <b>{{ $order->shipping ? '৳' . number_format($order->shipping) : 'Free' }}</b></div>
                <div class="grand">Total <b>৳{{ number_format($order->total) }}</b></div>
            </div>

            <p>
                <a class="btn" href="{{ url('/track-order') }}?id={{ $order->oid }}">Track your order</a>
            </p>

            <p class="muted" style="margin-top:24px;">
                Delivery to: {{ $order->address }}, {{ $order->area ? $order->area . ', ' : '' }}{{ $order->city }}<br>
                Contact: {{ $order->phone }}
            </p>
        </div>
    </div>
</body>
</html>
