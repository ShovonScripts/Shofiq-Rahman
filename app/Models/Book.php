<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Book extends Model
{
    /** @use HasFactory<\Database\Factories\BookFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'subtitle',
        'description',
        'cover',
        'isbn',
        'language',
        'pages',
        'release_date',
        'status',
        'published_at',
        'meta_json',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'pages' => 'integer',
        'release_date' => 'date',
        'published_at' => 'datetime',
        'meta_json' => 'array',
        'status' => 'string',
    ];

    protected $appends = ['cover_url'];

    /* -----------------------------------------------------------------
     | Relationships
     |------------------------------------------------------------------ */

    /** ✍️ Author (owner) */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 🔗 Purchase links (no default order here; keep it neutral)
     *
     * @return HasMany<BookLink, $this>
     */
    public function purchaseLinks(): HasMany
    {
        return $this->hasMany(BookLink::class, 'book_id');
    }

    /** 🔁 Legacy alias ($book->links()) */
    public function links(): HasMany
    {
        return $this->purchaseLinks();
    }

    /** 🔗 Convenience: links ordered (sort_order → position → id) */
    public function linksOrdered(): HasMany
    {
        return $this->hasMany(BookLink::class, 'book_id')->ordered();
    }

    /** ⭐ Convenience: the primary link if one is marked */
    public function primaryLink(): HasOne
    {
        return $this->hasOne(BookLink::class, 'book_id')
            ->where('is_primary', true);
    }

    /** 📈 Link clicks (aggregated at book level) */
    public function clicks(): HasMany
    {
        // FK defaults to book_id (matches your schema)
        return $this->hasMany(BookLinkClick::class);
    }

    /** 🎭 Genres */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'book_genre');
    }

    /** 📚 Categories */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'book_category');
    }

    /** 💬 Comments (newest first via ->latest() on relation) */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** ❤️ Likes */
    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    /** 🔖 Bookmarks */
    public function bookmarks(): MorphMany
    {
        return $this->morphMany(Bookmark::class, 'bookmarkable');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    protected static function booted(): void
    {
        static::deleting(function (self $book): void {
            $book->bookmarks()->delete();
        });
    }

    /* -----------------------------------------------------------------
     | Accessors
     |------------------------------------------------------------------ */

    public function getCoverUrlAttribute(): ?string
    {
        return storage_url($this->cover);
    }

    /* -----------------------------------------------------------------
     | Scopes
     |------------------------------------------------------------------ */

    /** Only published & already visible */
    public function scopePublished($q)
    {
        return $q
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Recent first by creation time */
    public function scopeRecent($q)
    {
        return $q->orderByDesc('created_at');
    }

    /** Drafts only */
    public function scopeDraft($q)
    {
        return $q->where('status', 'draft');
    }
}
