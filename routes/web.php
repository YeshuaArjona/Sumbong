<?php
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ComplaintResponderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Department;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Models\ComplaintResponderController as ModelsComplaintResponderController;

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
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
});

// ---- Admin side: logged in AND role = admin ----
Route::middleware(['auth', EnsureUserIsAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/complaints', [ModelsComplaintResponderController::class, 'adComplaint'])->name('complaints.index');
        //Route::get('/responders', [DepartmentController::class, 'adCpres'])->name('responders.index');
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::put('/assignments/{complaintID}/{responderID}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::get('/departments', [AdminDepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [AdminDepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{code}', [AdminDepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{code}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
});
        // Later phases add complaints, responders, users, reports, etc. here.

// ---- Admin side: logged in AND role = admin ----
Route::middleware(['auth', EnsureUserIsAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/complaints', [ModelsComplaintResponderController::class, 'adComplaint'])->name('complaints.index');
        //Route::get('/responders', [DepartmentController::class, 'adCpres'])->name('responders.index');
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::put('/assignments/{complaintID}/{responderID}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::get('/departments', [AdminDepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [AdminDepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{code}', [AdminDepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{code}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');
});
        // Later phases add complaints, responders, users, reports, etc. here.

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