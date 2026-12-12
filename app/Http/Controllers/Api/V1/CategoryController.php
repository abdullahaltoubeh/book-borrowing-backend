<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only category browsing for borrowers and the owner.
 * The list is small, so it is returned unpaginated.
 */
class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['sometimes', 'nullable', 'string', 'max:100']]);

        $categories = Category::query()
            ->search($request->query('search'))
            ->withCount('books')
            ->orderBy(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')
            ->get();

        return ApiResponse::success(CategoryResource::collection($categories));
    }

    public function show(Category $category): JsonResponse
    {
        return ApiResponse::success(CategoryResource::make($category->loadCount('books')));
    }
}
