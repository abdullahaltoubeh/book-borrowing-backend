<?php

namespace App\Enums;

/**
 * Shared helpers for backed enums whose labels live in lang/{locale}/enums.php.
 */
trait HasTranslatableLabel
{
    abstract protected static function translationGroup(): string;

    public function label(): string
    {
        return __('enums.'.static::translationGroup().'.'.$this->value);
    }

    /**
     * API representation: a stable machine value plus a label in the request locale.
     *
     * @return array{value: string, label: string}
     */
    public function toApiArray(): array
    {
        return ['value' => $this->value, 'label' => $this->label()];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
