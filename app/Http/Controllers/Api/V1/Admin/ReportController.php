<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportRequest;
use App\Services\ReportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Owner reports for a date range (?from=YYYY-MM-DD&to=YYYY-MM-DD).
 * Metric definitions are documented on ReportService.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function summary(ReportRequest $request): JsonResponse
    {
        return $this->respond($request, $this->reports->summary($request->from(), $request->to()));
    }

    public function borrowedBooks(ReportRequest $request): JsonResponse
    {
        return $this->respond($request, [
            'group_by' => $request->groupBy(),
            'series' => $this->reports->borrowedBooks($request->from(), $request->to(), $request->groupBy()),
        ]);
    }

    public function orders(ReportRequest $request): JsonResponse
    {
        return $this->respond($request, [
            'group_by' => $request->groupBy(),
            'series' => $this->reports->orders($request->from(), $request->to(), $request->groupBy()),
        ]);
    }

    public function topBooks(ReportRequest $request): JsonResponse
    {
        return $this->respond($request, [
            'books' => $this->reports->topBooks($request->from(), $request->to(), $request->limit()),
        ]);
    }

    public function payments(ReportRequest $request): JsonResponse
    {
        return $this->respond($request, $this->reports->paymentTotals($request->from(), $request->to()));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function respond(ReportRequest $request, array $data): JsonResponse
    {
        return ApiResponse::success(['period' => $request->period()] + $data);
    }
}
