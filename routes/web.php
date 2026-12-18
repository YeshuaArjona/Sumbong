<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\ResponderController as AdminResponderController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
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
    Route::delete('/complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');

    // edit complaint
    Route::get('/complaints/{complaint}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
    Route::put('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');

    // 3. File a Complaint
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');

    // 4. Complaint Details (no ID = the latest complaint)
    Route::get('/complaints/details/{id?}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{id}/rating', [ComplaintController::class, 'rate'])->name('complaints.rate');

    // 5. My Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
});

// ---- Admin side: logged in AND role = admin (ONE group; the old file had three copies) ----
Route::middleware(['auth', EnsureUserIsAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // /admin  ->  /admin/dashboard
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Complaints
        Route::get('/complaints', [AdminComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/{id}', [AdminComplaintController::class, 'show'])->name('complaints.show');
        Route::patch('/complaints/{id}/status', [AdminComplaintController::class, 'updateStatus'])->name('complaints.status');
        // Lights up the "Assign Responder" links on the dashboard and complaint pages.
        Route::get('/complaints/{id}/assign', fn (string $id) => redirect()->route('admin.assignments.index', ['complaintID' => $id]))
            ->name('complaints.assign');

        // Responders (online / offline)
        Route::get('/responders', [AdminResponderController::class, 'index'])->name('responders.index');
        Route::post('/responders', [AdminResponderController::class, 'store'])->name('responders.store');
        Route::patch('/responders/{id}/availability', [AdminResponderController::class, 'toggle'])->name('responders.availability');

        // Assignments (already built)
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::put('/assignments/{complaintID}/{responderID}', [AssignmentController::class, 'update'])->name('assignments.update');

        // Departments
        Route::get('/departments', [AdminDepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [AdminDepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{code}', [AdminDepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{code}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');

        // Categories
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{code}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{code}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // Users
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    });
