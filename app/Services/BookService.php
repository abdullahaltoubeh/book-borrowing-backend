<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Book;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Book catalog management (owner side): persistence, cover images and deletion rules.
 */
class BookService
{
    private const COVER_DIRECTORY = 'covers';

    /**
     * @param  array<string, mixed>  $data  validated BookRequest input
     */
    public function create(array $data): Book
    {
        $book = new Book(Arr::except($data, 'cover_image'));
        $book->cover_image = $this->storeCover($data['cover_image'] ?? null);
        $book->save();

        return $book;
    }

    /**
     * @param  array<string, mixed>  $data  validated BookRequest input
     */
    public function update(Book $book, array $data): Book
    {
        $book->fill(Arr::except($data, 'cover_image'));

        if (array_key_exists('cover_image', $data)) {
            $this->deleteCover($book->cover_image);
            $book->cover_image = $this->storeCover($data['cover_image']);
        }

        $book->save();

        return $book;
    }

    /**
     * Soft delete: past orders keep pointing at the book.
     *
     * @throws BusinessException BOOK_HAS_PENDING_ORDERS
     */
    public function delete(Book $book): void
    {
        if ($book->hasOrdersInPreparation()) {
            throw new BusinessException(__('messages.book.has_pending_orders'), 'BOOK_HAS_PENDING_ORDERS', 409);
        }

        $book->delete();
    }

    private function storeCover(?UploadedFile $file): ?string
    {
        return $file?->store(self::COVER_DIRECTORY, 'public') ?: null;
    }

    private function deleteCover(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
