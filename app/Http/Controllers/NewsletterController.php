<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower($data['email']);
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($subscriber->exists && $subscriber->active) {
            return response()->json(['ok' => true, 'message' => 'You are already subscribed.']);
        }

        $subscriber->fill([
            'name' => $data['name'] ?? $subscriber->name,
            'active' => true,
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
        ])->save();

        return response()->json(['ok' => true, 'message' => 'Subscribed successfully.'], 201);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        NewsletterSubscriber::where('email', strtolower($data['email']))->update([
            'active' => false,
            'unsubscribed_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }
}
