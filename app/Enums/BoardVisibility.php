<?php

namespace App\Enums;

enum BoardVisibility: string
{
    case PRIVATE = 'private';
    case WORKSPACE = 'workspace';
    case PUBLIC = 'public';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::PRIVATE => __('Private'),
            self::WORKSPACE => __('Workspace'),
            self::PUBLIC => __('Public (Read-only link)'),
        };
    }
}
