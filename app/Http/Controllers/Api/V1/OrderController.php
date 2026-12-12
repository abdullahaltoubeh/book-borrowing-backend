<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\OrderIndexRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Borrower-side orders. Every query is scoped to the authenticated user.
 */
class OrderController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    /**
     * Current and past orders. "archived=1" returns the borrowing archive (received orders).
     */
    public function index(OrderIndexRequest $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with('items.book')
            ->withCount('items')
            ->when($request->validated('status'), fn ($q, string $status) => $q->where('status', $status))
            ->when($request->has('archived'), fn ($q) => $request->boolean('archived')
                ? $q->where('status', OrderStatus::Received)
                : $q->where('status', '!=', OrderStatus::Received))
            ->latest('id')
            ->paginate($request->validated('per_page') ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();

        return ApiResponse::success(OrderResource::collection($orders));
    }

    public function store(StoreOrderRequest $request, OrderService $orders): JsonResponse
    {
        $order = $orders->create($request->user(), $request->validated());

        return ApiResponse::success(
            OrderResource::make($order->loadDetails()),
            __('messages.order.created'),
            201,
        );
    }

    public function show(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return ApiResponse::success(OrderResource::make($order->loadDetails()));
    }

    public function confirmReceipt(Order $order, OrderStatusService $statuses): JsonResponse
    {
        Gate::authorize('confirmReceipt', $order);

        $order = $statuses->confirmReceipt($order);

        return ApiResponse::success(
            OrderResource::make($order->loadDetails()),
            __('messages.order.receipt_confirmed'),
        );
    }
}
