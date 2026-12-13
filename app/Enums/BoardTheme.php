<?php

namespace App\Enums;

enum BoardTheme: string
{
    case SLATE = 'slate';
    case INDIGO = 'indigo';
    case SKY = 'sky';
    case EMERALD = 'emerald';
    case AMBER = 'amber';
    case ROSE = 'rose';
    case VIOLET = 'violet';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::SLATE => __('Slate'),
            self::INDIGO => __('Indigo'),
            self::SKY => __('Sky'),
            self::EMERALD => __('Emerald'),
            self::AMBER => __('Amber'),
            self::ROSE => __('Rose'),
            self::VIOLET => __('Violet'),
        };
    }

    public function canvasClasses(): string
    {
        return match ($this) {
            self::SLATE => 'bg-gradient-to-br from-slate-100 via-slate-50 to-gray-100 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950',
            self::INDIGO => 'bg-gradient-to-br from-indigo-50 via-slate-50 to-blue-50 dark:from-slate-950 dark:via-indigo-950/40 dark:to-slate-950',
            self::SKY => 'bg-gradient-to-br from-sky-50 via-cyan-50/50 to-slate-100 dark:from-slate-950 dark:via-sky-950/40 dark:to-slate-950',
            self::EMERALD => 'bg-gradient-to-br from-emerald-50 via-teal-50/50 to-slate-100 dark:from-slate-950 dark:via-emerald-950/40 dark:to-slate-950',
            self::AMBER => 'bg-gradient-to-br from-amber-50 via-orange-50/40 to-slate-100 dark:from-slate-950 dark:via-amber-950/30 dark:to-slate-950',
            self::ROSE => 'bg-gradient-to-br from-rose-50 via-pink-50/40 to-slate-100 dark:from-slate-950 dark:via-rose-950/35 dark:to-slate-950',
            self::VIOLET => 'bg-gradient-to-br from-violet-50 via-purple-50/40 to-slate-100 dark:from-slate-950 dark:via-violet-950/40 dark:to-slate-950',
        };
    }

    public function accentBarClasses(): string
    {
        return match ($this) {
            self::SLATE => 'bg-gradient-to-r from-slate-500 to-slate-700',
            self::INDIGO => 'bg-gradient-to-r from-indigo-500 to-blue-600',
            self::SKY => 'bg-gradient-to-r from-sky-400 to-cyan-600',
            self::EMERALD => 'bg-gradient-to-r from-emerald-400 to-teal-600',
            self::AMBER => 'bg-gradient-to-r from-amber-400 to-orange-500',
            self::ROSE => 'bg-gradient-to-r from-rose-500 to-pink-600',
            self::VIOLET => 'bg-gradient-to-r from-violet-500 to-purple-600',
        };
    }

    public function swatchClasses(): string
    {
        return match ($this) {
            self::SLATE => 'bg-slate-600',
            self::INDIGO => 'bg-indigo-600',
            self::SKY => 'bg-sky-500',
            self::EMERALD => 'bg-emerald-500',
            self::AMBER => 'bg-amber-500',
            self::ROSE => 'bg-rose-500',
            self::VIOLET => 'bg-violet-600',
        };
    }
}
