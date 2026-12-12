<?php

namespace App\Http\Requests\Reports;

use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Shared report parameters. Defaults: the last 30 days, grouped by day.
 */
class ReportRequest extends FormRequest
{
    private const DEFAULT_DAYS = 30;

    private const MAX_RANGE_DAYS = 3660;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'group_by' => ['sometimes', Rule::in([ReportService::GROUP_BY_DAY, ReportService::GROUP_BY_MONTH])],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            if ($validator->errors()->isEmpty() && $this->from()->diffInDays($this->to()) > self::MAX_RANGE_DAYS) {
                $validator->errors()->add('to', __('validation.before_or_equal', [
                    'attribute' => __('validation.attributes.to'),
                    'date' => $this->from()->addDays(self::MAX_RANGE_DAYS)->toDateString(),
                ]));
            }
        }];
    }

    public function from(): Carbon
    {
        return $this->filled('from')
            ? Carbon::createFromFormat('Y-m-d', $this->input('from'))->startOfDay()
            : $this->to()->subDays(self::DEFAULT_DAYS - 1);
    }

    public function to(): Carbon
    {
        return $this->filled('to')
            ? Carbon::createFromFormat('Y-m-d', $this->input('to'))->startOfDay()
            : today();
    }

    public function groupBy(): string
    {
        return $this->input('group_by', ReportService::GROUP_BY_DAY);
    }

    public function limit(): int
    {
        return $this->integer('limit', 10);
    }

    /**
     * @return array{from: string, to: string}
     */
    public function period(): array
    {
        return ['from' => $this->from()->toDateString(), 'to' => $this->to()->toDateString()];
    }
}
