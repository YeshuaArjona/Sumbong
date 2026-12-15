<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $now = now();

        // ---- Years available in the database (newest first) ----
        $firstYear = (int) (Complaint::selectRaw('MIN(YEAR(date_submit)) as y')->value('y') ?: $now->year);
        $years     = range($now->year, min($firstYear, $now->year));

        // ---- Yearly Complaint Overview: its own year (also drives the status cards) ----
        $year = $this->pickYear($request->query('year'), $years, $now->year);

        // ---- Top Complaint Categories: its own month + year ----
        $catYear      = $this->pickYear($request->query('cat_year'), $years, $now->year);
        $defaultMonth = $catYear === $now->year ? $now->month : 12;
        $catMonth     = (int) $request->query('cat_month', $defaultMonth);
        if ($catMonth < 1 || $catMonth > 12) {
            $catMonth = $defaultMonth;
        }

        $yearStart  = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd    = $yearStart->copy()->endOfYear();
        $monthStart = Carbon::create($catYear, $catMonth, 1)->startOfDay();
        $monthEnd   = $monthStart->copy()->endOfMonth();

        // ---- A. Status cards (year of the yearly overview) ----
        $byStatus = Complaint::submittedBetween($yearStart, $yearEnd)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = (int) $byStatus->sum();

        $meta = [
            'Pending'  => ['icon' => 'clock',        'color' => '#d9a000'],
            'Assigned' => ['icon' => 'user',         'color' => '#7c5cf0'],
            'Ongoing'  => ['icon' => 'tool',         'color' => '#d9822b'],
            'Resolved' => ['icon' => 'check-circle', 'color' => '#1f8a5b'],
        ];

        $cards = [
            ['label' => 'Total Complaints', 'value' => $total, 'icon' => 'list', 'color' => '#1b5ab0', 'filter' => null],
        ];

        foreach (Complaint::STATUS_GROUPS as $label => $statuses) {
            $cards[] = [
                'label'  => $label,
                'value'  => (int) collect($statuses)->sum(fn ($s) => (int) ($byStatus[$s] ?? 0)),
                'icon'   => $meta[$label]['icon'],
                'color'  => $meta[$label]['color'],
                'filter' => $label,
            ];
        }

        // ---- B. Yearly Complaint Overview ----
        $perMonth = Complaint::submittedBetween($yearStart, $yearEnd)
            ->selectRaw('MONTH(date_submit) as m, COUNT(*) as total')
            ->groupBy('m')
            ->pluck('total', 'm');

        $monthly   = collect(range(1, 12))->map(fn ($m) => (int) ($perMonth[$m] ?? 0))->all();
        $labels    = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $yearTotal = array_sum($monthly);

        // The current year has not finished, so its future months are not "quiet", just not here yet.
        $lastMonth  = $year === $now->year ? $now->month : 12;
        $considered = array_slice($monthly, 0, $lastMonth);

        $busiest  = $yearTotal > 0 ? $labels[array_search(max($monthly), $monthly, true)] : null;
        $quietest = $yearTotal > 0 ? $labels[array_search(min($considered), $considered, true)] : null;

        // ---- C. Top Complaint Categories (selected month + year) ----
        $categories = Complaint::submittedBetween($monthStart, $monthEnd)
            ->join('category', 'category.category_Code', '=', 'complaint.category_Code')
            ->selectRaw('category.category_Name as name, COUNT(*) as total')
            ->groupBy('category.category_Name')
            ->orderByDesc('total')
            ->orderBy('name')
            ->get();

        // ---- D. Complaints Overview: search + status filter + date sort + pagination ----
        $term = $request->string('q')->trim()->toString();

        $status = $request->string('status')->toString();
        $status = isset(Complaint::STATUS_GROUPS[$status]) ? $status : null;

        $sort      = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';

        $complaints = Complaint::query()
            ->with(['user:userID,name', 'category:category_Code,category_Name'])
            ->withCount(['responders as active_responders_count' => function ($q) {
                $q->whereIn('complaint_responder.assignment_status', ['Assigned', 'Accepted', 'Active']);
            }])
            ->when($status, fn ($q) => $q->inStatusGroup($status))
            ->when($term !== '', function ($q) use ($term) {
                // Escape % and _ so they are searched literally.
                $like = '%' . addcslashes($term, '\\%_') . '%';

                $q->where(function ($w) use ($like) {
                    $w->where('complaint.complaintID', 'like', $like)
                      ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like));
                });
            })
            ->orderBy('complaint.date_submit', $direction)
            ->orderBy('complaint.complaintID', $direction)   // tie-breaker: keeps the pages stable
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('complaints-overview');

        $monthNames = [1 => 'January', 'February', 'March', 'April', 'May', 'June',
                       'July', 'August', 'September', 'October', 'November', 'December'];

        return view('admin.dashboard', compact(
            'years', 'year', 'catYear', 'catMonth', 'monthNames',
            'total', 'cards', 'monthly', 'labels', 'yearTotal', 'busiest', 'quietest', 'lastMonth',
            'categories', 'complaints', 'term', 'status', 'sort'
        ));
    }

    /** A year from the URL, or the fallback when it is missing or not in the database. */
    private function pickYear(mixed $value, array $years, int $fallback): int
    {
        $year = (int) $value;

        return in_array($year, $years, true) ? $year : $fallback;
    }
}