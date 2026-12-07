<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\TurnstileRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->isTenant()
                ? redirect()->route('tenant.dashboard')
                : redirect()->route('admin.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $rules = [
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ];

        if (config('services.turnstile.enabled', true)) {
            $tokenRequirement = TurnstileRule::isConfigured() ? 'required' : 'nullable';
            $rules['cf-turnstile-response'] = [$tokenRequirement, 'string', new TurnstileRule];
        }

        $validated = $request->validate($rules, [
            'cf-turnstile-response.required' => 'Verifikasi keamanan bot wajib diselesaikan sebelum masuk.',
        ]);

        if (Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            if ($user->isSuperAdmin() && $user->is_tenant) {
                $user->forceFill(['is_tenant' => false])->save();
            }

            $destination = $user->isTenant() ? route('tenant.dashboard') : route('admin.dashboard');
            $intended = $request->session()->pull('url.intended');

            if (!is_string($intended) || $intended === '') {
                return redirect()->to($destination);
            }

            $parts = parse_url($intended);
            if ($parts === false) {
                return redirect()->to($destination);
            }

            if (isset($parts['user']) || isset($parts['pass'])) {
                return redirect()->to($destination);
            }

            if (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0) {
                return redirect()->to($destination);
            }

            if (isset($parts['scheme']) && strcasecmp($parts['scheme'], $request->getScheme()) !== 0) {
                return redirect()->to($destination);
            }

            if (isset($parts['port']) && (int) $parts['port'] !== $request->getPort()) {
                return redirect()->to($destination);
            }

            $intendedPath = $parts['path'] ?? '';
            $isAdminPath = preg_match('#(?:^|/)admin(?:/|$)#', $intendedPath) === 1;
            if ($isAdminPath !== !$user->isTenant()) {
                return redirect()->to($destination);
            }

            return redirect()->to($intended);
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
