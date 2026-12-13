<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['password' => 'kata sandi']);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(self::homeFor($request->user()));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'phone.regex' => 'Nomor HP tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
        ], ['name' => 'nama', 'phone' => 'nomor HP', 'password' => 'kata sandi']);

        $user = User::create($data + ['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('shop'))->with('status', 'Akun berhasil dibuat. Selamat memesan!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public static function homeFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_OWNER => '/admin',
            User::ROLE_EMPLOYEE => '/staff',
            default => route('shop'),
        };
    }
}
