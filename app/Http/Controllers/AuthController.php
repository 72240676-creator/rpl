<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->status_akun === 'nonaktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan.',
                ])->onlyInput('email');
            }

            if (Auth::user()->peran === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            if (Auth::user()->peran === 'operator') {
                return redirect()->route('operator.dashboard');
            }

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $phoneSpec = User::phoneValidationSpec();

        $request->merge([
            'nomor_telepon' => User::normalizePhoneNumber($request->input('nomor_telepon')),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'nomor_telepon' => $phoneSpec['rules'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $phoneSpec['messages']);

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'nomor_telepon' => $validated['nomor_telepon'],
            'password' => Hash::make($validated['password']),
            'peran' => 'pengemudi',
            'status_akun' => 'aktif',
        ]);

        Auth::login($user);

        return redirect('/dashboard');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function processForgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'nomor_telepon' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'nomor_telepon.required' => 'Nomor telepon terdaftar wajib diisi untuk verifikasi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', $validated['email'])
            ->where('nomor_telepon', $validated['nomor_telepon'])
            ->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'Kombinasi email dan nomor telepon tidak ditemukan atau tidak cocok.',
            ])->withInput($request->only('email', 'nomor_telepon'));
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }
}