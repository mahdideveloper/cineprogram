<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function notifications(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account/Notifications', [
            'items' => $user->notifications()->latest()->limit(100)->get()->map(fn ($n) => ['id' => $n->id, 'read' => (bool) $n->read_at, 'created_at' => $n->created_at] + $n->data),
        ]);
    }

    public function markRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->when($request->input('id'), fn ($q, $id) => $q->whereKey($id))->update(['read_at' => now()]);

        return back();
    }

    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account/Profile', [
            'profile' => ['name' => $user->name, 'phone' => $user->phone, 'avatar_url' => $user->avatar_url, 'prefs' => array_replace(['push' => true, 'sms' => true], $user->notification_prefs ?? [])],
            'consents' => $user->consents()->latest()->get(['type', 'version', 'accepted_at', 'revoked_at']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'avatar' => ['nullable', 'image', 'max:4096'], 'prefs.push' => ['boolean'], 'prefs.sms' => ['boolean']]);
        $user = $request->user();
        $user->name = $data['name'];
        $user->notification_prefs = $data['prefs'] ?? $user->notification_prefs;
        if ($request->hasFile('avatar')) {
            $user->avatar_path = $request->file('avatar')->store('avatars', config('cineprogram.avatar_disk'));
        }
        $user->save();

        return back()->with('success', 'پروفایل ذخیره شد.');
    }
}
