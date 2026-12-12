<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Owner reports. Every figure is computed by an aggregate SQL query
 * (COUNT / SUM / GROUP BY); no order rows are loaded into PHP memory.
 *
 * Definitions (both dates inclusive, application timezone):
 *  - requested copies: SUM(order_items.quantity) of orders CREATED in the period, any status.
 *  - borrowed copies:  SUM(order_items.quantity) of orders SENT in the period (sent_at),
 *                      i.e. copies that actually left the shelf. Later returns still count.
 *  - orders:           orders CREATED in the period.
 *  - payments:         orders CREATED in the period, split by payment status / method.
 *
 * Period grouping uses MySQL DATE_FORMAT.
 */
class ReportService
{
    public const GROUP_BY_DAY = 'day';

    public const GROUP_BY_MONTH = 'month';

    /**
     * @return array<string, mixed>
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $orders = DB::table('orders')
            ->whereBetween('created_at', $this->bounds($from, $to))
            ->selectRaw('COUNT(*) AS total')
            ->tap(fn (Builder $q) => $this->addCountsPer($q, 'status', OrderStatus::values()))
            ->first();

        $requestedCopies = (int) $this->itemsOfOrders('created_at', $from, $to)->sum('order_items.quantity');

        $borrowed = $this->itemsOfOrders('sent_at', $from, $to)
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) AS copies, COUNT(DISTINCT order_items.book_id) AS titles')
            ->first();

        return [
            'orders' => [
                'total' => (int) $orders->total,
                'by_status' => $this->pluckCounts($orders, OrderStatus::cases()),
            ],
            'books' => [
                'requested_copies' => $requestedCopies,
                'borrowed_copies' => (int) $borrowed->copies,
                'borrowed_titles' => (int) $borrowed->titles,
            ],
            'payments' => $this->paymentTotals($from, $to)['by_status'],
            'current' => [
                'borrowed_copies' => (int) OrderItem::query()->currentlyBorrowed()->sum('quantity'),
                'overdue_items' => OrderItem::query()->currentlyBorrowed()->whereDate('return_date', '<', today())->count(),
            ],
        ];
    }

    /**
     * Copies that left the shelf per day/month (by sent_at), with empty periods filled with zeros.
     *
     * @return list<array{period: string, orders_count: int, copies: int}>
     */
    public function borrowedBooks(Carbon $from, Carbon $to, string $groupBy): array
    {
        $rows = $this->itemsOfOrders('sent_at', $from, $to)
            ->selectRaw($this->periodExpression('orders.sent_at', $groupBy).' AS period')
            ->selectRaw('COUNT(DISTINCT orders.id) AS orders_count, SUM(order_items.quantity) AS copies')
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        return $this->fillPeriods($from, $to, $groupBy, fn (string $period) => [
            'orders_count' => (int) ($rows[$period]->orders_count ?? 0),
            'copies' => (int) ($rows[$period]->copies ?? 0),
        ]);
    }

    /**
     * Orders created per day/month and the copies they requested.
     *
     * @return list<array{period: string, orders_count: int, requested_copies: int}>
     */
    public function orders(Carbon $from, Carbon $to, string $groupBy): array
    {
        $copiesPerOrder = DB::table('order_items')
            ->selectRaw('order_id, SUM(quantity) AS copies')
            ->groupBy('order_id');

        $rows = DB::table('orders')
            ->joinSub($copiesPerOrder, 'copies', 'copies.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', $this->bounds($from, $to))
            ->selectRaw($this->periodExpression('orders.created_at', $groupBy).' AS period')
            ->selectRaw('COUNT(*) AS orders_count, SUM(copies.copies) AS requested_copies')
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        return $this->fillPeriods($from, $to, $groupBy, fn (string $period) => [
            'orders_count' => (int) ($rows[$period]->orders_count ?? 0),
            'requested_copies' => (int) ($rows[$period]->requested_copies ?? 0),
        ]);
    }

