<?php

/**
 * Child process used by ConcurrentInventoryTest.
 *
 * Usage: php send_order.php {orderId} {startAtUnixMicrotime}
 *
 * Boots the application, waits until the shared start instant so that all
 * siblings hit the database at the same moment, tries to mark the order as
 * "sent" and prints "OK" or the business error code.
 */

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $orderId, $startAt] = $argv;

while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $app->make(OrderStatusService::class)->transition(Order::findOrFail((int) $orderId), OrderStatus::Sent);
    echo 'OK';
} catch (BusinessException $e) {
    echo $e->errorCode;
}
