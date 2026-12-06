<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:64'],
            'birthdate' => ['required', 'date', 'before:today'],
            'email'     => ['required', 'email', 'max:64', 'unique:users,email'],
            'contactNo' => ['required', 'regex:/^(09\d{9}|\+639\d{9})$/'],
            'address'   => ['required', 'string', 'max:128'],
            'password'  => ['required', 'confirmed', Password::min(8)],
        ], [
            'contactNo.regex' => 'Use a valid mobile number, e.g. 09123456789 or +639123456789.',
            'email.unique'    => 'This email is already registered.',
        ]);

        $user = DB::transaction(function () use ($data) {
            return User::create($data + ['userID' => $this->nextUserId()]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended(route('home'));
        }

        return back()
            ->withErrors(['email' => 'The email or password is incorrect.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Builds IDs like USR0001 (7 characters, fits VARCHAR(7)). */
    private function nextUserId(): string
    {
        $last = User::lockForUpdate()->orderBy('userID', 'desc')->value('userID');
        $next = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'USR' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
