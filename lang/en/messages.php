<?php

return [
    // Generic
    'success' => 'Operation completed successfully.',
    'created' => 'Created successfully.',
    'updated' => 'Updated successfully.',
    'deleted' => 'Deleted successfully.',
    'validation_failed' => 'The given data was invalid.',
    'unauthenticated' => 'You must be logged in.',
    'forbidden' => 'You are not authorized to perform this action.',
    'not_found' => 'The requested resource was not found.',
    'method_not_allowed' => 'The request method is not allowed.',
    'too_many_requests' => 'Too many attempts, please try again later.',
    'server_error' => 'An unexpected server error occurred.',

    'auth' => [
        'registered' => 'Account created successfully.',
        'logged_in' => 'Logged in successfully.',
        'logged_out' => 'Logged out successfully.',
        'invalid_credentials' => 'The phone number or password is incorrect.',
    ],

    'profile' => [
        'updated' => 'Profile updated successfully.',
        'password_updated' => 'Password changed successfully.',
    ],

    'category' => [
        'created' => 'Category created successfully.',
        'updated' => 'Category updated successfully.',
        'deleted' => 'Category deleted successfully.',
        'has_books' => 'A category that contains books cannot be deleted.',
    ],

    'book' => [
        'created' => 'Book created successfully.',
        'updated' => 'Book updated successfully.',
        'deleted' => 'Book deleted successfully.',
        'stock_updated' => 'Available quantity updated successfully.',
        'has_pending_orders' => 'A book that is part of orders in preparation cannot be deleted.',
    ],

    'order' => [
        'created' => 'Borrowing order submitted successfully.',
        'status_updated' => 'Order status updated successfully.',
        'payment_status_updated' => 'Payment status updated successfully.',
        'receipt_confirmed' => 'Order receipt confirmed.',
        'invalid_transition' => 'The order status cannot be changed from ":from" to ":to".',
        'insufficient_stock' => 'Insufficient stock for some books.',
        'insufficient_stock_item' => 'Only :available copies of ":title" are available, :requested requested.',
        'book_unavailable' => 'The book ":title" is currently unavailable.',
        'book_removed' => 'One of the requested books is no longer in the library.',
        'stock_already_deducted' => 'Stock for this order has already been deducted.',
        'payment_status_unchanged' => 'The payment status is already ":status".',
        'item_returned' => 'Book return recorded and stock restored.',
        'item_already_returned' => 'This book has already been returned.',
        'item_not_borrowed' => 'A return cannot be recorded before the order is sent.',
    ],

    'favorite' => [
        'added' => 'Book added to favorites.',
        'removed' => 'Book removed from favorites.',
    ],

    'notification' => [
        'marked_read' => 'Notification marked as read.',
        'all_marked_read' => 'All notifications marked as read.',
    ],
];
