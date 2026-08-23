<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{

    public function showLogin()
    {
        return view('Login.login'); // arahkan ke view desain kamu
    }
    public function login(Request $request){
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))){
            $user = User::query()->where('username', $credentials['username'])->first();
            $plainTextMatch = $user && hash_equals((string) $user->password, (string) $credentials['password']);

            if (!$plainTextMatch) {
                return back()->withErrors(['username' => 'Username atau password salah'])->onlyInput('username');
            }

            // Backward compatibility for old plaintext passwords in database.
            $user->password = Hash::make($credentials['password']);
            $user->save();
            Auth::login($user, $request->boolean('remember'));
        }

        $request->session()->regenerate();
        return match(auth()->user()->role){
            'hrd' => redirect()->route('hrd.dashboard'),
            'karyawan', 'magang' => redirect()->route('karyawan.dashboard'),
            default => redirect('/login'),
        };
    }

     public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}