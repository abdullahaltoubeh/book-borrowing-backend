<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A violated business rule (e.g. insufficient stock, invalid status transition).
 * Rendered as { success: false, message, errors, code } with the given HTTP status.
 */
class BusinessException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly int $status = 422,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }
}
