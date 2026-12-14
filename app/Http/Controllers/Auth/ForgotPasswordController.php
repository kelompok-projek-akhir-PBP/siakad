<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function index()
    {
        return view('pages.auth.forgot-password');
    }

    public function post(ForgotPasswordRequest $request)
    {
        Password::sendResetLink($request->only('email'));

        // Pesan selalu sama, apa pun hasilnya, supaya email yang terdaftar tidak bisa ditebak orang luar
        toastr()->success('Jika email terdaftar, tautan untuk membuat password baru sudah dikirim.');

        return redirect()->route('login');
    }
}
