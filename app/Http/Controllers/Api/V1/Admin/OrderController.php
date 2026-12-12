<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\OrderIndexRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Http\Requests\Orders\UpdatePaymentStatusRequest;
use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\InventoryService;
use App\Services\OrderStatusService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Owner-side order management: listing, search, filters, status, payment and returns.
 */
class OrderController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    public function __construct(private readonly OrderStatusService $statuses) {}

    public function index(OrderIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($q, string $status) => $q->where('payment_status', $status))
            ->when($filters['from'] ?? null, fn ($q, string $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, string $to) => $q->where('created_at', '<=', $to.' 23:59:59'))
            ->latest('id')
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();

        return ApiResponse::success(OrderResource::collection($orders));
    }

    public function show(Order $order): JsonResponse
    {
        return ApiResponse::success($this->detailed($order));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->statuses->transition($order, OrderStatus::from($request->validated('status')));

        return ApiResponse::success($this->detailed($order), __('messages.order.status_updated'));
    }

    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->statuses->updatePaymentStatus($order, PaymentStatus::from($request->validated('payment_status')));

        return ApiResponse::success($this->detailed($order), __('messages.order.payment_status_updated'));
    }

    /**
     * Records the return of one book of an order and restores its stock (approved decision D3).
     */
    public function returnItem(OrderItem $item, InventoryService $inventory): JsonResponse
    {
        $item = $inventory->returnItem($item);

        return ApiResponse::success(OrderItemResource::make($item->load('book')), __('messages.order.item_returned'));
    }

    private function detailed(Order $order): OrderResource
    {
        return OrderResource::make($order->loadDetails(withBorrower: true));
    }
}
