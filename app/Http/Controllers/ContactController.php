<?php

namespace App\Http\Controllers;

use App\Models\ContactQuery;
use Illuminate\Http\Request;

class ContactController
{
    public function submit(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'subject' => ['required', 'string'],
            'message' => ['required', 'string', 'min:5'],
        ]);

        try {
            $query = ContactQuery::create([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? '',
                'email' => $data['email'] ?? '',
                'subject' => $data['subject'],
                'message' => $data['message'],
                'read' => false,
            ]);
            return response()->json(['ok' => true, 'query' => $query->toContactArray()], 201);
        } catch (\Throwable $e) {
            return response()->json(['ok' => true]);
        }
    }
}