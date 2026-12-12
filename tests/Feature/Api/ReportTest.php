<?php

namespace Tests\Feature\Api;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Scenario used by most tests (period 2026-11-01 .. 2026-11-30):
 *  - A: created 11-02, sent 11-03, 2 copies of Book1 + 1 copy of Book2, paid 3000
 *  - B: created 11-10, still preparing, 4 copies of Book1 (requested, never borrowed)
 *  - C: created 10-28 (before period) but sent 11-05, 1 copy of Book2
 *  - D: created 12-05, sent 12-06 (after period), 5 copies of Book1
 */
class ReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PERIOD = ['from' => '2026-11-01', 'to' => '2026-11-30'];

    private Book $book1;

    private Book $book2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-12 10:00:00');
    }

    public function test_summary_distinguishes_requested_from_borrowed_copies(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.summary', self::PERIOD))
            ->assertOk()
            ->assertJsonPath('data.period', self::PERIOD)
            ->assertJsonPath('data.orders.total', 2)
            ->assertJsonPath('data.orders.by_status', ['preparing' => 1, 'sent' => 1, 'received' => 0])
            ->assertJsonPath('data.books.requested_copies', 7)
            ->assertJsonPath('data.books.borrowed_copies', 4)
            ->assertJsonPath('data.books.borrowed_titles', 2)
            ->assertJsonPath('data.payments.paid.count', 1)
            ->assertJsonPath('data.payments.unpaid.count', 1);
    }

    public function test_borrowed_books_report_counts_copies_by_send_date_with_gaps_filled(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $series = $this->getJson(route('v1.admin.reports.borrowed-books', self::PERIOD + ['group_by' => 'day']))
            ->assertOk()
            ->assertJsonPath('data.group_by', 'day')
            ->assertJsonCount(30, 'data.series')
            ->json('data.series');

        $byDay = collect($series)->keyBy('period');
        $this->assertSame(['period' => '2026-11-03', 'orders_count' => 1, 'copies' => 3], $byDay['2026-11-03']);
        $this->assertSame(1, $byDay['2026-11-05']['copies']);
        $this->assertSame(0, $byDay['2026-11-04']['copies']);
        $this->assertSame(4, collect($series)->sum('copies'));
    }

    public function test_borrowed_books_report_groups_by_month(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.borrowed-books', ['from' => '2026-10-01', 'to' => '2026-12-31', 'group_by' => 'month']))
            ->assertJsonPath('data.series', [
                ['period' => '2026-10', 'orders_count' => 0, 'copies' => 0],
                ['period' => '2026-11', 'orders_count' => 2, 'copies' => 4],
                ['period' => '2026-12', 'orders_count' => 1, 'copies' => 5],
            ]);
    }

    public function test_orders_report_counts_orders_by_creation_date(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.orders', ['from' => '2026-10-01', 'to' => '2026-12-31', 'group_by' => 'month']))
            ->assertJsonPath('data.series', [
                ['period' => '2026-10', 'orders_count' => 1, 'requested_copies' => 1],
                ['period' => '2026-11', 'orders_count' => 2, 'requested_copies' => 7],
                ['period' => '2026-12', 'orders_count' => 1, 'requested_copies' => 5],
            ]);
    }

    public function test_top_books_ranks_by_copies_actually_sent(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.top-books', self::PERIOD + ['limit' => 1]))
            ->assertJsonCount(1, 'data.books')
            ->assertJsonPath('data.books.0.book_id', $this->book1->id)
            ->assertJsonPath('data.books.0.borrowed_copies', 2);

        $this->getJson(route('v1.admin.reports.top-books', self::PERIOD))
            ->assertJsonPath('data.books.1.book_id', $this->book2->id)
            ->assertJsonPath('data.books.1.borrowed_copies', 2)
            ->assertJsonPath('data.books.1.orders_count', 2);
    }

    public function test_payments_report_splits_counts_and_amounts(): void
    {
        $this->seedScenario();
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.payments', self::PERIOD))
            ->assertJsonPath('data.by_status.paid', ['count' => 1, 'amount' => 3000])
            ->assertJsonPath('data.by_status.unpaid', ['count' => 1, 'amount' => 4000])
            ->assertJsonPath('data.by_method.bank_transfer.count', 1)
            ->assertJsonPath('data.by_method.cash_on_delivery.count', 1)
            ->assertJsonPath('data.by_method.e_wallet', ['count' => 0, 'amount' => 0]);
    }

    public function test_summary_shows_currently_borrowed_and_overdue_books(): void
    {
        $order = Order::factory()->sent()->create();
        OrderItem::factory()->for($order)->create(['quantity' => 2, 'return_date' => today()->subDay()]);
        OrderItem::factory()->for($order)->create(['quantity' => 1, 'return_date' => today()->addDay()]);
        OrderItem::factory()->for($order)->create(['quantity' => 3, 'returned_at' => now()]);
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.summary'))
            ->assertJsonPath('data.current.borrowed_copies', 3)
            ->assertJsonPath('data.current.overdue_items', 1);
    }

    public function test_reports_default_to_the_last_30_days(): void
    {
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.orders'))
            ->assertJsonPath('data.period', ['from' => '2026-11-13', 'to' => '2026-12-12'])
            ->assertJsonCount(30, 'data.series');
    }

    public function test_report_parameters_are_validated(): void
    {
        $this->actingAsAdmin();

        $this->getJson(route('v1.admin.reports.orders', ['from' => '2026-12-01', 'to' => '2026-11-01', 'group_by' => 'week']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to', 'group_by']);

        $this->getJson(route('v1.admin.reports.orders', ['from' => '2000-01-01', 'to' => '2026-01-01']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);
    }

    public function test_borrowers_cannot_see_reports(): void
    {
        $this->actingAsBorrower();

        $this->getJson(route('v1.admin.reports.summary'))->assertForbidden();
    }

    private function seedScenario(): void
    {
        $this->book1 = Book::factory()->create();
        $this->book2 = Book::factory()->create();

        $a = $this->order('2026-11-02 10:00', sentAt: '2026-11-03 12:00', total: 3000, paid: true, method: PaymentMethod::BankTransfer);
        OrderItem::factory()->for($a)->for($this->book1)->create(['quantity' => 2]);
        OrderItem::factory()->for($a)->for($this->book2)->create(['quantity' => 1]);

        $b = $this->order('2026-11-10 10:00', sentAt: null, total: 4000);
        OrderItem::factory()->for($b)->for($this->book1)->create(['quantity' => 4]);

        $c = $this->order('2026-10-28 10:00', sentAt: '2026-11-05 09:00', total: 1000);
        OrderItem::factory()->for($c)->for($this->book2)->create(['quantity' => 1]);

        $d = $this->order('2026-12-05 10:00', sentAt: '2026-12-06 09:00', total: 5000);
        OrderItem::factory()->for($d)->for($this->book1)->create(['quantity' => 5]);
    }

    private function order(string $createdAt, ?string $sentAt, float $total, bool $paid = false, PaymentMethod $method = PaymentMethod::CashOnDelivery): Order
    {
        $factory = $sentAt ? Order::factory()->sent() : Order::factory();

        return $factory->create([
            'created_at' => $createdAt,
            'sent_at' => $sentAt,
            'total_amount' => $total,
            'payment_method' => $method,
            'payment_status' => $paid ? PaymentStatus::Paid : PaymentStatus::Unpaid,
        ]);
    }
}
