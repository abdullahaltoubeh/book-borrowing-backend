<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_permission_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = Order::factory()->for($owner)->create();

        $this->assertTrue($admin->can('view', $order));
        $this->assertTrue($owner->can('view', $order));
        $this->assertFalse($stranger->can('view', $order));

        $this->assertTrue($owner->can('create', Order::class));
        $this->assertFalse($admin->can('create', Order::class));

        $this->assertTrue($owner->can('confirmReceipt', $order));
        $this->assertFalse($stranger->can('confirmReceipt', $order));
        $this->assertFalse($admin->can('confirmReceipt', $order));

        $this->assertTrue($admin->can('manage', $order));
        $this->assertFalse($owner->can('manage', $order));
    }
}
