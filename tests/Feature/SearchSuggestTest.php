<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Post;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchSuggestTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_or_empty_query_returns_empty_suggestions(): void
    {
        Post::factory()->published()->create(['title' => 'River Song']);

        $this->getJson(route('search.suggest', ['q' => 'R']))
            ->assertOk()
            ->assertExactJson([
                'posts' => [],
                'books' => [],
                'series' => [],
            ]);
    }

    public function test_suggest_returns_matching_published_posts_books_and_series_excluding_drafts(): void
    {
        $author = $this->authorUser();

        Post::factory()->published()->create(['user_id' => $author->id, 'title' => 'Padma River Essay']);
        Post::factory()->draft()->create(['user_id' => $author->id, 'title' => 'Padma Draft Essay']);

        Book::factory()->published()->create(['user_id' => $author->id, 'title' => 'Padma Novel']);
        Book::factory()->draft()->create(['user_id' => $author->id, 'title' => 'Padma Draft Book']);

        Series::create([
            'user_id' => $author->id,
            'title' => 'Padma Chronicles',
            'slug' => 'padma-chronicles',
            'status' => 'published',
        ]);
        Series::create([
            'user_id' => $author->id,
            'title' => 'Padma Draft Series',
            'slug' => 'padma-draft-series',
            'status' => 'draft',
        ]);

        $this->getJson(route('search.suggest', ['q' => 'Padma']))
            ->assertOk()
            ->assertJsonCount(1, 'posts')
            ->assertJsonPath('posts.0.title', 'Padma River Essay')
            ->assertJsonCount(1, 'books')
            ->assertJsonPath('books.0.title', 'Padma Novel')
            ->assertJsonCount(1, 'series')
            ->assertJsonPath('series.0.title', 'Padma Chronicles');
    }

    public function test_suggest_escapes_like_wildcards(): void
    {
        Post::factory()->published()->create(['title' => 'Normal Story']);

        $this->getJson(route('search.suggest', ['q' => '%%']))
            ->assertOk()
            ->assertJsonCount(0, 'posts');
    }
}
