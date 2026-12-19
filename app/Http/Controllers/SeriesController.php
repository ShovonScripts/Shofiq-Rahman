<?php

namespace App\Http\Controllers;

use App\Models\Series;
use Inertia\Inertia;
use Inertia\Response;

class SeriesController extends Controller
{
    public function index(): Response
    {
        $series = Series::published()
            ->with('author:id,name')
            ->withCount(['posts as published_posts_count' => fn ($q) => $q->published()])
            ->latest('id')
            ->get()
            ->map(fn (Series $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'slug' => $s->slug,
                'description' => $s->description,
                'author' => $s->author?->name,
                'posts_count' => (int) $s->published_posts_count,
            ])
            ->values();

        return Inertia::render('Series/Index', [
            'seriesList' => $series,
        ]);
    }

    public function show(string $slug): Response
    {
        $series = Series::published()
            ->with([
                'author:id,name',
                'publishedPosts' => fn ($q) => $q->select('id', 'series_id', 'series_order', 'title', 'slug', 'excerpt', 'reading_time', 'published_at'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $chapters = $series->publishedPosts->values()->map(fn ($post, int $idx) => [
            'id' => $post->id,
            'part_number' => $idx + 1,
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'reading_time' => $post->reading_time,
            'published_at' => optional($post->published_at)->toDateString(),
        ]);

        return Inertia::render('Series/Show', [
            'series' => [
                'id' => $series->id,
                'title' => $series->title,
                'slug' => $series->slug,
                'description' => $series->description,
                'author' => $series->author?->name,
                'chapters' => $chapters,
            ],
        ]);
    }
}
