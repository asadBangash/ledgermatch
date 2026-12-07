<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\SuperAdminStatsService;

class DashboardController extends Controller
{
    public function index(SuperAdminStatsService $stats)
    {
        return view('superadmin.dashboard', [
            'activeView' => 'adminDashboard',
            'pageTitle' => 'Super Admin Dashboard',
            'stats' => $stats->dashboard(),
            'recentBusinesses' => Business::query()->with('plan')->latest('updated_at')->limit(4)->get(),
        ]);
    }
}