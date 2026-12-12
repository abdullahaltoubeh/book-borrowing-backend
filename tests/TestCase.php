<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    protected function actingAsBorrower(?User $borrower = null): User
    {
        $borrower ??= User::factory()->borrower()->create();
        Sanctum::actingAs($borrower);

        return $borrower;
    }
}
