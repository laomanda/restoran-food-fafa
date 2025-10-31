<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // GET /login
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect($this->homeByRole(Auth::user()->role));
        }
        return view('auth.login');
    }

    // POST /login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
        ]);
        $remember = (bool) $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $role = Auth::user()->role;
            return redirect()->intended($this->homeByRole($role));
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    // POST /logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    // mapping halaman awal per role
    private function homeByRole(string $role): string
    {
        return match ($role) {
            'administrator' => '/admin/dashboard',
            'waiter'        => '/waiter/dashboard',
            'kasir'         => '/pos/dashboard',
            'owner'         => '/owner/dashboard',
            default         => '/',
        };
    }
}
