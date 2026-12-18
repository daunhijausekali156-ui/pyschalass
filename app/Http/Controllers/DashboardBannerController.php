<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\DashboardBanner;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;

class DashboardBannerController extends Controller
{
    private function cloudinary(): Cloudinary
    {
        return new Cloudinary([
            'cloud' => [
                'cloud_name' => config('cloudinary.cloud_name', env('CLOUDINARY_CLOUD_NAME')),
                'api_key'    => config('cloudinary.api_key',    env('CLOUDINARY_API_KEY')),
                'api_secret' => config('cloudinary.api_secret', env('CLOUDINARY_API_SECRET')),
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);

        $request->validate([
            'image'          => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'title'          => ['nullable', 'string', 'max:120'],
            'caption'        => ['nullable', 'string', 'max:240'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
            'image_position' => ['nullable', 'string', 'max:30'],
        ]);

        $result = $this->cloudinary()->uploadApi()->upload(
            $request->file('image')->getRealPath(),
            ['folder' => 'physicalScore/banners']
        );

        DashboardBanner::create([
            'image_path'     => $result['secure_url'],
            'image_position' => $request->input('image_position', 'center center'),
            'title'          => $request->input('title'),
            'caption'        => $request->input('caption'),
            'sort_order'     => $request->input('sort_order', 0),
            'is_active'      => true,
        ]);

        return redirect()->route('dashboard')->with('success', 'Banner added.');
    }

    public function update(Request $request, DashboardBanner $dashboardBanner)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);

        $request->validate([
            'image'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'title'          => ['nullable', 'string', 'max:120'],
            'caption'        => ['nullable', 'string', 'max:240'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
            'image_position' => ['nullable', 'string', 'max:30'],
        ]);

        $data = [
            'title'          => $request->input('title', $dashboardBanner->title),
            'caption'        => $request->input('caption', $dashboardBanner->caption),
            'sort_order'     => $request->input('sort_order', $dashboardBanner->sort_order),
            'image_position' => $request->input('image_position', $dashboardBanner->image_position ?? 'center center'),
        ];

        if ($request->hasFile('image')) {
            $result = $this->cloudinary()->uploadApi()->upload(
                $request->file('image')->getRealPath(),
                ['folder' => 'physicalScore/banners']
            );
            $data['image_path'] = $result['secure_url'];
        }

        $dashboardBanner->update($data);

        return redirect()->route('dashboard')->with('success', 'Banner updated.');
    }

    public function destroy(DashboardBanner $dashboardBanner)
    {
        abort_if(auth()->user()->role !== UserRole::Admin->value, 403);
        $dashboardBanner->delete();
        return redirect()->route('dashboard')->with('success', 'Banner deleted.');
    }
}
