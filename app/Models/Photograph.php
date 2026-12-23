<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Photograph extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'caption',
        'image',
        'location',
        'taken_at',
        'is_featured',
        'status',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'is_featured' => 'boolean',
        'taken_at' => 'date',
    ];

    protected $appends = ['image_url'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function getImageUrlAttribute(): ?string
    {
        return storage_url($this->image);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeGalleryOrder($query)
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('id');
    }
}
