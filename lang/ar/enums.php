<?php

return [
    'user_role' => [
        'admin' => 'صاحب المكتبة',
        'borrower' => 'مستعير',
    ],
    'order_status' => [
        'preparing' => 'قيد التحضير',
        'sent' => 'تم الإرسال',
        'received' => 'مستلمة',
    ],
    'payment_status' => [
        'unpaid' => 'غير مدفوع',
        'paid' => 'مدفوع',
    ],
    'payment_method' => [
        'cash_on_delivery' => 'الدفع عند الاستلام',
        'bank_transfer' => 'حوالة بنكية',
        'e_wallet' => 'محفظة إلكترونية',
    ],
    'reminder_type' => [
        'due_soon' => 'اقتراب موعد الإرجاع',
        'due_today' => 'موعد الإرجاع اليوم',
        'overdue' => 'تجاوز موعد الإرجاع',
    ],
];
