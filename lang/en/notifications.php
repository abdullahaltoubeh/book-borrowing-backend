<?php

return [
    'new_order' => [
        'title' => 'New borrowing order',
        'body' => ':name submitted a new borrowing order :order_number with :count book(s).',
    ],
    'order_status_changed' => [
        'title' => 'Order status updated',
        'body' => 'Your order :order_number is now ":status".',
    ],
    'return_due_soon' => [
        'title' => 'Return date approaching',
        'body' => ':days day(s) left to return ":book". Return date: :date.',
    ],
    'return_due_today' => [
        'title' => 'Return date is today',
        'body' => 'Today is the return date for ":book".',
    ],
    'return_overdue' => [
        'title' => 'Return date passed',
        'body' => 'The book ":book" is :days day(s) overdue. Return date was :date.',
    ],
];
