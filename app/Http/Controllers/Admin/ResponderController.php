<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Responder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResponderController extends Controller
{
    public function index(Request $request)
    {
        $term   = trim((string) $request->query('q', ''));
        $filter = in_array($request->query('show'), ['online', 'offline'], true) ? $request->query('show') : null;

        $responders = Responder::query()
            ->with('department')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('responder_Name', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%")))
            ->when($filter === 'online', fn ($q) => $q->where('is_active', true))
            ->when($filter === 'offline', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('responder_Name')
            ->get();

        $open = DB::table('complaint_responder')
            ->whereIn('assignment_status', ['Assigned', 'Accepted', 'Active'])
            ->select('responderID', DB::raw('count(*) as total'))
            ->groupBy('responderID')
            ->pluck('total', 'responderID');

        $total  = Responder::count();
        $online = Responder::where('is_active', true)->count();

        return view('admin.responders.index', [
            'responders' => $responders,
            'open'       => $open,
            'term'       => $term,
            'filter'     => $filter,
            'total'      => $total,
            'online'     => $online,
            'offline'    => $total - $online,
        ]);
    }

    public function toggle(string $id): RedirectResponse
    {
        $responder = Responder::findOrFail($id);
        $responder->is_active = ! $responder->is_active;
        $responder->save();

        $state = $responder->is_active ? 'online' : 'offline';

        return back()->with('ok', "{$responder->responder_Name} is now {$state}.");
    }
}
