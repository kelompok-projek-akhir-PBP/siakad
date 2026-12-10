<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class LoginController extends Controller
{
    public function index()
    {
        return view('pages.auth.login');
    }

    public function post(LoginRequest $request)
    {
        $request->validated();

        if (! Auth::attempt($request->only(['email', 'password']), isset($request->remember))) {
            toastr()->error('Email atau password salah!');

            return back();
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

        Auth::login($user);

        return redirect()->route('dashboard.index');
    }
}
