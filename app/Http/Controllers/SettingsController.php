<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dark_mode' => ['sometimes', 'boolean'],
        ]);
        $request->user()->update([
            'dark_mode' => (bool) ($data['dark_mode'] ?? false),
        ]);

        return back();
    }
}
