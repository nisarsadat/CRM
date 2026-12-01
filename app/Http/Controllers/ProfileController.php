<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit()
    {
        return Inertia::render('Profile/Edit');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'locale' => ['required', 'in:en,fa,ps'],
            'theme' => ['required', 'in:light,dark,system'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'locale' => $data['locale'],
            'theme' => $data['theme'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();
        $request->session()->put('locale', $data['locale']);

        return back()->with('success', __('profile.saved'));
    }

    public function theme(Request $request)
    {
        $theme = $request->validate([
            'theme' => ['required', 'in:light,dark,system'],
        ])['theme'];

        $request->user()->forceFill(['theme' => $theme])->save();

        return back();
    }
}
