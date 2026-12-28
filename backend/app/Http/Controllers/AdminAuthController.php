<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
class AdminAuthController {
    public function show() { return view('admin.login'); }
    public function login(Request $request) {
        $credentials = $request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:1024']);
        $key = 'tco-login:'.hash('sha256', Str::lower($credentials['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email'=>'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.'])->onlyInput('email');
        }
        if (!Auth::attempt($credentials + ['role'=>['super_admin','admin']])) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email'=>'Email atau password tidak sesuai.'])->onlyInput('email');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }
    public function logout(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
