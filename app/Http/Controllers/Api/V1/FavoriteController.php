<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Borrower's favorite books. Adding is idempotent: the (user_id, book_id)
 * unique constraint plus syncWithoutDetaching prevent duplicates.
 */
class FavoriteController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    public function index(Request $request): JsonResponse
    {
        $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:50']]);

        $books = $request->user()->favoriteBooks()
            ->with('category')
            ->orderByPivot('created_at', 'desc')
            ->paginate($request->integer('per_page', self::DEFAULT_PER_PAGE))
            ->withQueryString();

        $books->getCollection()->each(fn (Book $book) => $book->setAttribute('is_favorite', true));

        return ApiResponse::success(BookResource::collection($books));
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        $request->user()->favoriteBooks()->syncWithoutDetaching([$book->id]);

        return ApiResponse::success(
            BookResource::make($book->load('category')->setAttribute('is_favorite', true)),
            __('messages.favorite.added'),
        );
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        $request->user()->favoriteBooks()->detach($book->id);

        return ApiResponse::success(null, __('messages.favorite.removed'));
    }
}
