<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * Real concurrency: several OS processes try to send orders at the same instant.
 *
 * Data must be committed (not wrapped in a test transaction) so the child
 * processes can see it, hence DatabaseTruncation. Requires MySQL, because
 * SELECT ... FOR UPDATE is what serializes the competing transactions.
 */
class ConcurrentInventoryTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESSES = 5;

    /**
     * DatabaseTruncation only cleans up before a test; clean up afterwards too so
     * the committed rows do not leak into the transaction-based tests that follow.
     */
    protected function tearDown(): void
    {
        $this->truncateDatabaseTables();

        parent::tearDown();
    }

    public function test_simultaneous_requests_to_send_the_same_order_deduct_stock_once(): void
    {
        $book = Book::factory()->create(['quantity' => 10]);
        $order = OrderItem::factory()->for($book)->create(['quantity' => 3])->order;

        $results = $this->runConcurrently(array_fill(0, self::PROCESSES, $order->id));

        $this->assertSame(1, $this->occurrences($results, 'OK'), 'Exactly one request may send the order. Got: '.implode(',', $results));
        $this->assertSame(self::PROCESSES - 1, $this->occurrences($results, 'INVALID_STATUS_TRANSITION'));
        $this->assertSame(7, $book->fresh()->quantity);
    }

    public function test_simultaneous_orders_never_oversell_the_last_copies(): void
    {
        $book = Book::factory()->create(['quantity' => 2]);
        $orderIds = collect(range(1, self::PROCESSES))
            ->map(fn () => OrderItem::factory()->for($book)->create(['quantity' => 1])->order_id)
            ->all();

        $results = $this->runConcurrently($orderIds);

        $this->assertSame(2, $this->occurrences($results, 'OK'), 'Only two copies exist. Got: '.implode(',', $results));
        $this->assertSame(self::PROCESSES - 2, $this->occurrences($results, 'INSUFFICIENT_STOCK'));
        $this->assertSame(0, $book->fresh()->quantity);
        $this->assertSame(2, Order::whereNotNull('stock_deducted_at')->count());
    }

    /**
     * @param  list<int>  $orderIds  one child process per entry
     * @return list<string> each child's output
     */
    private function runConcurrently(array $orderIds): array
    {
        $script = base_path('tests/Support/send_order.php');
        $startAt = sprintf('%.6F', microtime(true) + 3);
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => config('database.default'),
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'CACHE_STORE' => 'array',
        ]);

        $processes = [];

        foreach ($orderIds as $orderId) {
            $process = proc_open(
                [PHP_BINARY, $script, (string) $orderId, $startAt],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                base_path(),
                $env,
            );
            $this->assertIsResource($process);
            $processes[] = [$process, $pipes];
        }

        return array_map(function (array $entry): string {
            [$process, $pipes] = $entry;
            $output = trim(stream_get_contents($pipes[1]));
            $errors = trim(stream_get_contents($pipes[2]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);

            return $output !== '' ? $output : 'ERROR: '.$errors;
        }, $processes);
    }

    /**
     * @param  list<string>  $results
     */
    private function occurrences(array $results, string $value): int
    {
        return count(array_keys($results, $value, true));
    }
}
