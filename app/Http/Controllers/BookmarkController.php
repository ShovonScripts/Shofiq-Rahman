<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookmarkController extends Controller
{
    public function index(Request $request): Response
    {
        $bookmarks = $request->user()
            ->bookmarks()
            ->with([
                'bookmarkable' => function ($morphTo) {
                    $morphTo->morphWith([
                        Post::class => ['author:id,name', 'categories:id,name,slug'],
                        Book::class => ['author:id,name', 'genres:id,name,slug'],
                    ]);
                },
            ])
            ->latest()
            ->get();

        $posts = [];
        $books = [];

        foreach ($bookmarks as $bookmark) {
            $item = $bookmark->bookmarkable;

            if ($item instanceof Post && $item->isPublished()) {
                $posts[] = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'slug' => $item->slug,
                    'excerpt' => $item->excerpt,
                    'cover_url' => $item->cover_url,
                    'author' => $item->author?->name,
                    'reading_time' => $item->reading_time,
                    'published_at' => optional($item->published_at)->toDateString(),
                    'categories' => $item->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->values(),
                    'saved_at' => $bookmark->created_at?->diffForHumans(),
                ];
            } elseif ($item instanceof Book && $item->isPublished()) {
                $books[] = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'slug' => $item->slug,
                    'subtitle' => $item->subtitle,
                    'cover_url' => $item->cover_url,
                    'author' => $item->author?->name,
                    'published_at' => optional($item->published_at)->toDateString(),
                    'genres' => $item->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug])->values(),
                    'saved_at' => $bookmark->created_at?->diffForHumans(),
                ];
            }
        }

        return Inertia::render('ReadingList', [
            'posts' => $posts,
            'books' => $books,
        ]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:post,book',
            'id' => 'required|integer',
        ]);

        $userId = $request->user()->id;
        $model = $data['type'] === 'post'
            ? Post::published()->findOrFail($data['id'])
            : Book::published()->findOrFail($data['id']);

        $existing = $model->bookmarks()->where('user_id', $userId)->first();

        if ($existing) {
            $existing->delete();
            $bookmarked = false;
        } else {
            $model->bookmarks()->create(['user_id' => $userId]);
            $bookmarked = true;
        }

        return response()->json([
            'bookmarked' => $bookmarked,
            'count' => $model->bookmarks()->count(),
        ]);
    }
}
