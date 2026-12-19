<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reset Password</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f4f3f1; margin: 0; padding: 24px; color: #111318; }
        .wrap { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; }
        .head { background: #111318; color: #fff; padding: 24px; }
        .head h1 { margin: 0; font-size: 20px; }
        .body { padding: 24px; }
        .btn { display: inline-block; margin-top: 20px; background: #111318; color: #fff; text-decoration: none; padding: 12px 22px; border-radius: 10px; font-size: 14px; }
        .muted { color: #888; font-size: 12px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="head">
            <h1>Rilito — Password Reset</h1>
        </div>
        <div class="body">
            <p>Hi {{ $customer->name }},</p>
            <p>We received a request to reset the password for your Rilito account. Click the button below to choose a new password.</p>
            <p><a class="btn" href="{{ $url }}">Reset password</a></p>
            <p class="muted">This link expires in 60 minutes. If you did not request a reset, you can safely ignore this email.</p>
        </div>
    </div>
</body>
</html>
