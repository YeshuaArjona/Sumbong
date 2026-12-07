<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Complaint;
use App\Support\Ids;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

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
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_Code' => ['required', 'exists:category,category_Code'],
            'description'   => ['required', 'string', 'min:10', 'max:255'],
            'location'      => ['required', 'string', 'max:128'],
            'landmark'      => ['nullable', 'string', 'max:64'],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'category_Code.required'  => 'Please choose a category.',
            'description.min'         => 'Please describe the problem in at least 10 characters.',
            'attachments.max'         => 'You can attach up to 5 files.',
            'attachments.*.mimes'     => 'Only JPG, PNG, WEBP or PDF files are allowed.',
            'attachments.*.max'       => 'Each file must be 2 MB or smaller.',
            'attachments.*.uploaded'  => 'A file could not be uploaded. It may be larger than the server limit.',
        ]);

        $complaint = DB::transaction(function () use ($request, $data) {
            $id = Ids::next('complaint', 'complaintID', 'CMP');

            $complaint = Complaint::create([
                'complaintID'   => $id,
                'userID'        => $request->user()->userID,
                'category_Code' => $data['category_Code'],
                'description'   => $data['description'],
                'location'      => $data['location'],
                'landmark'      => $data['landmark'] ?? null,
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

        return redirect()
            ->route('complaints.show', $complaint->complaintID)
            ->with('success', "Complaint {$complaint->complaintID} was submitted. We will review it shortly.");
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
