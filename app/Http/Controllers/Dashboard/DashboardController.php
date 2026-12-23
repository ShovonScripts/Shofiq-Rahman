<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookLinkClick;
use App\Models\Bookmark;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\HomeBanner;
use App\Models\Like;
use App\Models\Photograph;
use App\Models\Post;
use App\Models\Series;
use App\Models\Setting;
use App\Models\StatusUpdate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin();

        $posts = Post::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));
        $books = Book::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));
        $comments = Comment::query()->when(! $isAdmin, fn ($q) => $q->whereHasMorph(
            'commentable',
            [Post::class, Book::class],
            fn ($parent) => $parent->where('user_id', $user->id)
        ));

        // Never share an admin's cached payload with an author (or another author).
        $cacheKey = $isAdmin ? 'dashboard.stats.admin' : 'dashboard.stats.author.'.$user->id;
        $stats = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($posts, $books, $comments, $isAdmin, $user) {
            return [
                'posts' => (clone $posts)->count(),
                'published_posts' => (clone $posts)->where('status', 'published')->count(),
                'books' => (clone $books)->count(),
                'published_books' => (clone $books)->where('status', 'published')->count(),
                'users' => $isAdmin ? User::count() : null,
                'comments' => (clone $comments)->count(),
                'pending_comments' => (clone $comments)->where('is_approved', false)->count(),
                'messages' => $isAdmin ? ContactMessage::count() : null,
                'unread_messages' => $isAdmin ? ContactMessage::whereIn('status', ['new', 'unread'])->count() : null,
                'pending_posts' => (clone $posts)->whereIn('status', ['draft', 'scheduled'])->count(),
                'draft_books' => (clone $books)->where('status', '!=', 'published')->count(),
                'series' => Schema::hasTable('series')
                    ? ($isAdmin ? Series::count() : Series::where('user_id', $user->id)->count())
                    : 0,
                'alapcharita' => ($isAdmin && Schema::hasTable('status_updates')) ? StatusUpdate::count() : null,
                'photography' => ($isAdmin && Schema::hasTable('photographs')) ? Photograph::count() : null,
                'likes' => $isAdmin ? Like::count() : null,
                'bookmarks' => ($isAdmin && Schema::hasTable('bookmarks')) ? Bookmark::count() : null,
            ];
        });

        $clickStats = Cache::remember(
            $isAdmin ? 'dashboard.clicks.admin' : 'dashboard.clicks.author.'.$user->id,
            now()->addSeconds(60),
            function () use ($user, $isAdmin) {
                $base = BookLinkClick::query()
                    ->join('book_links', 'book_link_clicks.book_link_id', '=', 'book_links.id')
                    ->join('books', 'book_links.book_id', '=', 'books.id')
                    ->when(! $isAdmin, fn ($q) => $q->where('books.user_id', $user->id));

                $total = (clone $base)->count();
                $last7 = (clone $base)->where('book_link_clicks.created_at', '>=', now()->subDays(7))->count();

                $topBooks = (clone $base)
                    ->where('book_link_clicks.created_at', '>=', now()->subDays(30))
                    ->select('books.id', 'books.title', 'books.slug', DB::raw('COUNT(*) as clicks'))
                    ->groupBy('books.id', 'books.title', 'books.slug')
                    ->orderByDesc('clicks')
                    ->limit(5)
                    ->get()
                    ->map(fn ($row) => [
                        'id' => (int) $row->id,
                        'title' => (string) $row->title,
                        'slug' => (string) $row->slug,
                        'clicks' => (int) $row->clicks,
                    ])
                    ->all();

                return [
                    'total' => $total,
                    'last_7_days' => $last7,
                    'top_books' => $topBooks,
                ];
            }
        );

        $health = [
            'books_with_cover' => (clone $books)->whereNotNull('cover')->where('cover', '!=', '')->count(),
            'books_total' => (clone $books)->count(),
            'posts_with_cover' => (clone $posts)->whereNotNull('cover')->where('cover', '!=', '')->count(),
            'posts_total' => (clone $posts)->count(),
            'photography_enabled' => $isAdmin ? (Setting::get('photography_enabled', '0') === '1') : null,
            'facebook_card_enabled' => $isAdmin ? (bool) (Setting::get('facebook_card')['enabled'] ?? true) : null,
        ];

        $recent = [
            'posts' => $posts->latest('id')->take(6)->get(['id', 'user_id', 'title', 'slug', 'status', 'created_at']),
            'books' => $books->latest('id')->take(6)->get(['id', 'user_id', 'title', 'slug', 'status', 'created_at']),
            'comments' => $comments->latest('id')->with('user:id,name')->take(6)
                ->get(['id', 'user_id', 'commentable_type', 'commentable_id', 'is_approved', 'created_at']),
            'messages' => $isAdmin
                ? ContactMessage::latest('id')->take(6)->get(['id', 'name', 'email', 'subject', 'status', 'created_at'])
                : [],
        ];

        $homepage = $isAdmin ? Cache::remember('dashboard.homepage', now()->addSeconds(60), function () {
            return [
                'banners_total' => HomeBanner::count(),
                'banners_active' => HomeBanner::where('is_active', true)->count(),
                'author' => [
                    'name' => Setting::get('home_author_name', ''),
                    'has_photo' => (bool) Setting::get('home_author_photo'),
                ],
            ];
        }) : null;

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
            'clickStats' => $clickStats,
            'health' => $health,
            'recent' => $recent,
            'homepage' => $homepage,
            'roleFlags' => [
                'is_admin' => $isAdmin,
                'is_author' => $user->isAuthor(),
                'can_manage_users' => $isAdmin,
            ],
        ]);
    }
}
