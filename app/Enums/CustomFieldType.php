<?php

namespace App\Enums;

enum CustomFieldType: string
{
    case TEXT = 'text';
    case NUMBER = 'number';
    case DROPDOWN = 'dropdown';
    case CHECKBOX = 'checkbox';
    case DATE = 'date';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::TEXT => __('Text'),
            self::NUMBER => __('Number'),
            self::DROPDOWN => __('Dropdown'),
            self::CHECKBOX => __('Checkbox'),
            self::DATE => __('Date'),
        };
    }
}
