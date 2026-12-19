<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController
{
    public function index(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $addresses = $customer->addresses()->get()->map(fn ($a) => $a->toAddressArray())->values();

        return response()->json(['addresses' => $addresses]);
    }

    public function store(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $data = $this->validateAddress($request);

        if ($request->boolean('isDefault')) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $address = $customer->addresses()->create([
            'label' => $data['label'] ?? 'Home',
            'name' => $data['name'] ?? $customer->name,
            'phone' => $data['phone'] ?? $customer->phone,
            'address' => $data['address'],
            'city' => $data['city'],
            'area' => $data['area'] ?? '',
            'is_default' => $request->boolean('isDefault') || $customer->addresses()->count() === 0,
        ]);

        return response()->json(['address' => $address->toAddressArray()], 201);
    }

    public function update(Request $request, int $id)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $address = $customer->addresses()->where('id', $id)->first();
        if (! $address) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $data = $this->validateAddress($request, $address);

        if ($request->boolean('isDefault')) {
            $customer->addresses()->where('id', '!=', $id)->update(['is_default' => false]);
            $data['is_default'] = true;
        }

        $address->update($data);

        return response()->json(['address' => $address->fresh()->toAddressArray()]);
    }

    public function destroy(Request $request, int $id)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $address = $customer->addresses()->where('id', $id)->first();
        if (! $address) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $address->delete();

        return response()->json(['ok' => true]);
    }

    public function setDefault(Request $request, int $id)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        $address = $customer->addresses()->where('id', $id)->first();
        if (! $address) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $customer->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return response()->json(['ok' => true]);
    }

    private function validateAddress(Request $request, ?Address $existing = null): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'address' => ['required', 'string', 'min:5'],
            'city' => ['required', 'string'],
            'area' => ['nullable', 'string', 'max:100'],
            'isDefault' => ['nullable', 'boolean'],
        ]);
    }
}
