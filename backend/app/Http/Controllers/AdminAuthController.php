<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AdminAuthController {
    public function show() { return view('admin.login'); }
    public function login(Request $request) {
        $credentials = $request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:1024']);
        if (!Auth::attempt($credentials + ['role'=>['super_admin','admin']])) {
            return back()->withErrors(['email'=>'Email atau password tidak sesuai.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }
    public function logout(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
