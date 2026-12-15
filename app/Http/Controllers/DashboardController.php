<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
{
    if ($request->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

        $userId = $request->user()->userID;
        $mine = fn () => Complaint::where('userID', $userId);

        // Status cards
        $counts     = $mine()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $total      = (int) $counts->sum();
        $submitted  = (int) ($counts['Submitted'] ?? 0);
        $inProgress = (int) ($counts['Approved'] ?? 0) + (int) ($counts['Under Review'] ?? 0) + (int) ($counts['Action in Progress'] ?? 0);
        $resolved   = (int) ($counts['Resolved'] ?? 0);

        $latest = $mine()->orderByDesc('date_submit')->first();
        $recent = $mine()->with('category')->orderByDesc('date_submit')->limit(5)->get();

        // Resolved complaints that still wait for a rating
        $toRate = $mine()->where('status', 'Resolved')->whereNull('rating')->orderByDesc('date_resolved')->get(['complaintID']);

        // Complaints per month (current year)
        $perMonth = $mine()
            ->whereYear('date_submit', now()->year)
            ->selectRaw('MONTH(date_submit) as m, COUNT(*) as total')
            ->groupBy('m')
            ->pluck('total', 'm');
        $monthly = collect(range(1, 12))->map(fn ($m) => (int) ($perMonth[$m] ?? 0))->all();

        // Complaints per category (doughnut)
        $byCategory = Complaint::join('category', 'category.category_Code', '=', 'complaint.category_Code')
            ->where('complaint.userID', $userId)
            ->selectRaw('category.category_Name as name, COUNT(*) as total')
            ->groupBy('category.category_Name')
            ->orderByDesc('total')
            ->get();

        $palette = ['#4f63d9', '#2fae6b', '#f08a4b', '#e0a100', '#c2477f', '#8a6cf0'];
        $sum     = max((int) $byCategory->sum('total'), 1);
        $start   = 0.0;
        $stops   = [];

        $categories = $byCategory->values()->map(function ($row, $i) use (&$start, &$stops, $palette, $sum) {
            $share = $row->total / $sum * 100;
            $color = $palette[$i % count($palette)];
            $stops[] = $color . ' ' . round($start, 2) . '% ' . round($start + $share, 2) . '%';
            $start += $share;

            return ['name' => $row->name, 'total' => (int) $row->total, 'color' => $color];
        });

        $gradient = $stops ? 'conic-gradient(' . implode(', ', $stops) . ')' : 'conic-gradient(var(--line) 0 100%)';

        return view('home', compact(
            'total', 'submitted', 'inProgress', 'resolved', 'latest', 'recent',
            'toRate', 'monthly', 'categories', 'gradient'
        ));
    }
}
