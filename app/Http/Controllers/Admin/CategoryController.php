<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Table `category`: category_Code char(4) PK, category_Name varchar(32).
 * Complaints reference it through complaint.category_Code.
 */
class CategoryController extends Controller
{
    public function index()
    {
        $counts = Complaint::query()->toBase()
            ->select('category_Code', DB::raw('count(*) as total'))
            ->groupBy('category_Code')
            ->pluck('total', 'category_Code');

        return view('admin.categories.index', [
            'categories' => Category::orderBy('category_Name')->get(),
            'counts'     => $counts,
            'nextCode'   => $this->nextCode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validateWithBag('store', [
            'category_Name' => ['required', 'string', 'max:32', Rule::unique($this->table(), 'category_Name')],
        ]);

        $code = $this->nextCode();

        if (strlen($code) > 4) {
            return back()->with('fail', 'The 4-character category code limit has been reached.');
        }

        $category = new Category();
        $category->forceFill([
            $category->getKeyName() => $code,
            'category_Name'         => trim($request->input('category_Name')),
        ])->save();

        return back()->with('ok', "Category \"{$category->category_Name}\" added. Citizens can now choose it.");
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        $category = Category::findOrFail($code);

        $request->validateWithBag('update', [
            'category_Name' => [
                'required', 'string', 'max:32',
                Rule::unique($this->table(), 'category_Name')->ignore($category->getKey(), $category->getKeyName()),
            ],
        ]);

        $category->category_Name = trim($request->input('category_Name'));
        $category->save();

        return back()->with('ok', 'Category updated.');
    }

    public function destroy(string $code): RedirectResponse
    {
        $category = Category::findOrFail($code);
        $used     = Complaint::where('category_Code', $category->getKey())->count();

        if ($used > 0) {
            return back()->with('fail', "\"{$category->category_Name}\" is used by {$used} complaint(s) and can't be deleted. Rename it instead.");
        }

        try {
            $category->delete();
        } catch (QueryException) {
            return back()->with('fail', 'This category is still referenced elsewhere and could not be deleted.');
        }

        return back()->with('ok', "Category \"{$category->category_Name}\" deleted.");
    }

    private function table(): string
    {
        return (new Category())->getTable();
    }

    /** Next code in the existing style (e.g. C005 -> C006). */
    private function nextCode(): string
    {
        $key  = (new Category())->getKeyName();
        $last = Category::query()->orderByDesc($key)->value($key);

        if (! $last || ! preg_match('/^(\D*)(\d+)$/', (string) $last, $m)) {
            return 'C001';
        }

        return $m[1] . str_pad((string) ((int) $m[2] + 1), strlen($m[2]), '0', STR_PAD_LEFT);
    }
}
