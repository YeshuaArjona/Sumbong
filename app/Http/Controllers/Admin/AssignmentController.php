<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintResponder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');

        $assignments = ComplaintResponder::query()
            ->join('complaint as c', 'c.complaintID', '=', 'complaint_responder.complaintID')
            ->join('responders as r', 'r.responderID', '=', 'complaint_responder.responderID')
            ->select('complaint_responder.*', 'c.status as complaint_status', 'c.location', 'r.responder_Name', 'r.position')
            ->when(
                in_array($statusFilter, ComplaintResponder::STATUSES, true),
                fn ($q) => $q->where('complaint_responder.assignment_status', $statusFilter)
            )
            ->orderByDesc('complaint_responder.assigned_at')
            ->orderBy('complaint_responder.complaintID')
            ->get();

        return view('admin_control.complaint-responder', [
            'assignments'  => $assignments,
            'complaints'   => Complaint::orderBy('complaintID')->get(['complaintID', 'status', 'location']),
            // For the "New assignment" dropdown: a resolved complaint can't get a new responder.
            'openComplaints' => Complaint::where('status', '!=', 'Resolved')->orderBy('complaintID')->get(['complaintID', 'status', 'location']),
            'responders'   => DB::table('responders')->orderBy('responderID')
                                ->get(['responderID', 'responder_Name', 'position', 'is_active']),
            'roles'        => ComplaintResponder::ROLES,
            'statuses'     => ComplaintResponder::STATUSES,
            'statusFilter' => $statusFilter,
            'selectedComplaint' => $request->query('complaintID'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('store', [
            'complaintID'       => ['required', 'string', Rule::exists('complaint', 'complaintID')->where(fn ($q) => $q->where('status', '!=', 'Resolved'))],
            'responderID'       => ['required', 'string', Rule::exists('responders', 'responderID')->where('is_active', 1)],
            'role'              => ['required', Rule::in(ComplaintResponder::ROLES)],
            'assigned_at'       => ['nullable', 'date'],
            'assignment_status' => ['required', Rule::in(ComplaintResponder::STATUSES)],
        ], [
            'complaintID.exists' => 'Pick a complaint that is not resolved yet.',
        ]);

        $exists = ComplaintResponder::query()
            ->where('complaintID', $data['complaintID'])
            ->where('responderID', $data['responderID'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('fail', 'That responder is already assigned to this complaint.');
        }

        try {
            ComplaintResponder::query()->insert([
                'complaintID'       => $data['complaintID'],
                'responderID'       => $data['responderID'],
                'role'              => $data['role'],
                'assigned_at'       => Carbon::parse($data['assigned_at'] ?? now())->format('Y-m-d H:i:s'),
                'assignment_status' => $data['assignment_status'],
                //'active_lock'       => ComplaintResponder::lockFor($data['assignment_status']),
            ]);
        } catch (QueryException $e) {
            return back()->withInput()->with('fail', $e->errorInfo[2] ?? 'The database rejected this assignment.');
        }

        return back()->with('ok', "Assigned {$data['responderID']} to {$data['complaintID']}.");
    }

    public function update(Request $request, string $complaintID, string $responderID): RedirectResponse
    {
        $current = ComplaintResponder::query()
            ->where('complaintID', $complaintID)
            ->where('responderID', $responderID);

        abort_unless($current->exists(), 404);

        // Only a newly chosen responder must be active; an existing one may stay as is.
        $responderRule = Rule::exists('responders', 'responderID');
        if ($request->input('responderID') !== $responderID) {
            $responderRule->where('is_active', 1);
        }

        $data = $request->validateWithBag('update', [
            'complaintID'       => ['required', 'string', Rule::exists('complaint', 'complaintID')],
            'responderID'       => ['required', 'string', $responderRule],
            'role'              => ['required', Rule::in(ComplaintResponder::ROLES)],
            'assigned_at'       => ['required', 'date'],
            'assignment_status' => ['required', Rule::in(ComplaintResponder::STATUSES)],
        ]);

        $keysChanged = $data['complaintID'] !== $complaintID || $data['responderID'] !== $responderID;

        if ($keysChanged && ComplaintResponder::query()
                ->where('complaintID', $data['complaintID'])
                ->where('responderID', $data['responderID'])
                ->exists()) {
            return back()->with('fail', 'That responder is already assigned to that complaint.');
        }

        try {
            $current->update([
                'complaintID'       => $data['complaintID'],
                'responderID'       => $data['responderID'],
                'role'              => $data['role'],
                'assigned_at'       => Carbon::parse($data['assigned_at'])->format('Y-m-d H:i:s'),
                'assignment_status' => $data['assignment_status'],
                //'active_lock'       => ComplaintResponder::lockFor($data['assignment_status']),
            ]);
        } catch (QueryException $e) {
            return back()->with('fail', $e->errorInfo[2] ?? 'The database rejected this change.');
        }

        return back()->with('ok', "Updated {$data['complaintID']} / {$data['responderID']}.");
    }
}