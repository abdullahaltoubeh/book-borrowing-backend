<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['book_id', 'quantity', 'unit_price', 'return_date'])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'return_date' => 'date',
            'returned_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Includes soft-deleted books so order history never breaks.
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ReturnReminder::class);
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    protected function subtotal(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->unit_price * $this->quantity, 2));
    }

    /**
     * Whole days until the return date (negative when overdue).
     */
    protected function daysRemaining(): Attribute
    {
        return Attribute::get(
            fn () => (int) today()->diffInDays($this->return_date, false)
        );
    }

    /**
     * Items currently held by the borrower: order sent/received and not yet returned.
     */
    public function scopeCurrentlyBorrowed(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereHas('order', fn (Builder $o) => $o->whereIn('status', OrderStatus::borrowedStatuses()));
    }
}
