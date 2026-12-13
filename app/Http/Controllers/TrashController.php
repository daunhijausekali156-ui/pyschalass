<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class TrashController extends Controller
{
    public function index()
    {
        $athletes = Athlete::onlyTrashed()
            ->with('sportBranch:id,name')
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'name'        => $a->name,
                'gender'      => $a->gender,
                'photo_path'  => $a->photo_path,
                'sport_branch'=> $a->sportBranch?->name,
                'deleted_at'  => $a->deleted_at,
                'expires_at'  => $a->deleted_at?->addDays(7),
                'days_left'   => max(0, (int) now()->diffInDays($a->deleted_at?->addDays(7), false)),
            ]);

        return Inertia::render('Trash/Index', [
            'athletes' => $athletes,
        ]);
    }

    public function restore(int $id)
    {
        $athlete = Athlete::onlyTrashed()->findOrFail($id);
        $athlete->restore();
        return back()->with('success', "Athlete \"{$athlete->name}\" has been restored.");
    }

    public function restoreAll()
    {
        $count = Athlete::onlyTrashed()->count();
        Athlete::onlyTrashed()->restore();
        return back()->with('success', "{$count} athlete(s) restored successfully.");
    }

    public function forceDelete(int $id)
    {
        $athlete = Athlete::onlyTrashed()->findOrFail($id);
        if ($athlete->photo_path) {
            Storage::disk('public')->delete($athlete->photo_path);
        }
        $athlete->forceDelete();
        return back()->with('success', "Athlete \"{$athlete->name}\" permanently deleted.");
    }

    public function emptyTrash()
    {
        $athletes = Athlete::onlyTrashed()->get();
        foreach ($athletes as $athlete) {
            if ($athlete->photo_path) {
                Storage::disk('public')->delete($athlete->photo_path);
            }
            $athlete->forceDelete();
        }
        return back()->with('success', 'Trash emptied successfully.');
    }
}
