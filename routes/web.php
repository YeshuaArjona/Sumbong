<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Landing: new visitors see "Create Your Account" first.
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('register');
})->name('landing');

// Only for visitors who are NOT logged in
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Only for logged-in users
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ---- Citizen side: the 5 sidebar tabs ----
    // 1. Dashboard
    Route::get('/home', [DashboardController::class, 'index'])->name('home');

    // 2. My Complaints
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');

    // 3. File a Complaint
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');

    // 4. Complaint Details (no ID = the latest complaint)
    Route::get('/complaints/details/{id?}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{id}/rating', [ComplaintController::class, 'rate'])->name('complaints.rate');

    // 5. My Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
});

// ---- Admin side: logged in AND role = admin ----
Route::middleware(['auth', EnsureUserIsAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // /admin  ->  /admin/dashboard
        Route::get('/', fn () => redirect()->route('admin.dashboard'));

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        // Later phases add complaints, responders, users, reports, etc. here.
    });