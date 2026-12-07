<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('web')->check()) {
            return redirect()->route('chat.index');
        }

        return view('customer.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::guard('admin')->attempt($credentials, $remember)) {
            Auth::guard('web')->logout();
            $request->session()->forget('url.intended');
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat datang kembali, ' . Auth::guard('admin')->user()->name . '!');
        }

        if (Auth::guard('web')->attempt($credentials, $remember)) {
            Auth::guard('admin')->logout();
            $request->session()->regenerate();

            return redirect()->to($this->customerRedirectUrl($request))
                ->with('success', 'Selamat datang kembali di BLOOMÉ!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok dengan akun terdaftar.',
        ])->onlyInput('email');
    }

    public function showRegisterForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('web')->check()) {
            return redirect()->route('chat.index');
        }

        return view('customer.auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'password' => $validated['password'],
        ]);

        Auth::guard('admin')->logout();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->to($this->customerRedirectUrl($request))
            ->with('success', 'Akun berhasil dibuat. Selamat datang di BLOOMÉ!');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('info', 'Anda telah keluar dari akun pelanggan.');
    }

    private function customerRedirectUrl(Request $request): string
    {
        $intended = $request->session()->pull('url.intended');
        if (!is_string($intended) || trim($intended) === '') {
            return route('chat.index');
        }

        $parsed = parse_url($intended);
        $path = is_array($parsed) ? ($parsed['path'] ?? null) : null;
        if (
            !is_string($path)
            || !str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '\\')
            || $path === '/admin'
            || str_starts_with($path, '/admin/')
            || (isset($parsed['host']) && !hash_equals(strtolower($request->getHost()), strtolower($parsed['host'])))
            || (isset($parsed['port']) && $parsed['port'] !== $request->getPort())
            || (isset($parsed['scheme']) && !in_array($parsed['scheme'], ['http', 'https'], true))
        ) {
            return route('chat.index');
        }

        return $path . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
    }
}
