<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case ADMIN = 'admin';
    case MEMBER = 'member';
    case OBSERVER = 'observer';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => __('Admin'),
            self::MEMBER => __('Member'),
            self::OBSERVER => __('Observer'),
        };
    }
}
