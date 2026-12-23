<?php

namespace App\Http\Controllers;

use App\Models\AuthorProfile;
use App\Models\StatusUpdate;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AlapcharitaController extends Controller
{
    public function index(): Response
    {
        $profile = AuthorProfile::query()
            ->where('is_active', true)
            ->first(['name', 'pen_name', 'location', 'avatar_path', 'social_links']);

        $userId = Auth::id();

        $updates = StatusUpdate::query()
            ->published()
            ->feedOrder()
            ->with([
                'author:id,name',
                'comments' => fn ($q) => $q->approved()->with('author:id,name')->latest()->limit(50),
            ])
            ->withCount('likes')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (StatusUpdate $item) => [
                'id' => $item->id,
                'content' => $item->content,
                'image_url' => $item->image_url,
                'mood' => $item->mood,
                'is_pinned' => (bool) $item->is_pinned,
                'published_at' => optional($item->published_at)->toIso8601String(),
                'published_human' => optional($item->published_at)->diffForHumans(),
                'published_date' => optional($item->published_at)->format('d M Y, h:i A'),
                'author_name' => $item->author->name ?? ($profile?->pen_name ?: 'সফিক রহমান'),
                'likes_count' => (int) $item->likes_count,
                'liked_by_me' => $userId ? $item->likes()->where('user_id', $userId)->exists() : false,
                'comments' => $item->comments->map(fn ($c) => [
                    'id' => $c->id,
                    'body' => $c->body,
                    'author' => $c->author->name ?? 'পাঠক',
                    'user_id' => $c->user_id,
                    'time' => $c->created_at->diffForHumans(),
                ])->values()->all(),
            ]);

        return Inertia::render('Alapcharita/Index', [
            'updates' => $updates,
            'author' => $profile ? [
                'name' => $profile->pen_name ?: $profile->name,
                'real_name' => $profile->name,
                'location' => $profile->location,
                'avatar_url' => $profile->avatar_url,
                'facebook_url' => $profile->social_links['facebook'] ?? null,
            ] : [
                'name' => 'সফিক রহমান',
                'real_name' => null,
                'location' => 'Dhaka, Bangladesh',
                'avatar_url' => null,
                'facebook_url' => null,
            ],
        ]);
    }
}
