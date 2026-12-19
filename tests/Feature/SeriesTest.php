<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_crud_own_series_but_not_another_authors_series(): void
    {
        $authorA = $this->authorUser();
        $authorB = $this->authorUser();

        $this->actingAs($authorA)
            ->post(route('dashboard.series.store'), [
                'title' => 'Dhaka Chronicles',
                'description' => 'A multi-part essay series.',
                'status' => 'published',
            ])
            ->assertRedirect(route('dashboard.series.index'));

        $series = Series::firstOrFail();
        $this->assertSame($authorA->id, $series->user_id);
        $this->assertSame('dhaka-chronicles', $series->slug);

        // Author B cannot edit, update, or delete Author A's series
        $this->actingAs($authorB)
            ->get(route('dashboard.series.edit', $series))
            ->assertForbidden();

        $this->actingAs($authorB)
            ->put(route('dashboard.series.update', $series), [
                'title' => 'Hijacked',
                'status' => 'draft',
            ])
            ->assertForbidden();

        $this->actingAs($authorB)
            ->delete(route('dashboard.series.destroy', $series))
            ->assertForbidden();

        // Author A can update and delete
        $this->actingAs($authorA)
            ->put(route('dashboard.series.update', $series), [
                'title' => 'Dhaka Chronicles Updated',
                'status' => 'published',
            ])
            ->assertRedirect(route('dashboard.series.index'));

        $this->assertSame('Dhaka Chronicles Updated', $series->fresh()->title);
    }

    public function test_author_can_assign_post_to_own_series_but_not_foreign_series(): void
    {
        $authorA = $this->authorUser();
        $authorB = $this->authorUser();

        $seriesA = Series::create([
            'user_id' => $authorA->id,
            'title' => 'Series A',
            'slug' => 'series-a',
            'status' => 'published',
        ]);

        $seriesB = Series::create([
            'user_id' => $authorB->id,
            'title' => 'Series B',
            'slug' => 'series-b',
            'status' => 'published',
        ]);

        $post = Post::factory()->draft()->create(['user_id' => $authorA->id]);

        // Cannot assign to Author B's series
        $this->actingAs($authorA)
            ->put(route('dashboard.posts.update', $post), [
                'title' => $post->title,
                'body' => $post->body,
                'status' => 'draft',
                'series_id' => $seriesB->id,
                'series_order' => 1,
            ])
            ->assertForbidden();

        // Can assign to own series
        $this->actingAs($authorA)
            ->put(route('dashboard.posts.update', $post), [
                'title' => $post->title,
                'body' => $post->body,
                'status' => 'published',
                'series_id' => $seriesA->id,
                'series_order' => 2,
            ])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame($seriesA->id, $post->series_id);
        $this->assertSame(2, $post->series_order);
    }

    public function test_public_series_pages_and_post_chapter_navigation(): void
    {
        $author = $this->authorUser();

        $publishedSeries = Series::create([
            'user_id' => $author->id,
            'title' => 'Padma River Tales',
            'slug' => 'padma-river-tales',
            'status' => 'published',
        ]);

        $draftSeries = Series::create([
            'user_id' => $author->id,
            'title' => 'Secret Draft Series',
            'slug' => 'secret-draft-series',
            'status' => 'draft',
        ]);

        $part1 = Post::factory()->published()->create([
            'user_id' => $author->id,
            'series_id' => $publishedSeries->id,
            'series_order' => 1,
            'title' => 'Chapter One',
        ]);

        $draftMiddle = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'series_id' => $publishedSeries->id,
            'series_order' => 2,
            'title' => 'Unpublished Middle Chapter',
        ]);

        $part2 = Post::factory()->published()->create([
            'user_id' => $author->id,
            'series_id' => $publishedSeries->id,
            'series_order' => 3,
            'title' => 'Chapter Two',
        ]);

        // Public index only lists published series
        $this->get(route('series.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Series/Index')
                ->has('seriesList', 1)
                ->where('seriesList.0.title', 'Padma River Tales')
                ->where('seriesList.0.posts_count', 2)
            );

        // Draft series returns 404
        $this->get(route('series.show', $draftSeries->slug))
            ->assertNotFound();

        // Series show lists only published chapters in order
        $this->get(route('series.show', $publishedSeries->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Series/Show')
                ->has('series.chapters', 2)
                ->where('series.chapters.0.title', 'Chapter One')
                ->where('series.chapters.1.title', 'Chapter Two')
            );

        // PostShow includes prev/next navigation skipping drafts
        $this->get(route('posts.show', $part1->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.series.current_part', 1)
                ->where('post.series.total_parts', 2)
                ->where('post.series.prev', null)
                ->where('post.series.next.slug', $part2->slug)
            );

        $this->get(route('posts.show', $part2->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.series.current_part', 2)
                ->where('post.series.prev.slug', $part1->slug)
                ->where('post.series.next', null)
            );
    }
}
