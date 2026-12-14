<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class LoginController extends Controller
{
    /** Batas salah password per email + alamat IP dalam 1 menit. */
    private const MAX_ATTEMPTS = 5;

    public function index()
    {
        return view('pages.auth.login');
    }

    public function post(LoginRequest $request)
    {
        // Dibatasi per email + IP (bukan per IP saja), karena satu sekolah biasanya memakai satu IP wifi yang sama
        $throttleKey = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            toastr()->error("Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");

            return back()->onlyInput('email');
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            toastr()->error('Email atau password salah.');

            return back()->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        if (! $this->isActive(Auth::user())) {
            $this->logoutInactive($request);

            return back()->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }

    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            toastr()->error('Gagal login dengan Google!');

            return redirect()->route('login');
        }

        $user = User::where('email', $googleUser->getEmail())->first();

        if (! $user) {
            toastr()->error('Email tidak terdaftar!');

            return redirect()->route('login');
        }

        if (! $this->isActive($user)) {
            toastr()->error('Akun tidak aktif. Hubungi admin sekolah.');

            return redirect()->route('login');
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('dashboard.index');
    }

    /** Siswa/guru berstatus tidak aktif atau lulus tidak boleh masuk. Admin/staff (tanpa profil) selalu boleh. */
    private function isActive(User $user): bool
    {
        $status = $user->student?->status ?? $user->teacher?->status;

        return $status === null || $status === 'aktif';
    }

    private function logoutInactive($request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        toastr()->error('Akun tidak aktif. Hubungi admin sekolah.');
    }
}
