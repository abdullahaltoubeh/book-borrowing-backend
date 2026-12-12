<?php

return [
    'user_role' => [
        'admin' => 'Library owner',
        'borrower' => 'Borrower',
    ],
    'order_status' => [
        'preparing' => 'Preparing',
        'sent' => 'Sent',
        'received' => 'Received',
    ],
    'payment_status' => [
        'unpaid' => 'Unpaid',
        'paid' => 'Paid',
    ],
    'payment_method' => [
        'cash_on_delivery' => 'Cash on delivery',
        'bank_transfer' => 'Bank transfer',
        'e_wallet' => 'E-wallet',
    ],
    'reminder_type' => [
        'due_soon' => 'Return date approaching',
        'due_today' => 'Return date is today',
        'overdue' => 'Return date passed',
    ],
];
