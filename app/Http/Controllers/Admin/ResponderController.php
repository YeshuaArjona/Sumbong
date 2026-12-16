<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Responder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
            'departments' => Department::orderBy('department_Name')->get(),
            'nextCode'   => $this->nextCode(),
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

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('store', [
            'responder_Name'  => ['required', 'string', 'max:64'],
            'position'        => ['required', 'string', 'max:32'],
            'department_Code' => ['required', Rule::exists((new Department())->getTable(), 'department_Code')],
            'contactNo'       => ['required', 'regex:/^(\+63|0)\d{10}$/'],
        ], [
            'contactNo.regex' => 'Enter a valid Philippine mobile number, e.g. 09171234567 or +639171234567.',
        ]);

        $code = $this->nextCode();

        if (strlen($code) > 4) {
            return back()->withInput()->with('fail', 'The 4-character responder code limit has been reached.');
        }

        $responder = new Responder();
        $responder->forceFill([
            $responder->getKeyName() => $code,
            'responder_Name'         => trim($data['responder_Name']),
            'position'               => trim($data['position']),
            'department_Code'        => $data['department_Code'],
            'contactNo'              => $data['contactNo'],
            'is_active'              => $request->boolean('is_active'),
        ])->save();

        return back()->with('ok', "{$responder->responder_Name} was added as {$code}.");
    }

    /** Next code in the existing style (e.g. R004 -> R005). */
    private function nextCode(): string
    {
        $key  = (new Responder())->getKeyName();
        $last = Responder::query()->orderByDesc($key)->value($key);

        if (! $last || ! preg_match('/^(\D*)(\d+)$/', (string) $last, $m)) {
            return 'R001';
        }

        return $m[1] . str_pad((string) ((int) $m[2] + 1), strlen($m[2]), '0', STR_PAD_LEFT);
    }
}
