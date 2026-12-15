<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = DB::table('department as d')
            ->leftJoin('responders as r', 'r.department_Code', '=', 'd.department_Code')
            ->select('d.department_Code', 'd.department_Name', DB::raw('COUNT(r.responderID) as responders_count'))
            ->groupBy('d.department_Code', 'd.department_Name')
            ->orderBy('d.department_Code')
            ->get();

        return view('admin_control.department', [
            'departments' => $departments,
            'nextCode'    => $this->nextCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('store', [
            'department_Name' => ['required', 'string', 'max:64', 'unique:department,department_Name'],
        ]);

        try {
            DB::table('department')->insert([
                'department_Code' => $this->nextCode(),
                'department_Name' => trim($data['department_Name']),
            ]);
        } catch (QueryException $e) {
            return back()->with('fail', $e->errorInfo[2] ?? 'The database rejected this change.');
        }

        return back()->with('ok', 'Department added.');
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless(DB::table('department')->where('department_Code', $code)->exists(), 404);

        $data = $request->validateWithBag('update', [
            'department_Name' => ['required', 'string', 'max:64',
                \Illuminate\Validation\Rule::unique('department', 'department_Name')->ignore($code, 'department_Code')],
        ]);

        try {
            DB::table('department')
                ->where('department_Code', $code)
                ->update(['department_Name' => trim($data['department_Name'])]);
        } catch (QueryException $e) {
            return back()->with('fail', $e->errorInfo[2] ?? 'The database rejected this change.');
        }

        return back()->with('ok', "Updated {$code}.");
    }

    public function destroy(string $code): RedirectResponse
    {
        try {
            DB::table('department')->where('department_Code', $code)->delete();
        } catch (QueryException $e) {
            return back()->with('fail', $e->errorInfo[2] ?? 'The database rejected this change.');
        }

        return back()->with('ok', "Deleted {$code}. Responders in it now have no department.");
    }

    /** Next code in the D### pattern, e.g. D005 -> D006. */
    private function nextCode(): string
    {
        $max = DB::table('department')->max(DB::raw('CAST(SUBSTRING(department_Code, 2) AS UNSIGNED)'));

        return 'D' . str_pad((string) (($max ?? 0) + 1), 3, '0', STR_PAD_LEFT);
    }
}