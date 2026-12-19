<?php

namespace App\Http\Controllers;

use App\Models\Portal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($cred, $request->boolean('remember'))) {
            if (Auth::user()->active === false) {
                Auth::logout();

                return back()->withErrors(['email' => 'Your account has been deactivated.'])->onlyInput('email');
            }
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $d = $request->validate([
            'portal' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $portal = Portal::create(['name' => $d['portal']]);
        $user = User::create([
            'portal_id' => $portal->id, 'name' => $d['name'], 'email' => $d['email'],
            'password' => $d['password'], 'role' => 'admin', 'active' => true,
            'color' => collect(['#4f7cff', '#7c5cff', '#16a34a', '#f59e0b', '#ef4444', '#0ea5e9'])->random(),
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
