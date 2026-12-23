<?php

namespace App\Http\Controllers;

use App\Models\AuthorProfile;
use App\Models\Photograph;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PhotographyController extends Controller
{
    public function index(): Response
    {
        $enabled = Setting::get('photography_enabled', '0') === '1';
        $hasPhotos = Photograph::published()->exists();
        $isAdmin = Auth::check() && Auth::user()->isAdmin();

        if ((! $enabled || ! $hasPhotos) && ! $isAdmin) {
            abort(404);
        }

        $userId = Auth::id();
        $profile = AuthorProfile::query()
            ->where('is_active', true)
            ->first(['name', 'pen_name', 'avatar_path', 'location']);

        $photos = Photograph::query()
            ->published()
            ->galleryOrder()
            ->with([
                'author:id,name',
                'comments' => fn ($q) => $q->approved()->with('author:id,name')->latest()->limit(50),
            ])
            ->withCount('likes')
            ->paginate(18)
            ->withQueryString()
            ->through(fn (Photograph $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'caption' => $p->caption,
                'image_url' => $p->image_url,
                'location' => $p->location,
                'taken_at' => optional($p->taken_at)->format('d M Y'),
                'is_featured' => (bool) $p->is_featured,
                'author_name' => $p->author->name ?? ($profile?->pen_name ?: 'সফিক রহমান'),
                'likes_count' => (int) $p->likes_count,
                'liked_by_me' => $userId ? $p->likes()->where('user_id', $userId)->exists() : false,
                'comments' => $p->comments->map(fn ($c) => [
                    'id' => $c->id,
                    'body' => $c->body,
                    'author' => $c->author->name ?? 'পাঠক',
                    'user_id' => $c->user_id,
                    'time' => $c->created_at->diffForHumans(),
                ])->values()->all(),
            ]);

        return Inertia::render('Photography/Index', [
            'photos' => $photos,
            'isEnabled' => $enabled,
            'author' => [
                'name' => $profile?->pen_name ?: ($profile?->name ?: 'সফিক রহমান'),
                'avatar_url' => $profile?->avatar_url,
                'location' => $profile?->location,
            ],
        ]);
    }
}
