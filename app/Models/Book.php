<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['category_id', 'title', 'author', 'description', 'quantity', 'price', 'cover_image'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    protected function isAvailable(): Attribute
    {
        return Attribute::get(fn () => $this->quantity > 0);
    }

    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null
        );
    }

    /**
     * Search by book title, author name or category name (Arabic or English).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhereHas('category', fn (Builder $c) => $c->search($term));
        });
    }

    /**
     * True while the book is part of an order the owner has not shipped yet;
     * deleting it then would leave that order impossible to fulfil.
     */
    public function hasOrdersInPreparation(): bool
    {
        return $this->orderItems()
            ->whereHas('order', fn (Builder $o) => $o->where('status', OrderStatus::Preparing))
            ->exists();
    }

    /**
     * Adds a boolean "is_favorite" column for the given user (one EXISTS subquery,
     * no N+1). Admins do not have favorites, so nothing is added for them.
     */
    public function scopeWithFavoriteFlag(Builder $query, ?User $user): Builder
    {
        if (! $user?->isBorrower()) {
            return $query;
        }

        return $query->withExists([
            'favoritedBy as is_favorite' => fn (Builder $q) => $q->whereKey($user->id),
        ]);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }
}
