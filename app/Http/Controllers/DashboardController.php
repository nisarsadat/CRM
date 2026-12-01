<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard)
    {
        $today = Carbon::today();

        return Inertia::render('Dashboard', [
            'stats' => $dashboard->stats(),
            'charts' => $dashboard->charts(),
            'lists' => $dashboard->lists(),
            'periods' => [
                'today' => $today->toDateString(),
                'month' => $today->copy()->startOfMonth()->toDateString(),
                'year' => $today->copy()->startOfYear()->toDateString(),
            ],
        ]);
    }
}
