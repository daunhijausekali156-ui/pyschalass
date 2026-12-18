<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\DashboardBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardBannerController extends Controller
{
    public function store(Request $request)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);

        $validated = $request->validate([
            'image'      => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'title'      => ['nullable', 'string', 'max:120'],
            'caption'    => ['nullable', 'string', 'max:240'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $path = $request->file('image')->store('banners', 'public');

        DashboardBanner::create([
            'image_path' => $path,
            'title'      => $validated['title'] ?? null,
            'caption'    => $validated['caption'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active'  => true,
        ]);

        return redirect()->route('dashboard')->with('success', 'Banner added.');
    }

    public function update(Request $request, DashboardBanner $dashboardBanner)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);

        $validated = $request->validate([
            'image'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'title'      => ['nullable', 'string', 'max:120'],
            'caption'    => ['nullable', 'string', 'max:240'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = [
            'title'      => $validated['title'] ?? $dashboardBanner->title,
            'caption'    => $validated['caption'] ?? $dashboardBanner->caption,
            'sort_order' => $validated['sort_order'] ?? $dashboardBanner->sort_order,
        ];

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($dashboardBanner->image_path);
            $data['image_path'] = $request->file('image')->store('banners', 'public');
        }

        $dashboardBanner->update($data);

        return redirect()->route('dashboard')->with('success', 'Banner updated.');
    }

    public function destroy(DashboardBanner $dashboardBanner)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);

        Storage::disk('public')->delete($dashboardBanner->image_path);
        $dashboardBanner->delete();

        return redirect()->route('dashboard')->with('success', 'Banner deleted.');
    }
}
