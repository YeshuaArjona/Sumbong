<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:64'],
            'email'     => ['required', 'email', 'max:64', Rule::unique('users', 'email')->ignore($user->userID, 'userID')],
            'contactNo' => ['required', 'regex:/^(09\d{9}|\+639\d{9})$/'],
            'address'   => ['required', 'string', 'max:128'],
        ], [
            'contactNo.regex' => 'Use a valid mobile number, e.g. 09123456789 or +639123456789.',
            'email.unique'    => 'This email is already used by another account.',
        ]);

        $user->update($data);

        return back()->with('success', 'Your profile was updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Your password was changed.');
    }

        public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->isAdmin(), 403);

        $request->validateWithBag('deleteAccount', [
            'delete_password' => ['required', 'current_password'],
        ], [
            'delete_password.current_password' => 'Your password is incorrect.',
        ]);

        $ids = Complaint::where('userID', $user->userID)->pluck('complaintID');

        DB::transaction(function () use ($user, $ids) {
            DB::table('complaint_responder')->whereIn('complaintID', $ids)->delete();
            Attachment::whereIn('complaintID', $ids)->delete();
            Complaint::whereIn('complaintID', $ids)->delete();
            $user->delete();
        });

        foreach ($ids as $id) {
            Storage::disk('public')->deleteDirectory("complaints/{$id}");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Your account was deleted.');
    }
}
