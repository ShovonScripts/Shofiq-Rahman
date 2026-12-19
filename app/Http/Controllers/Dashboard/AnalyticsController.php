<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookLink;
use App\Models\BookLinkClick;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $range = (string) $request->query('range', '30d');
        if (! in_array($range, ['7d', '30d', '90d', 'all'], true)) {
            $range = '30d';
        }

        $since = match ($range) {
            '7d' => CarbonImmutable::now()->subDays(6)->startOfDay(),
            '30d' => CarbonImmutable::now()->subDays(29)->startOfDay(),
            '90d' => CarbonImmutable::now()->subDays(89)->startOfDay(),
            default => null,
        };

        $ownedBookIds = Book::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('user_id', $user->id))
            ->pluck('id');

        $baseClicks = BookLinkClick::query()
            ->whereIn('book_id', $ownedBookIds);

        $rangedClicks = (clone $baseClicks)
            ->when($since !== null, fn (Builder $q) => $q->where('created_at', '>=', $since));

        $totalClicks = (clone $baseClicks)->count();
        $clicksInRange = (clone $rangedClicks)->count();
        $activeBooksWithClicks = (clone $rangedClicks)->distinct('book_id')->count('book_id');

        // Top books by clicks in range
        $topBooksRaw = (clone $rangedClicks)
            ->selectRaw('book_id, COUNT(*) as clicks_count')
            ->whereNotNull('book_id')
            ->groupBy('book_id')
            ->orderByDesc('clicks_count')
            ->limit(10)
            ->get();

        $bookMap = Book::query()
            ->whereIn('id', $topBooksRaw->pluck('book_id'))
            ->get(['id', 'title', 'slug'])
            ->keyBy('id');

        $topBooks = $topBooksRaw->map(function ($row) use ($bookMap) {
            $book = $bookMap->get($row->book_id);

            return [
                'book_id' => (int) $row->book_id,
                'title' => $book->title ?? 'Deleted Book',
                'slug' => $book?->slug,
                'clicks_count' => (int) $row->clicks_count,
            ];
        })->values();

        // Top purchase links by clicks in range
        $topLinksRaw = (clone $rangedClicks)
            ->selectRaw('book_link_id, book_id, COUNT(*) as clicks_count')
            ->whereNotNull('book_link_id')
            ->groupBy('book_link_id', 'book_id')
            ->orderByDesc('clicks_count')
            ->limit(10)
            ->get();

        $linkMap = BookLink::query()
            ->with('book:id,title,slug')
            ->whereIn('id', $topLinksRaw->pluck('book_link_id'))
            ->get(['id', 'book_id', 'label', 'url'])
            ->keyBy('id');

        $topLinks = $topLinksRaw->map(function ($row) use ($linkMap) {
            $link = $linkMap->get($row->book_link_id);

            return [
                'link_id' => (int) $row->book_link_id,
                'label' => $link->label ?? 'Unknown Link',
                'book_title' => $link?->book->title ?? 'Deleted Book',
                'clicks_count' => (int) $row->clicks_count,
            ];
        })->values();

        $topRetailer = $topLinks->first()['label'] ?? null;

        // Top referrers / UTM sources in range
        $sourceRows = (clone $rangedClicks)
            ->get(['referer', 'utm_source']);

        $sourceCounts = [];
        foreach ($sourceRows as $row) {
            $source = trim((string) ($row->utm_source ?: ''));
            if ($source === '' && $row->referer) {
                $host = parse_url((string) $row->referer, PHP_URL_HOST);
                $source = $host ?: (string) $row->referer;
            }
            if ($source === '') {
                $source = 'Direct / Unknown';
            }
            $sourceCounts[$source] = ($sourceCounts[$source] ?? 0) + 1;
        }
        arsort($sourceCounts);
        $topSources = collect($sourceCounts)
            ->take(8)
            ->map(fn (int $count, string $source) => ['source' => $source, 'clicks_count' => $count])
            ->values();

        // Daily series for the last 14 days (or 7d if 7d selected)
        $seriesDays = $range === '7d' ? 7 : 14;
        $seriesStart = CarbonImmutable::now()->subDays($seriesDays - 1)->startOfDay();
        $recentClickDates = (clone $baseClicks)
            ->where('created_at', '>=', $seriesStart)
            ->get(['created_at'])
            ->countBy(fn ($c) => $c->created_at?->toDateString());

        $dailySeries = [];
        for ($i = 0; $i < $seriesDays; $i++) {
            $day = $seriesStart->addDays($i);
            $key = $day->toDateString();
            $dailySeries[] = [
                'date' => $key,
                'label' => $day->format('M d'),
                'count' => (int) ($recentClickDates[$key] ?? 0),
            ];
        }

        return Inertia::render('Dashboard/Analytics/Index', [
            'range' => $range,
            'summary' => [
                'total_clicks' => $totalClicks,
                'clicks_in_range' => $clicksInRange,
                'active_books_with_clicks' => $activeBooksWithClicks,
                'top_retailer' => $topRetailer,
            ],
            'dailySeries' => $dailySeries,
            'topBooks' => $topBooks,
            'topLinks' => $topLinks,
            'topSources' => $topSources,
        ]);
    }
}
