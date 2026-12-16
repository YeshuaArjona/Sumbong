<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public const STAGES = Complaint::STATUSES;

    /** Stages that only make sense once someone is assigned. */
    private const NEEDS_RESPONDER = ['Approved', 'Action in Progress', 'Resolved'];

    /** Mirrors ComplaintResponder::lockFor(): these assignment statuses count as "open". */
    private const OPEN_ASSIGNMENTS = ['Assigned', 'Accepted', 'Active'];

    public function index(Request $request)
    {
        $term   = trim((string) $request->query('q', ''));
        // ?status= accepts a real status (pills) or an admin group label from the dashboard cards
        // (Pending / Assigned / Ongoing / Resolved, see Complaint::STATUS_GROUPS).
        $raw    = (string) $request->query('status', '');
        $status = in_array($raw, self::STAGES, true) ? $raw : null;
        $group  = $status === null && isset(Complaint::STATUS_GROUPS[$raw]) ? $raw : null;
        $year   = $request->integer('year') ?: null;

        // Search + year apply to the list AND to the pill counters.
        $scope = fn ($query) => $query
            ->when($year, fn ($q) => $q->whereYear('date_submit', $year))
            ->when($term !== '', fn ($q) => $q->where(function ($q) use ($term) {
                $q->where('complaintID', 'like', "%{$term}%")
                  ->orWhere('location', 'like', "%{$term}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
            }));

        $complaints = $scope(Complaint::query())
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($group, fn ($q) => $q->inStatusGroup($group))
            ->with(['user', 'category'])
            ->withCount(['responders as active_responders_count' => fn ($q) => $q
                ->whereIn('complaint_responder.assignment_status', self::OPEN_ASSIGNMENTS)])
            ->orderByDesc('date_submit')
            ->orderByDesc('complaintID')
            ->paginate(10)
            ->withQueryString();

        $counts = $scope(Complaint::query())->toBase()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $first = Complaint::min('date_submit');
        $years = range(now()->year, min($first ? Carbon::parse($first)->year : now()->year, now()->year));

        return view('admin.complaints.index', [
            'complaints' => $complaints,
            'stages'     => self::STAGES,
            'counts'     => $counts,
            'allCount'   => $counts->sum(),
            'term'       => $term,
            'status'     => $status,
            'group'      => $group,
            'year'       => $year,
            'years'      => $years,
        ]);
    }

    public function show(string $id)
    {
        $complaint = Complaint::with(['user', 'category', 'responders.department', 'attachments'])
            ->findOrFail($id);

        $current = array_search($complaint->status, self::STAGES, true);
        $current = $current === false ? 0 : $current;
        $next    = self::STAGES[$current + 1] ?? null;

        return view('admin.complaints.show', [
            'complaint'    => $complaint,
            'stages'       => self::STAGES,
            'current'      => $current,
            'next'         => $next,
            'hasResponder' => $this->hasAssignment($complaint->complaintID),
            'needsResponder' => $next !== null && in_array($next, self::NEEDS_RESPONDER, true),
        ]);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'status'     => ['required', Rule::in(self::STAGES)],
            'resolution' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('status') === 'Resolved')],
        ], [
            'resolution.required' => 'Describe how the complaint was resolved before marking it Resolved.',
        ]);

        $complaint = Complaint::findOrFail($id);
        $target    = $request->input('status');
        $current   = array_search($complaint->status, self::STAGES, true);

        if ($current === false || array_search($target, self::STAGES, true) !== $current + 1) {
            return back()->with('fail', 'A complaint can only move one stage forward at a time.');
        }

        if (in_array($target, self::NEEDS_RESPONDER, true) && ! $this->hasAssignment($complaint->complaintID)) {
            return back()->with('fail', "Assign an online responder before moving this complaint to {$target}.");
        }

        $complaint->status = $target;
        if ($target === 'Resolved') {
            $complaint->date_resolved = now();
            $complaint->resolution    = trim((string) $request->input('resolution'));
        }
        $complaint->save();

        return back()->with('ok', "{$complaint->complaintID} moved to {$target}.");
    }

    /**
     * True when at least one responder is, or was, on this complaint and the assignment was not cancelled.
     * Completed counts: a responder who finished the job must not block the move to Resolved.
     */
    private function hasAssignment(string $complaintID): bool
    {
        return DB::table('complaint_responder')
            ->where('complaintID', $complaintID)
            ->where('assignment_status', '!=', 'Cancelled')
            ->exists();
    }
}
