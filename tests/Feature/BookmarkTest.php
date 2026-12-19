<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_toggle_bookmarks_or_access_reading_list(): void
    {
        $post = Post::factory()->published()->create();

        $this->postJson(route('bookmarks.toggle'), [
            'type' => 'post',
            'id' => $post->id,
        ])->assertUnauthorized();

        $this->get(route('reading-list'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_toggle_post_and_book_bookmarks(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $book = Book::factory()->published()->create();

        // Bookmark post
        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'post', 'id' => $post->id])
            ->assertOk()
            ->assertJson(['bookmarked' => true, 'count' => 1]);

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $user->id,
            'bookmarkable_type' => Post::class,
            'bookmarkable_id' => $post->id,
        ]);

        // Unbookmark post
        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'post', 'id' => $post->id])
            ->assertOk()
            ->assertJson(['bookmarked' => false, 'count' => 0]);

        // Bookmark book
        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'book', 'id' => $book->id])
            ->assertOk()
            ->assertJson(['bookmarked' => true, 'count' => 1]);
    }

    public function test_draft_posts_and_books_cannot_be_bookmarked(): void
    {
        $user = User::factory()->create();
        $draftPost = Post::factory()->draft()->create();
        $draftBook = Book::factory()->draft()->create();

        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'post', 'id' => $draftPost->id])
            ->assertNotFound();

        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'book', 'id' => $draftBook->id])
            ->assertNotFound();
    }

    public function test_post_and_book_show_pages_include_bookmarked_by_me_state(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $book = Book::factory()->published()->create();

        $post->bookmarks()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.bookmarked_by_me', true)
            );

        $this->actingAs($user)
            ->get(route('books.show', $book->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Books/Show')
                ->where('book.bookmarked_by_me', false)
            );
    }

    public function test_reading_list_shows_saved_published_items_and_excludes_drafts(): void
    {
        $user = User::factory()->create();
        $publishedPost = Post::factory()->published()->create(['title' => 'Saved Essay']);
        $draftPost = Post::factory()->draft()->create(['title' => 'Unpublished Essay']);
        $publishedBook = Book::factory()->published()->create(['title' => 'Saved Book']);

        $publishedPost->bookmarks()->create(['user_id' => $user->id]);
        $draftPost->bookmarks()->create(['user_id' => $user->id]);
        $publishedBook->bookmarks()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('reading-list'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ReadingList')
                ->has('posts', 1)
                ->where('posts.0.title', 'Saved Essay')
                ->has('books', 1)
                ->where('books.0.title', 'Saved Book')
            );
    }

    public function test_future_scheduled_book_is_excluded_from_reading_list_and_cannot_be_toggled(): void
    {
        $user = User::factory()->create();
        $futureBook = Book::factory()->create([
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($user)
            ->postJson(route('bookmarks.toggle'), ['type' => 'book', 'id' => $futureBook->id])
            ->assertNotFound();

        $futureBook->bookmarks()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('reading-list'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ReadingList')
                ->has('books', 0)
            );
    }

    public function test_inactive_users_cannot_toggle_bookmarks_or_view_reading_list(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);
        $post = Post::factory()->published()->create();

        $this->actingAs($inactive)
            ->postJson(route('bookmarks.toggle'), ['type' => 'post', 'id' => $post->id])
            ->assertForbidden();

        $this->actingAs($inactive)
            ->get(route('reading-list'))
            ->assertForbidden();
    }

    public function test_deleting_a_post_or_book_cleans_up_its_bookmarks(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $book = Book::factory()->published()->create();

        $post->bookmarks()->create(['user_id' => $user->id]);
        $book->bookmarks()->create(['user_id' => $user->id]);

        $post->delete();
        $book->delete();

        $this->assertDatabaseCount('bookmarks', 0);
    }
}
