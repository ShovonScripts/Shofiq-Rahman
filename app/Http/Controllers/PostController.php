<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Genre;
use App\Models\Post;
use App\Models\Series;
use App\Support\CacheKeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class PostController extends Controller
{
    /**
     * 📰 Blog Index: Published পোস্ট লিস্ট (with search + genre filter)
     * Route: GET /blog
     */
    public function index()
    {
        $q = trim((string) request('q', ''));
        $genres = request()->input('genre', []);

        if (is_string($genres) && $genres !== '') {
            $genres = [$genres];
        } elseif (! is_array($genres)) {
            $genres = [];
        }
        $genres = array_filter(array_map('trim', $genres));

        $posts = Post::with(['categories:id,name,slug', 'genres:id,name,slug'])
            ->published()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($s) use ($q) {
                    $s->where('title', 'like', "%{$q}%")
                        ->orWhere('excerpt', 'like', "%{$q}%");
                });
            })
            ->when(! empty($genres), function ($query) use ($genres) {
                $query->whereHas('genres', fn ($g) => $g->whereIn('slug', $genres));
            })
            ->recent()
            ->select('id', 'title', 'slug', 'excerpt', 'reading_time', 'published_at', 'cover')
            ->paginate(10)
            ->appends(['q' => $q, 'genre' => $genres])
            ->through(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'excerpt' => $p->excerpt,
                'reading_time' => $p->reading_time,
                'published_at' => optional($p->published_at)->toDateString(),
                'published_iso' => optional($p->published_at)->toAtomString(),
                'cover_url' => $p->cover_url,
                'categories' => $p->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug]),
                'genres' => $p->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug]),
            ]);

        $allGenres = Cache::remember(CacheKeys::allGenres(), now()->addMinutes(30), fn () => Genre::orderBy('name')->get(['id', 'name', 'slug'])
        );

        // ✅ Home নয়, এখন Blog পেজ রেন্ডার করব
        return Inertia::render('Blog', [
            'posts' => $posts,
            'filters' => ['q' => $q, 'genre' => $genres],
            'allGenres' => $allGenres,
        ]);
    }

    /**
     * 📰 Single post: /lekha/{slug} (with latest 50 comments + likes info)
     */
    public function show(string $slug)
    {
        $post = Post::published()
            ->with([
                'categories:id,name,slug',
                'author:id,name',
                'genres:id,name,slug',
                'series:id,title,slug,status',
                'comments' => fn ($q) => $q->approved()->with('author:id,name')->latest()->limit(50),
            ])
            ->withCount('likes')
            ->where('slug', $slug)
            ->firstOrFail(['id', 'user_id', 'series_id', 'series_order', 'title', 'slug', 'body', 'reading_time', 'published_at', 'cover', 'meta_json']);

        $likedByMe = auth()->check()
            ? $post->likes()->where('user_id', auth()->id())->exists()
            : false;

        $bookmarkedByMe = auth()->check()
            ? $post->bookmarks()->where('user_id', auth()->id())->exists()
            : false;

        $seriesContext = null;
        $series = $post->series;
        if ($series instanceof \App\Models\Series && $series->status === 'published') {
            $chapters = $series->publishedPosts()
                ->get(['id', 'title', 'slug', 'series_order', 'published_at'])
                ->values();

            $currentIndex = $chapters->search(fn ($item) => $item->id === $post->id);
            if ($currentIndex !== false) {
                $prev = $currentIndex > 0 ? $chapters->get($currentIndex - 1) : null;
                $next = $currentIndex < $chapters->count() - 1 ? $chapters->get($currentIndex + 1) : null;

                $seriesContext = [
                    'id' => $series->id,
                    'title' => $series->title,
                    'slug' => $series->slug,
                    'current_part' => $currentIndex + 1,
                    'total_parts' => $chapters->count(),
                    'prev' => $prev ? ['title' => $prev->title, 'slug' => $prev->slug] : null,
                    'next' => $next ? ['title' => $next->title, 'slug' => $next->slug] : null,
                    'parts' => $chapters->map(fn ($item, int $idx) => [
                        'id' => $item->id,
                        'part_number' => $idx + 1,
                        'title' => $item->title,
                        'slug' => $item->slug,
                    ])->values(),
                ];
            }
        }

        return Inertia::render('PostShow', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'body' => $post->body,
                'reading_time' => $post->reading_time,
                'published_at' => optional($post->published_at)->toDateString(),
                'published_iso' => optional($post->published_at)->toAtomString(),
                'author' => $post->author?->name,
                'cover_url' => $post->cover_url,
                'meta' => $post->meta_json ?: [],
                'categories' => $post->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug]),
                'genres' => $post->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug]),
                'likes_count' => (int) $post->likes_count,
                'liked_by_me' => $likedByMe,
                'bookmarked_by_me' => $bookmarkedByMe,
                'series' => $seriesContext,
                'comments' => $post->comments->map(fn ($c) => [
                    'id' => $c->id,
                    'body' => $c->body,
                    'author' => $c->author?->name,
                    'user_id' => $c->user_id,
                    'time' => $c->created_at->diffForHumans(),
                ]),
            ],
            'relatedPosts' => Post::published()
                ->where('id', '!=', $post->id)
                ->when(
                    $post->categories->isNotEmpty() || $post->genres->isNotEmpty(),
                    fn ($q) => $q->where(function ($sub) use ($post) {
                        if ($post->categories->isNotEmpty()) {
                            $sub->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $post->categories->pluck('id')));
                        }
                        if ($post->genres->isNotEmpty()) {
                            $sub->orWhereHas('genres', fn ($g) => $g->whereIn('genres.id', $post->genres->pluck('id')));
                        }
                    })
                )
                ->recent()
                ->limit(3)
                ->get(['id', 'title', 'slug', 'excerpt', 'cover', 'reading_time', 'published_at'])
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'excerpt' => $p->excerpt,
                    'cover_url' => $p->cover_url,
                    'reading_time' => $p->reading_time,
                    'date' => optional($p->published_at)->toDateString(),
                ]),
        ]);
    }

    /**
     * 📂 All Categories: /categories
     */
    public function categoriesIndex()
    {
        $categories = Cache::remember(CacheKeys::categoriesWithPostCount(), now()->addMinutes(15), fn () => Category::select('id', 'name', 'slug', 'updated_at')->withCount(['posts' => function ($q) {
            $q->published();
        }])
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'post_count' => (int) $c->posts_count,
            ])
        );

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
        ]);
    }

    /**
     * 📂 By Category: /category/{slug}
     */
    public function byCategory(string $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail(['id', 'name', 'slug', 'updated_at']);

        $posts = $category->posts()
            ->published()
            ->with('categories:id,name,slug', 'genres:id,name,slug')
            ->select('posts.id', 'title', 'slug', 'excerpt', 'reading_time', 'published_at', 'cover')
            ->recent()
            ->paginate(10)
            ->through(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'excerpt' => $p->excerpt,
                'reading_time' => $p->reading_time,
                'published_at' => optional($p->published_at)->toDateString(),
                'cover_url' => $p->cover_url,
                'categories' => $p->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug]),
                'genres' => $p->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug]),
            ]);

        return Inertia::render('CategoryShow', [
            'category' => ['name' => $category->name, 'slug' => $category->slug],
            'posts' => $posts,
        ]);
    }

    /**
     * 🎭 By Genre: /genre/{slug}
     */
    public function byGenre(string $slug)
    {
        $genre = Genre::where('slug', $slug)->firstOrFail(['id', 'name', 'slug']);

        $posts = Post::with(['categories:id,name,slug', 'genres:id,name,slug'])
            ->published()
            ->whereHas('genres', fn ($q) => $q->where('slug', $slug))
            ->select('id', 'title', 'slug', 'excerpt', 'reading_time', 'published_at', 'cover')
            ->recent()
            ->paginate(10)
            ->through(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'excerpt' => $p->excerpt,
                'reading_time' => $p->reading_time,
                'published_at' => optional($p->published_at)->toDateString(),
                'cover_url' => $p->cover_url,
                'categories' => $p->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug]),
                'genres' => $p->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug]),
            ]);

        return Inertia::render('GenreShow', [
            'genre' => ['name' => $genre->name, 'slug' => $genre->slug],
            'posts' => $posts,
        ]);
    }

    /**
     * 🔍 Search: /search?q=... (+ optional genre filter)
     */
    public function search()
    {
        $q = (string) request('q', '');
        $genres = request()->input('genre', []);

        if (is_string($genres) && $genres !== '') {
            $genres = [$genres];
        } elseif (! is_array($genres)) {
            $genres = [];
        }
        $genres = array_filter(array_map('trim', $genres));

        $posts = Post::query()
            ->published()
            ->with('genres:id,name,slug')
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('title', 'like', "%{$q}%")
                ->orWhere('excerpt', 'like', "%{$q}%")))
            ->when(! empty($genres), fn ($query) => $query->whereHas('genres', fn ($g) => $g->whereIn('slug', $genres)))
            ->select('id', 'title', 'slug', 'excerpt', 'reading_time', 'published_at', 'cover')
            ->recent()
            ->paginate(10)
            ->appends(['q' => $q, 'genre' => $genres])
            ->through(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'excerpt' => $p->excerpt,
                'reading_time' => $p->reading_time,
                'published_at' => optional($p->published_at)->toDateString(),
                'cover_url' => $p->cover_url,
                'genres' => $p->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug]),
            ]);

        $allGenres = Cache::remember(CacheKeys::allGenres(), now()->addMinutes(30), fn () => Genre::orderBy('name')->get(['id', 'name', 'slug'])
        );

        return Inertia::render('Search', [
            'q' => $q,
            'posts' => $posts,
            'filters' => ['q' => $q, 'genre' => $genres],
            'allGenres' => $allGenres,
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'posts' => [],
                'books' => [],
                'series' => [],
            ]);
        }

        $escaped = addcslashes($q, '\\%_');
        $like = "%{$escaped}%";

        $posts = Post::published()
            ->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like);
            })
            ->recent()
            ->limit(5)
            ->get(['id', 'title', 'slug', 'reading_time'])
            ->map(fn (Post $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'url' => "/lekha/{$p->slug}",
                'meta' => $p->reading_time ? "{$p->reading_time} মিনিট পাঠ" : null,
            ])
            ->values();

        $books = Book::published()
            ->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('subtitle', 'like', $like);
            })
            ->latest('published_at')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'subtitle'])
            ->map(fn (Book $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'slug' => $b->slug,
                'url' => "/books/{$b->slug}",
                'meta' => $b->subtitle ?: null,
            ])
            ->values();

        $series = Series::published()
            ->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest('id')
            ->limit(5)
            ->get(['id', 'title', 'slug'])
            ->map(fn (Series $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'slug' => $s->slug,
                'url' => "/series/{$s->slug}",
                'meta' => 'ধারাবাহিক',
            ])
            ->values();

        return response()->json([
            'posts' => $posts,
            'books' => $books,
            'series' => $series,
        ]);
    }
}
