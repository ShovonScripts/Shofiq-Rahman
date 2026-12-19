<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookLink;
use App\Models\BookLinkClick;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_readers_cannot_access_purchase_analytics(): void
    {
        $this->get(route('dashboard.analytics'))
            ->assertRedirect(route('login'));

        $reader = User::factory()->create(['role' => 'user']);
        $this->actingAs($reader)
            ->get(route('dashboard.analytics'))
            ->assertForbidden();
    }

    public function test_author_sees_only_clicks_for_their_own_books(): void
    {
        $authorA = $this->authorUser();
        $authorB = $this->authorUser();

        $bookA = Book::factory()->published()->create(['user_id' => $authorA->id, 'title' => 'Author A Book']);
        $bookB = Book::factory()->published()->create(['user_id' => $authorB->id, 'title' => 'Author B Book']);

        $linkA = BookLink::create(['book_id' => $bookA->id, 'label' => 'Rokomari', 'url' => 'https://rokomari.com/a']);
        $linkB = BookLink::create(['book_id' => $bookB->id, 'label' => 'Wafilife', 'url' => 'https://wafilife.com/b']);

        BookLinkClick::create(['book_id' => $bookA->id, 'book_link_id' => $linkA->id, 'utm_source' => 'facebook']);
        BookLinkClick::create(['book_id' => $bookB->id, 'book_link_id' => $linkB->id, 'utm_source' => 'twitter']);
        BookLinkClick::create(['book_id' => $bookB->id, 'book_link_id' => $linkB->id, 'utm_source' => 'twitter']);

        $this->actingAs($authorA)
            ->get(route('dashboard.analytics'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Analytics/Index')
                ->where('summary.total_clicks', 1)
                ->where('summary.clicks_in_range', 1)
                ->where('summary.top_retailer', 'Rokomari')
                ->has('topBooks', 1)
                ->where('topBooks.0.title', 'Author A Book')
                ->has('topSources', 1)
                ->where('topSources.0.source', 'facebook')
            );
    }

    public function test_admin_sees_clicks_across_all_books_and_range_filter_works(): void
    {
        $admin = $this->adminUser();
        $author = $this->authorUser();

        $book = Book::factory()->published()->create(['user_id' => $author->id, 'title' => 'All Time Book']);
        $link = BookLink::create(['book_id' => $book->id, 'label' => 'Boibazar', 'url' => 'https://boibazar.com/1']);

        // Recent click
        BookLinkClick::create(['book_id' => $book->id, 'book_link_id' => $link->id]);

        // Old click (45 days ago)
        $oldClick = BookLinkClick::create(['book_id' => $book->id, 'book_link_id' => $link->id]);
        BookLinkClick::whereKey($oldClick->id)->update(['created_at' => now()->subDays(45)]);

        // 7d range should show 1 click in range, 2 total clicks
        $this->actingAs($admin)
            ->get(route('dashboard.analytics', ['range' => '7d']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Analytics/Index')
                ->where('range', '7d')
                ->where('summary.total_clicks', 2)
                ->where('summary.clicks_in_range', 1)
                ->has('dailySeries', 7)
            );

        // 'all' range should show 2 clicks in range
        $this->actingAs($admin)
            ->get(route('dashboard.analytics', ['range' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('range', 'all')
                ->where('summary.clicks_in_range', 2)
            );
    }
}
