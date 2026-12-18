<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\DashboardBanner;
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

        $banners = DashboardBanner::active()
            ->get()
            ->map(fn ($b) => [
                'id'         => $b->id,
                'image_url'  => $b->image_url,
                'crop_x'     => $b->crop_x    ?? 50,
                'crop_y'     => $b->crop_y    ?? 50,
                'crop_zoom'  => $b->crop_zoom ?? 1,
                'title'      => $b->title,
                'caption'    => $b->caption,
                'sort_order' => $b->sort_order,
                'is_active'  => $b->is_active,
            ]);

        return Inertia::render('Dashboard', compact(
            'kpi',
            'performanceBySport',
            'performanceByGender',
            'athletesBySport',
            'performanceByAgeGroup',
            'folderStats',
            'banners'
        ));
    }
}
