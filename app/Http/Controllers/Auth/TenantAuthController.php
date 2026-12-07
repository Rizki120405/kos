<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\TurnstileRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class TenantAuthController extends Controller
{
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return Auth::user()->isTenant()
                ? redirect()->route('tenant.dashboard')
                : redirect()->route('admin.dashboard');
        }

        return view('auth.tenant-register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telp' => ['required', 'string', 'max:25', 'regex:/^[0-9+\s()-]{8,25}$/'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
            'telp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan tanda +, spasi, atau tanda kurung.',
        ]);

        if (config('services.turnstile.enabled', true)) {
            $tokenRequirement = TurnstileRule::isConfigured() ? 'required' : 'nullable';
            $request->validate([
                'cf-turnstile-response' => [$tokenRequirement, 'string', new TurnstileRule],
            ], [
                'cf-turnstile-response.required' => 'Verifikasi keamanan bot wajib diselesaikan sebelum mendaftar.',
            ]);
        }

        $tenant = User::create([
            'name' => $validated['name'],
            'telp' => $validated['telp'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'admin',
            'is_tenant' => true,
        ]);

        Auth::login($tenant);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('tenant.dashboard')->with('success', 'Akun berhasil dibuat. Silakan pilih kamar yang ingin dipesan.');
    }

}
