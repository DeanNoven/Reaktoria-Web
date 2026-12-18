<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('reactoria_admin_authenticated') === true) {
            return redirect()->route('admin.dashboard');
        }

        return view('pages.admin.login');
    }

    public function unlock(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'access_code' => ['required', 'string', 'min:4', 'max:64'],
        ]);

        $settings = AppSetting::current();

        if (! $settings->verifyAdminCode($validated['access_code'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Kode akses tidak sesuai.',
                ], 422);
            }

            return back()->withErrors([
                'access_code' => 'Kode akses tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('reactoria_admin_authenticated', true);

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => route('admin.dashboard'),
            ]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('reactoria_admin_authenticated');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
