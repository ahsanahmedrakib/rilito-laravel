<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Update</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f4f3f1; margin: 0; padding: 24px; color: #111318; }
        .wrap { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; }
        .head { background: #111318; color: #fff; padding: 24px; }
        .head h1 { margin: 0; font-size: 20px; }
        .body { padding: 24px; }
        .status { display: inline-block; margin: 8px 0; background: #f3ede4; color: #8a5a00; font-weight: bold; border-radius: 999px; padding: 6px 14px; font-size: 13px; }
        .track { margin-top: 8px; padding: 12px; background: #faf9f7; border-radius: 10px; font-size: 13px; }
        .btn { display: inline-block; margin-top: 20px; background: #111318; color: #fff; text-decoration: none; padding: 12px 22px; border-radius: 10px; font-size: 14px; }
        .muted { color: #888; font-size: 12px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="head">
            <h1>Rilito — Order Update</h1>
            <p style="margin:6px 0 0;font-size:13px;color:#c8c3bd;">Hi {{ $order->name }}, your order status has changed.</p>
        </div>
        <div class="body">
            <p>Order <b>{{ $order->oid }}</b> is now:</p>
            <span class="status">{{ $order->status }}</span>

            @if(!empty($order->tracking))
            <div class="track">
                @if(!empty($order->tracking['courier']))<p>Courier: <b>{{ $order->tracking['courier'] }}</b></p>@endif
                @if(!empty($order->tracking['trackingId']))<p>Tracking ID: <b>{{ $order->tracking['trackingId'] }}</b></p>@endif
                @if(!empty($order->tracking['note']))<p>{{ $order->tracking['note'] }}</p>@endif
            </div>
            @endif

            <p><a class="btn" href="{{ url('/track-order') }}?id={{ $order->oid }}">Track your order</a></p>

            <p class="muted" style="margin-top:24px;">
                Total: <b>৳{{ number_format($order->total) }}</b> · Payment: {{ $order->payment === 'cod' ? 'Cash on Delivery' : 'bKash / QR' }}
            </p>
        </div>
    </div>
</body>
</html>
