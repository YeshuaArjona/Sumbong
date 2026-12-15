<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        // ---- Filters from the URL (all optional, all combine) ----
        $term = $request->string('q')->trim()->toString();

        $status = $request->string('status')->toString();
        $status = in_array($status, [User::STATUS_ACTIVE, User::STATUS_SUSPENDED], true) ? $status : null;

        $sort      = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';

        // ---- Summary card: all registered residents, whatever the filters are ----
        $totalUsers = User::residents()->count();

        // ---- Table ----
        $users = User::residents()
            // Only what the list needs. Password, birthdate and address are not loaded here.
            ->select(['userID', 'name', 'email', 'contactNo', 'account_status', 'date_registered'])
            ->when($status, fn ($q) => $q->where('account_status', $status))
            ->when($term !== '', function ($q) use ($term) {
                // Escape % and _ so they are searched literally.
                $like = '%' . addcslashes($term, '\\%_') . '%';

                $q->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                      ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('date_registered', $direction)
            ->orderBy('userID', $direction)   // tie-breaker: keeps the pages stable
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', compact('totalUsers', 'users', 'term', 'status', 'sort'));
    }
}