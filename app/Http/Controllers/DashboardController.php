<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboardService)
    {
        $kpi = $dashboardService->getKpiData();
        $performanceBySport = $dashboardService->getPerformanceBySport();
        $performanceByGender = $dashboardService->getPerformanceByGender();
        $athletesBySport = $dashboardService->getAthletesBySport();
        $performanceByAgeGroup = $dashboardService->getPerformanceByAgeGroup();

        $folderStats = [];
        if (auth()->user()->role === UserRole::Admin->value) {
            $folders = \App\Models\Folder::orderBy('created_at', 'desc')->take(20)->get();
            foreach ($folders as $folder) {
                $folderStats[] = [
                    'id'                 => $folder->id,
                    'name'               => $folder->name,
                    'created_at'         => $folder->created_at,
                    'kpi'                => $dashboardService->getKpiData($folder),
                    'athletesBySport'    => $dashboardService->getAthletesBySport($folder),
                    'performanceBySport' => $dashboardService->getPerformanceBySport($folder),
                ];
            }
        }

        return Inertia::render('Dashboard', compact(
            'kpi',
            'performanceBySport',
            'performanceByGender',
            'athletesBySport',
            'performanceByAgeGroup',
            'folderStats'
        ));
    }
}
