<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Rilito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

class AuthController
{
    public function adminLoginForm()
    {
        return view('admin.auth.login');
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('admin')->attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended('/admin');
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ])->onlyInput('email');
    }

    public function adminLogout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    public function loginForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect('/account');
        }

        return view('auth.login');
    }

    public function customerLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('customer')->attempt($credentials)) {
            $request->session()->regenerate();
            /** @var Customer $customer */
            $customer = Auth::guard('customer')->user();
            session()->put('customer_profile', $this->customerProfile($customer));

            return redirect('/account');
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ])->onlyInput('email');
    }

    public function registerForm()
    {
        if (Auth::guard('customer')->check()) {
            return redirect('/account');
        }

        return view('auth.register');
    }

    public function customerRegister(Request $request)
    {
        $this->normalizeContactInput($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password_hash' => Customer::hashPassword($data['password']),
            'address' => '',
            'city' => '',
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect('/account')->with('success', 'Account created successfully.');
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function customerForgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::broker('customers')->sendResetLink([
            'email' => strtolower($request->input('email')),
        ]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function resetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function customerResetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker('customers')->reset($data, function (Customer $customer, string $password) {
            $customer->forceFill(['password_hash' => Customer::hashPassword($password)])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('success', 'Your password has been reset. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function apiForgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $status = Password::broker('customers')->sendResetLink([
            'email' => strtolower($data['email']),
        ]);

        return response()->json(
            ['ok' => $status === Password::RESET_LINK_SENT, 'message' => __($status)],
            $status === Password::RESET_LINK_SENT ? 200 : 422
        );
    }

    public function apiResetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker('customers')->reset($data, function (Customer $customer, string $password) {
            $customer->forceFill(['password_hash' => Customer::hashPassword($password)])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['ok' => true]);
        }

        return response()->json(['error' => __($status)], 422);
    }

    public function apiAdminLogin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('admin')->attempt($data)) {
            $admin = Auth::guard('admin')->user();

            return response()->json([
                'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role],
            ]);
        }

        return response()->json(['error' => 'Invalid credentials.'], 401);
    }

    public function apiCustomerLogin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('customer')->attempt($data)) {
            /** @var Customer $customer */
            $customer = Auth::guard('customer')->user();
            $profile = $this->customerProfile($customer);
            session()->put('customer_profile', $profile);

            return response()->json(['user' => $profile]);
        }

        return response()->json(['error' => 'Invalid credentials.'], 401);
    }

    public function apiCustomerRegister(Request $request)
    {
        $this->normalizeContactInput($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $customer = Customer::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password_hash' => Customer::hashPassword($data['password']),
            'address' => '',
            'city' => '',
        ]);

        Auth::guard('customer')->login($customer);
        $profile = $this->customerProfile($customer);
        session()->put('customer_profile', $profile);

        return response()->json(['user' => $profile]);
    }

    public function apiMe(Request $request)
    {
        /** @var Customer|null $user */
        $user = Auth::guard('customer')->user();

        return response()->json(['user' => $user ? $this->customerProfile($user) : null]);
    }

    public function apiAdminMe(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return response()->json([
            'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role],
        ]);
    }

    public function apiLogout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function apiAdminLogout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function apiRefresh(Request $request)
    {
        return response()->json(['ok' => true]);
    }

    private function normalizeContactInput(Request $request): void
    {
        $request->merge([
            'phone' => Rilito::normalizePhone($request->input('phone')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);
    }

    private function customerProfile(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'city' => $customer->city,
        ];
    }
}
