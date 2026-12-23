<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\UpdateAuthorProfileRequest;
use App\Models\AuthorProfile;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AuthorProfileController extends Controller
{
    public function edit()
    {
        $profile = AuthorProfile::first(); // single-row pattern; create one on seed if absent

        return Inertia::render('Dashboard/About/Edit', [
            'profile' => $profile ? [
                ...$profile->toArray(),
                'date_of_birth' => $profile->date_of_birth?->toDateString(),
                'avatar_url' => $profile->avatar_url,
                'cover_url' => $profile->cover_url,
            ] : null,
        ]);
    }

    public function update(UpdateAuthorProfileRequest $request)
    {
        $data = $request->validated();

        $profile = AuthorProfile::firstOrNew();
        $oldAvatar = $profile->avatar_path;
        $oldCover = $profile->cover_path;
        $newAvatar = null;
        $newCover = null;

        // Store new files (auto-compressed WebP) before removing old ones
        $optimizer = app(\App\Services\ImageOptimizationService::class);
        if ($request->hasFile('avatar')) {
            $newAvatar = $optimizer->store($request->file('avatar'), 'authors', maxWidth: 800, maxHeight: 800, quality: 82);
            $data['avatar_path'] = $newAvatar;
        }
        if ($request->hasFile('cover')) {
            $newCover = $optimizer->store($request->file('cover'), 'authors', maxWidth: 1920, maxHeight: 1080, quality: 82);
            $data['cover_path'] = $newCover;
        }

        $profile->fill($data)->save();

        if ($newAvatar && $oldAvatar && $oldAvatar !== $newAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }
        if ($newCover && $oldCover && $oldCover !== $newCover) {
            Storage::disk('public')->delete($oldCover);
        }

        Cache::forget(CacheKeys::aboutProfile());

        return back()->with('success', 'Author profile updated.');
    }
}
