<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Ownership rules for borrowing orders.
 *
 * Role separation (admin vs borrower routes) is enforced by the "role"
 * middleware; this policy adds the per-record checks on top of it.
 * Foreign orders are denied as "not found" so their existence is not revealed.
 */
class OrderPolicy
{
    /**
     * Admins see every order; borrowers only their own.
     */
    public function view(User $user, Order $order): Response
    {
        return $user->isAdmin() || $this->owns($user, $order)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Only borrowers place orders (admins manage, they do not borrow).
     */
    public function create(User $user): bool
    {
        return $user->isBorrower();
    }

    /**
     * The borrower may confirm receipt of their own order only.
     * Whether the transition itself is valid is decided by the status service.
     */
    public function confirmReceipt(User $user, Order $order): Response
    {
        return $this->owns($user, $order)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Changing order status or payment status is an admin operation.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }
}
