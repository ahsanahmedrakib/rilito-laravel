<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>bKash Payment - Rilito</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#f4f4f4] font-sans text-gray-800 antialiased">

    <header class="bg-[#e2136e]">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <span class="text-2xl font-black italic tracking-tight text-white">bKash</span>
            <span class="text-xs font-semibold uppercase tracking-widest text-white/80">Merchant Checkout</span>
        </div>
    </header>

    <main class="mx-auto w-full max-w-[420px] px-4 py-8">
        <div class="rounded-xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.08)] sm:p-8">

            <div class="mb-6 border-b border-gray-100 pb-5 text-center">
                <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">Pay to</p>
                <p class="mt-1 text-lg font-bold text-gray-900">Rilito</p>
                <p class="mt-2 text-3xl font-black text-[#e2136e]">{{ \App\Support\Rilito::formatPrice($amount) }}</p>
            </div>

            @if($errors->any())
            <div class="mb-5 rounded-lg bg-red-50 px-4 py-3 text-xs font-semibold text-red-600 ring-1 ring-red-100">{{ $errors->first() }}</div>
            @endif

            {{-- step indicator --}}
            <div class="mb-7 flex items-center">
                @foreach(['Account', 'OTP', 'PIN'] as $i => $label)
                <div class="flex flex-1 items-center {{ $i < 2 ? 'after:mx-2 after:h-px after:flex-1 after:bg-gray-200' : '' }}">
                    <div data-step-dot="{{ $i }}" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-200 text-xs font-bold text-gray-500">{{ $i + 1 }}</div>
                    <span data-step-label="{{ $i }}" class="ml-2 text-[11px] font-bold uppercase tracking-wide text-gray-400">{{ $label }}</span>
                </div>
                @endforeach
            </div>

            <form id="bkash-pay-form" method="POST" action="{{ route('payment.bkash.test.confirm', $paymentId) }}" novalidate>
                @csrf

                {{-- step 1: account number --}}
                <section id="step-number">
                    <label for="bkash-number" class="mb-2 block text-sm font-bold text-gray-700">Enter your bKash Account Number</label>
                    <input id="bkash-number" name="number" type="tel" inputmode="numeric" maxlength="14" autocomplete="tel"
                           value="{{ old('number') }}" placeholder="e.g. 01XXXXXXXXX"
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#e2136e] focus:ring-2 focus:ring-[#e2136e]/20">
                    <p id="number-error" class="mt-1 hidden text-xs font-semibold text-red-600"></p>
                    <button type="button" id="to-otp-btn"
                            class="mt-6 w-full rounded-lg bg-[#e2136e] py-3.5 text-sm font-bold uppercase tracking-wide text-white transition-colors hover:bg-[#c0105d]">
                        Next
                    </button>
                </section>

                {{-- step 2: OTP --}}
                <section id="step-otp" class="hidden">
                    <label for="bkash-otp" class="mb-2 block text-sm font-bold text-gray-700">Enter OTP</label>
                    <p class="mb-3 text-xs text-gray-500">A 6-digit OTP was sent to <span id="masked-number" class="font-semibold text-gray-700"></span></p>

                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        <p class="font-bold">Demo SMS (test mode)</p>
                        <p class="mt-1">bKash: Your OTP for Rilito payment is <span id="demo-otp" class="font-mono text-sm font-bold">{{ $otp }}</span>. Do not share it with anyone.</p>
                    </div>

                    <input id="bkash-otp" name="otp" type="tel" inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                           value="{{ old('otp') }}" placeholder="------"
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 text-center text-lg font-bold tracking-[0.5em] outline-none focus:border-[#e2136e] focus:ring-2 focus:ring-[#e2136e]/20">
                    <p id="otp-error" class="mt-1 hidden text-xs font-semibold text-red-600"></p>
                    <div class="mt-6 flex gap-3">
                        <button type="button" id="back-to-number" class="rounded-lg border border-gray-300 px-5 py-3.5 text-sm font-bold text-gray-600">Back</button>
                        <button type="button" id="to-pin-btn"
                                class="flex-1 rounded-lg bg-[#e2136e] py-3.5 text-sm font-bold uppercase tracking-wide text-white transition-colors hover:bg-[#c0105d]">
                            Next
                        </button>
                    </div>
                </section>

                {{-- step 3: PIN --}}
                <section id="step-pin" class="hidden">
                    <label for="bkash-pin" class="mb-2 block text-sm font-bold text-gray-700">Enter your bKash PIN</label>
                    <p class="mb-3 text-xs text-gray-500">Your 5-digit PIN is required to confirm this payment.</p>
                    <input id="bkash-pin" name="pin" type="password" inputmode="numeric" maxlength="5" autocomplete="current-password"
                           placeholder="•••••"
                           class="w-full rounded-lg border border-gray-300 px-4 py-3 text-center text-lg font-bold tracking-[0.5em] outline-none focus:border-[#e2136e] focus:ring-2 focus:ring-[#e2136e]/20">
                    <p id="pin-error" class="mt-1 hidden text-xs font-semibold text-red-600"></p>
                    <div class="mt-6 flex gap-3">
                        <button type="button" id="back-to-otp" class="rounded-lg border border-gray-300 px-5 py-3.5 text-sm font-bold text-gray-600">Back</button>
                        <button type="submit" id="confirm-btn"
                                class="flex-1 rounded-lg bg-[#e2136e] py-3.5 text-sm font-bold uppercase tracking-wide text-white transition-colors hover:bg-[#c0105d]">
                            Confirm
                        </button>
                    </div>
                </section>
            </form>

            <p class="mt-6 text-center text-[11px] text-gray-400">Secured by bKash. Never share your PIN or OTP with anyone.</p>
        </div>

        <p class="mt-5 text-center text-[11px] font-bold uppercase tracking-widest text-amber-600">Test mode - no real money will be charged</p>
        <p class="mt-2 text-center text-[11px] text-gray-400">&copy; bKash Ltd. All rights reserved.</p>
    </main>

    <script>
        (function () {
            var steps = ['number', 'otp', 'pin'];
            var current = {{ $errors->has('otp') ? 1 : 0 }};
            var numberInput = document.getElementById('bkash-number');
            var otpInput = document.getElementById('bkash-otp');
            var pinInput = document.getElementById('bkash-pin');
            var form = document.getElementById('bkash-pay-form');

            function digits(el) { el.value = el.value.replace(/\D/g, ''); }

            function maskedNumber() {
                var n = numberInput.value.replace(/\D/g, '');
                return n.length === 11 ? n.slice(0, 3) + 'XXXXX' + n.slice(-3) : n;
            }

            function show(step) {
                current = step;
                steps.forEach(function (name, i) {
                    document.getElementById('step-' + name).classList.toggle('hidden', i !== step);
                    var dot = document.querySelector('[data-step-dot="' + i + '"]');
                    var label = document.querySelector('[data-step-label="' + i + '"]');
                    dot.classList.toggle('bg-[#e2136e]', i <= step);
                    dot.classList.toggle('text-white', i <= step);
                    dot.classList.toggle('bg-gray-200', i > step);
                    dot.classList.toggle('text-gray-500', i > step);
                    label.classList.toggle('text-[#e2136e]', i === step);
                    label.classList.toggle('text-gray-400', i !== step);
                });
                document.getElementById('masked-number').textContent = maskedNumber();
                var focus = step === 1 ? otpInput : step === 2 ? pinInput : numberInput;
                focus.focus();
            }

            function setError(id, message) {
                var el = document.getElementById(id);
                el.textContent = message || '';
                el.classList.toggle('hidden', !message);
            }

            numberInput.addEventListener('input', function () { digits(numberInput); setError('number-error', ''); });
            otpInput.addEventListener('input', function () { digits(otpInput); setError('otp-error', ''); });
            pinInput.addEventListener('input', function () { digits(pinInput); setError('pin-error', ''); });

            document.getElementById('to-otp-btn').addEventListener('click', function () {
                if (!/^01\d{9}$/.test(numberInput.value)) {
                    setError('number-error', 'Enter a valid 11-digit bKash account number (01XXXXXXXXX).');
                    return;
                }
                show(1);
            });

            document.getElementById('to-pin-btn').addEventListener('click', function () {
                if (!/^\d{6}$/.test(otpInput.value)) {
                    setError('otp-error', 'Enter the 6-digit OTP.');
                    return;
                }
                show(2);
            });

            document.getElementById('back-to-number').addEventListener('click', function () { show(0); });
            document.getElementById('back-to-otp').addEventListener('click', function () { show(1); });

            form.addEventListener('submit', function (e) {
                if (!/^\d{5}$/.test(pinInput.value)) {
                    e.preventDefault();
                    setError('pin-error', 'Enter your 5-digit bKash PIN.');
                    return;
                }
                var btn = document.getElementById('confirm-btn');
                btn.disabled = true;
                btn.textContent = 'Processing…';
            });

            if (current === 1) {
                document.getElementById('step-number').classList.add('hidden');
                show(1);
            }
        })();
    </script>
</body>
</html>
