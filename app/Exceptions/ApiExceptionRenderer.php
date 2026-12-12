<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Converts every exception thrown inside /api/* into the unified error envelope.
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof BusinessException => ApiResponse::error($e->getMessage(), $e->status, $e->errors, $e->errorCode),

            $e instanceof ValidationException => ApiResponse::error(
                __('messages.validation_failed'), 422, $e->errors(), 'VALIDATION_ERROR'
            ),

            $e instanceof AuthenticationException => ApiResponse::error(
                __('messages.unauthenticated'), 401, [], 'UNAUTHENTICATED'
            ),

            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException,
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 403 => ApiResponse::error(
                __('messages.forbidden'), 403, [], 'FORBIDDEN'
            ),

            // Includes policies that deny with Response::denyAsNotFound(), so a borrower
            // cannot learn whether another user's order exists.
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException,
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 404 => ApiResponse::error(
                __('messages.not_found'), 404, [], 'NOT_FOUND'
            ),

            $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                __('messages.method_not_allowed'), 405, [], 'METHOD_NOT_ALLOWED'
            ),

            $e instanceof ThrottleRequestsException => ApiResponse::error(
                __('messages.too_many_requests'), 429, [], 'TOO_MANY_REQUESTS'
            )->withHeaders($e->getHeaders()),

            $e instanceof HttpExceptionInterface => ApiResponse::error(
                $e->getMessage() ?: __('messages.server_error'), $e->getStatusCode(), [], 'HTTP_ERROR'
            ),

            default => self::serverError($e),
        };
    }

    private static function serverError(Throwable $e): JsonResponse
    {
        $errors = config('app.debug')
            ? ['exception' => [get_class($e).': '.$e->getMessage()]]
            : [];

        return ApiResponse::error(__('messages.server_error'), 500, $errors, 'SERVER_ERROR');
    }
}
