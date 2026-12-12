<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return ApiResponse::success(CategoryResource::make($category), __('messages.category.created'), 201);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return ApiResponse::success(CategoryResource::make($category), __('messages.category.updated'));
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->hasBooks()) {
            throw new BusinessException(__('messages.category.has_books'), 'CATEGORY_HAS_BOOKS', 409);
        }

        $category->delete();

        return ApiResponse::success(null, __('messages.category.deleted'));
    }
}
