<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — Rilito</title>
    <link rel="icon" type="image/png" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='50' fill='%23e11d2e'/%3E%3Ctext x='50' y='68' font-size='52' font-family='Arial' font-weight='900' text-anchor='middle' fill='white'%3ER%3C/text%3E%3C/svg%3E">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink-950 antialiased">
    <div class="min-h-screen flex items-center justify-center px-5 py-12">
        <div class="w-full max-w-sm">
            <a href="/" class="flex items-center justify-center gap-2 mb-8">
                <span class="w-11 h-11 rounded-xl bg-brand-600 text-white font-display font-black text-xl flex items-center justify-center">R</span>
                <div>
                    <p class="font-display font-black tracking-tight text-lg leading-none">RILITO</p>
                    <p class="text-[11px] text-ink-400 mt-0.5">Admin Console</p>
                </div>
            </a>
            <form method="POST" action="{{ route('admin.login') }}" class="rounded-3xl bg-white shadow-sm ring-1 ring-ink-200/60 p-7">
                @csrf
                <h1 class="font-display text-xl font-bold tracking-tight">Welcome back</h1>
                <p class="text-sm text-ink-400 mt-1 mb-6">Sign in to manage your store.</p>
                @error('email')
                    <p class="mb-4 rounded-xl bg-brand-50 text-brand-700 text-xs font-semibold px-4 py-3">{{ $message }}</p>
                @enderror
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="email">Email</label>
                <input id="email" name="email" type="email" required value="{{ old('email') }}" class="w-full mb-4 rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500" placeholder="admin@rilito.com">
                <label class="block text-xs font-bold text-ink-600 mb-1.5" for="password">Password</label>
                <input id="password" name="password" type="password" required class="w-full mb-6 rounded-xl bg-ink-50 ring-1 ring-ink-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-brand-500" placeholder="••••••••">
                <button type="submit" class="w-full rounded-xl bg-ink-950 text-white text-sm font-bold py-3.5 hover:bg-ink-800 transition-colors">Sign In</button>
                <a href="/" class="block text-center text-xs text-ink-400 font-semibold mt-5 hover:text-brand-600">← Back to storefront</a>
            </form>
        </div>
    </div>
</body>
</html>