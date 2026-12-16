<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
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
            'birthdate' => ['required', 'date', 'before_or_equal:' . now()->subYears(15)->toDateString()],
            'email'     => ['required', 'email', 'max:64', 'unique:users,email'],
            'contactNo' => ['required', 'regex:/^(09\d{9}|\+639\d{9})$/'],
            'address'   => ['required', 'string', 'max:128'],
            'password'  => ['required', 'confirmed', Password::min(8)],
        ], [
            'contactNo.regex'           => 'Use a valid mobile number, e.g. 09123456789 or +639123456789.',
            'email.unique'              => 'This email is already registered.',
            'birthdate.before_or_equal' => 'Only 15 years and above can create account.',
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

    public function login(LoginRequest $request): RedirectResponse{
        $credentials = $request->only('email', 'password');

        // Wrong email or password: stop here.
        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors(['email' => 'The email or password is incorrect.'])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        // Suspended accounts are logged straight back out.
        if ($user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'This account has been suspended. Please contact the barangay.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Admins land in the admin area, residents on their own dashboard.
        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('home'));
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
