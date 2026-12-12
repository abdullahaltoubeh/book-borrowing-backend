<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Renders a stored notification in the request language.
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $kind = $this->data['kind'] ?? $this->type;
        $params = $this->data['params'] ?? [];
        $placeholders = $this->translatablePlaceholders($params);

        return [
            'id' => $this->id,
            'kind' => $kind,
            'title' => __("notifications.{$kind}.title", $placeholders),
            'body' => __("notifications.{$kind}.body", $placeholders),
            'data' => $params,
            'is_read' => $this->read_at !== null,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Enum values are stored raw and shown as labels in the current language.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function translatablePlaceholders(array $params): array
    {
        if (isset($params['status'])) {
            $params['status'] = OrderStatus::tryFrom($params['status'])?->label() ?? $params['status'];
        }

        return $params;
    }
}
