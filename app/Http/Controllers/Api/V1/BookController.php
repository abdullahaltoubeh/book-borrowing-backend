<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BookIndexRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Catalog browsing, search and filtering for borrowers and the owner.
 */
class BookController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    public function index(BookIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $books = Book::query()
            ->with('category')
            ->withFavoriteFlag($request->user())
            ->search($filters['search'] ?? null)
            ->when($filters['author'] ?? null, fn ($q, string $author) => $q->where('author', 'like', "%{$author}%"))
            ->when($filters['category_id'] ?? null, fn ($q, int $categoryId) => $q->where('category_id', $categoryId))
            ->when($request->boolean('available_only'), fn ($q) => $q->inStock())
            ->tap(fn ($q) => match ($filters['sort'] ?? 'latest') {
                'title' => $q->orderBy('title'),
                'price_asc' => $q->orderBy('price'),
                'price_desc' => $q->orderByDesc('price'),
                default => $q->latest('id'),
            })
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();

        return ApiResponse::success(BookResource::collection($books));
    }

    public function show(Request $request, Book $book): JsonResponse
    {
        $book = Book::query()
            ->with('category')
            ->withFavoriteFlag($request->user())
            ->findOrFail($book->id);

        return ApiResponse::success(BookResource::make($book));
    }
}
