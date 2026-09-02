<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            $customer = Auth::guard('customer')->user();
            session()->put('customer_profile', $customer->publicUser());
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
            $customer = Auth::guard('customer')->user();
            session()->put('customer_profile', $customer->publicUser());
            return response()->json(['user' => $customer->publicUser()]);
        }

        return response()->json(['error' => 'Invalid credentials.'], 401);
    }

    public function apiCustomerRegister(Request $request)
    {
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
        session()->put('customer_profile', $customer->publicUser());

        return response()->json(['user' => $customer->publicUser()]);
    }

    public function apiMe(Request $request)
    {
        $user = Auth::guard('customer')->user();
        return response()->json(['user' => $user ? $user->publicUser() : null]);
    }

    public function apiAdminMe(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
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
}