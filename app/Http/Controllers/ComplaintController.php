<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComplaintRequest;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Complaint;
use App\Support\Ids;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    public const STATUSES = ['Submitted', 'Under Review', 'Approved', 'Action in Progress', 'Resolved'];

    /** My Complaints: list with search and status filter. */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $term   = trim((string) $request->query('q', ''));

        $complaints = Complaint::with('category')
            ->where('userID', $request->user()->userID)
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('complaintID', 'like', "%{$term}%")
                      ->orWhere('description', 'like', "%{$term}%")
                      ->orWhere('location', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('date_submit')
            ->paginate(8)
            ->withQueryString();

        return view('complaints.index', [
            'complaints' => $complaints,
            'statuses'   => self::STATUSES,
            'status'     => $status,
            'term'       => $term,
        ]);
    }

    /** File a Complaint: the form. */
    public function create(): View
    {
        return view('complaints.create', [
            'categories' => Category::orderBy('category_Name')->get(),
        ]);
    }

    /** File a Complaint: save it with its attachments. */
    public function store(ComplaintRequest $request): RedirectResponse
{
    try {
        $complaint = DB::transaction(function () use ($request) {
            $id = Ids::next('complaint', 'complaintID', 'CMP');

            $complaint = Complaint::create([
                'complaintID'   => $id,
                'userID'        => $request->user()->userID,
                'category_Code' => $request['category_Code'],
                'description'   => $request['description'],
                'location'      => $request['location'],
                'landmark'      => $request['landmark'] ?? null,
                'status'        => 'Submitted',
                'date_submit'   => now(),
            ]);

            foreach ($request->file('attachments', []) as $file) {
                Attachment::create([
                    'attachment_Code' => Ids::next('attachment', 'attachment_Code', 'ATT'),
                    'complaintID'     => $id,
                    'attachment_Name' => Str::limit($file->getClientOriginalName(), 64, ''),
                    'attachment_Path' => $file->store("complaints/{$id}", 'public'),
                    'uploaded_at'     => now(),
                ]);
            }

            return $complaint;
        });

        Log::info('Complaint created', [
            'complaintID' => $complaint->complaintID,
        ]);

        return redirect()
            ->route('complaints.show', $complaint->complaintID)
            ->with('success', "Complaint {$complaint->complaintID} was submitted. We will review it shortly.");

    } catch (\Throwable $e) {
        Log::error('Failed to save complaint', [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
        ]);

        return back()
            ->withInput()
            ->withErrors(['error' => 'Something went wrong. Please try again.']);
    }
}

    /** Complaint Details: one complaint (the latest when no ID is given). */
    public function show(Request $request, ?string $id = null): View
    {
        $mine = Complaint::with('category')
            ->where('userID', $request->user()->userID)
            ->orderByDesc('date_submit')
            ->get();

        $complaint = $id ? $mine->firstWhere('complaintID', $id) : $mine->first();

        // A complaint that is not yours (or does not exist) is a 404.
        abort_if($id && ! $complaint, 404);

        $complaint?->load(['attachments', 'responders.department']);

        return view('complaints.show', [
            'mine'      => $mine,
            'complaint' => $complaint,
            'statuses'  => self::STATUSES,
        ]);
    }

    /** Edit a Complaint: shows edit page */
    public function edit(Complaint $complaint)
    {
        abort_if($complaint->userID !== Auth::user()->userID, 403);

        if ($complaint->status !== 'Submitted') {
            return redirect()
                ->route('complaints.show', $complaint->complaintID)
                ->withErrors(['error' => 'Only complaints with Submitted status can be edited.']);
        }

        $complaint->load('attachments');
        $categories = Category::orderBy('category_Name')->get();

        return view('complaints.create', compact('complaint', 'categories'));
    }

    /** Update a Complaint: accepts changes in edit then overwrites the record */
    public function update(ComplaintRequest $request, Complaint $complaint)
    {
        abort_if($complaint->userID !== $request->user()->userID, 403);

        if ($complaint->status !== 'Submitted') {
            return redirect()
                ->route('complaints.show', $complaint->complaintID)
                ->withErrors(['error' => 'This complaint can no longer be edited.']);
        }

        // Check total attachments after removals + new uploads
        $removeIds = $request->input('remove_attachments', []);
        $newFiles  = $request->file('attachments', []);

        $remainingExisting = $complaint->attachments()
            ->whereNotIn('attachment_Code', $removeIds)
            ->count();

        if (($remainingExisting + count($newFiles)) > 5) {
            return back()
                ->withInput()
                ->withErrors([
                    'attachments' => 'A complaint can have at most 5 attachments in total. Remove some existing files first.',
                ]);
        }

        try {
            DB::transaction(function () use ($request, $complaint, $removeIds, $newFiles) {
                $complaint->update([
                    'category_Code' => $request['category_Code'],
                    'description'   => $request['description'],
                    'location'      => $request['location'],
                    'landmark'      => $request['landmark'] ?? null,
                ]);

                if (! empty($removeIds)) {
                    $toDelete = Attachment::where('complaintID', $complaint->complaintID)
                        ->whereIn('attachment_Code', $removeIds)
                        ->get();

                    foreach ($toDelete as $attachment) {
                        Storage::disk('public')->delete($attachment->attachment_Path);
                        $attachment->delete();
                    }
                }

                foreach ($newFiles as $file) {
                    Attachment::create([
                        'attachment_Code' => Ids::next('attachment', 'attachment_Code', 'ATT'),
                        'complaintID'     => $complaint->complaintID,
                        'attachment_Name' => Str::limit($file->getClientOriginalName(), 64, ''),
                        'attachment_Path' => $file->store("complaints/{$complaint->complaintID}", 'public'),
                        'uploaded_at'     => now(),
                    ]);
                }
            });

            Log::info('Complaint updated', ['complaintID' => $complaint->complaintID]);

            return redirect()
                ->route('complaints.show', $complaint->complaintID)
                ->with('success', "Complaint {$complaint->complaintID} was updated.");

    } catch (\Throwable $e) {
        Log::error('Failed to update complaint', [
            'complaintID' => $complaint->complaintID,
            'error'       => $e->getMessage(),
        ]);

        return back()
            ->withInput()
            ->withErrors(['error' => 'Could not update complaint. Please try again.']);
    }
}

    /** Delete a Complaint (owner only, Submitted status only). */
    public function destroy(Complaint $complaint): RedirectResponse
    {
        abort_if($complaint->userID !== Auth::user()->userID, 403);

        if ($complaint->status !== 'Submitted') {
            return back()->withErrors(['error' => 'Only complaints with Submitted status can be deleted.']);
        }

        $id = $complaint->complaintID;

        DB::transaction(function () use ($complaint, $id) {
            DB::table('complaint_responder')->where('complaintID', $id)->delete();
            $complaint->attachments()->delete();
            $complaint->delete();
        });

        Storage::disk('public')->deleteDirectory("complaints/{$id}");

        return redirect()->route('complaints.index')->with('success', "Complaint {$id} was deleted.");
    }

    /** Rate the service once the complaint is resolved. */
    public function rate(Request $request, string $id): RedirectResponse
    {
        $complaint = Complaint::where('userID', $request->user()->userID)
            ->where('complaintID', $id)
            ->firstOrFail();

        abort_unless($complaint->status === 'Resolved' && $complaint->rating === null, 403);

        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);
        $complaint->update(['rating' => $data['rating']]);

        return back()->with('success', 'Thank you for rating our service.');
    }

    

}