    /**
     * Most borrowed books in the period (by copies sent). Includes deleted books.
     *
     * @return list<array{book_id: int, title: string, author: string, borrowed_copies: int, orders_count: int}>
     */
    public function topBooks(Carbon $from, Carbon $to, int $limit): array
    {
        return $this->itemsOfOrders('sent_at', $from, $to)
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->select('books.id AS book_id', 'books.title', 'books.author')
            ->selectRaw('SUM(order_items.quantity) AS borrowed_copies, COUNT(DISTINCT orders.id) AS orders_count')
            ->groupBy('books.id', 'books.title', 'books.author')
            ->orderByDesc('borrowed_copies')
            ->orderBy('books.id')
            ->limit($limit)
            ->get()
            ->map(fn (object $row) => [
                'book_id' => (int) $row->book_id,
                'title' => $row->title,
                'author' => $row->author,
                'borrowed_copies' => (int) $row->borrowed_copies,
                'orders_count' => (int) $row->orders_count,
            ])
            ->all();
    }

    /**
     * Order counts and amounts per payment status and per payment method.
     *
     * @return array{by_status: array<string, array{count: int, amount: float}>, by_method: array<string, array{count: int, amount: float}>}
     */
    public function paymentTotals(Carbon $from, Carbon $to): array
    {
        return [
            'by_status' => $this->amountsPer('payment_status', PaymentStatus::cases(), $from, $to),
            'by_method' => $this->amountsPer('payment_method', PaymentMethod::cases(), $from, $to),
        ];
    }

    /**
     * order_items joined with their order, restricted by an order date column.
     */
    private function itemsOfOrders(string $dateColumn, Carbon $from, Carbon $to): Builder
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween("orders.{$dateColumn}", $this->bounds($from, $to));
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return array<string, array{count: int, amount: float}>
     */
    private function amountsPer(string $column, array $cases, Carbon $from, Carbon $to): array
    {
        $rows = Order::query()->toBase()
            ->whereBetween('created_at', $this->bounds($from, $to))
            ->select($column)
            ->selectRaw('COUNT(*) AS orders_count, COALESCE(SUM(total_amount), 0) AS amount')
            ->groupBy($column)
            ->get()
            ->keyBy($column);

        $result = [];

        foreach ($cases as $case) {
            $result[$case->value] = [
                'count' => (int) ($rows[$case->value]->orders_count ?? 0),
                'amount' => round((float) ($rows[$case->value]->amount ?? 0), 2),
            ];
        }

        return $result;
    }

    /**
     * Adds one "SUM(column = value)" counter per value to a single-row query.
     *
     * @param  list<string>  $values  enum values (trusted, not user input)
     */
    private function addCountsPer(Builder $query, string $column, array $values): void
    {
        foreach ($values as $value) {
            $query->selectRaw("COALESCE(SUM({$column} = ?), 0) AS `count_{$value}`", [$value]);
        }
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return array<string, int>
     */
    private function pluckCounts(object $row, array $cases): array
    {
        $counts = [];

        foreach ($cases as $case) {
            $counts[$case->value] = (int) $row->{'count_'.$case->value};
        }

        return $counts;
    }

    private function periodExpression(string $column, string $groupBy): string
    {
        $format = $groupBy === self::GROUP_BY_MONTH ? '%Y-%m' : '%Y-%m-%d';

        return "DATE_FORMAT({$column}, '{$format}')";
    }

    /**
     * @param  callable(string): array<string, int>  $valuesFor
     * @return list<array<string, int|string>>
     */
    private function fillPeriods(Carbon $from, Carbon $to, string $groupBy, callable $valuesFor): array
    {
        $isMonthly = $groupBy === self::GROUP_BY_MONTH;
        $period = CarbonPeriod::create(
            $isMonthly ? $from->copy()->startOfMonth() : $from,
            $isMonthly ? '1 month' : '1 day',
            $isMonthly ? $to->copy()->startOfMonth() : $to,
        );

        $series = [];

        foreach ($period as $date) {
            $key = $date->format($isMonthly ? 'Y-m' : 'Y-m-d');
            $series[] = ['period' => $key] + $valuesFor($key);
        }

        return $series;
    }

    /**
     * @return array{string, string}
     */
    private function bounds(Carbon $from, Carbon $to): array
    {
        return [$from->copy()->startOfDay()->toDateTimeString(), $to->copy()->endOfDay()->toDateTimeString()];
    }
}
