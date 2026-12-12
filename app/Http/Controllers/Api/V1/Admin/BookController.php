<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BookRequest;
use App\Http\Requests\Catalog\UpdateStockRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books) {}

    public function store(BookRequest $request): JsonResponse
    {
        $book = $this->books->create($request->validated());

        return ApiResponse::success(BookResource::make($book->load('category')), __('messages.book.created'), 201);
    }

    public function update(BookRequest $request, Book $book): JsonResponse
    {
        $book = $this->books->update($book, $request->validated());

        return ApiResponse::success(BookResource::make($book->load('category')), __('messages.book.updated'));
    }

    public function updateStock(UpdateStockRequest $request, Book $book): JsonResponse
    {
        $book->update(['quantity' => $request->validated('quantity')]);

        return ApiResponse::success(BookResource::make($book->load('category')), __('messages.book.stock_updated'));
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->books->delete($book);

        return ApiResponse::success(null, __('messages.book.deleted'));
    }
}
