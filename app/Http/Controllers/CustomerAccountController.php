<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CustomerAccountController
{
    public function updateProfile(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $customer->update($data);

        return response()->json(['user' => $customer->fresh()->publicUser()]);
    }

    public function updatePassword(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'currentPassword' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['currentPassword'], $customer->password_hash)) {
            return response()->json(['error' => 'Current password is incorrect.'], 422);
        }

        $customer->update(['password_hash' => $customer::hashPassword($data['password'])]);

        return response()->json(['ok' => true]);
    }
}
