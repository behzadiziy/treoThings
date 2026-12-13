<?php

namespace App\Enums;

enum LabelColor: string
{
    case SLATE = 'slate';
    case RED = 'red';
    case ORANGE = 'orange';
    case AMBER = 'amber';
    case EMERALD = 'emerald';
    case SKY = 'sky';
    case INDIGO = 'indigo';
    case PURPLE = 'purple';
    case PINK = 'pink';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::SLATE => __('Slate'),
            self::RED => __('Red'),
            self::ORANGE => __('Orange'),
            self::AMBER => __('Amber'),
            self::EMERALD => __('Emerald'),
            self::SKY => __('Sky'),
            self::INDIGO => __('Indigo'),
            self::PURPLE => __('Purple'),
            self::PINK => __('Pink'),
        };
    }

    public function pillClasses(): string
    {
        return match ($this) {
            self::SLATE => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700',
            self::RED => 'bg-red-100 text-red-700 ring-1 ring-red-200 dark:bg-red-950/70 dark:text-red-300 dark:ring-red-800/70',
            self::ORANGE => 'bg-orange-100 text-orange-700 ring-1 ring-orange-200 dark:bg-orange-950/70 dark:text-orange-300 dark:ring-orange-800/70',
            self::AMBER => 'bg-amber-100 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-950/70 dark:text-amber-300 dark:ring-amber-800/70',
            self::EMERALD => 'bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-300 dark:ring-emerald-800/70',
            self::SKY => 'bg-sky-100 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-950/70 dark:text-sky-300 dark:ring-sky-800/70',
            self::INDIGO => 'bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200 dark:bg-indigo-950/70 dark:text-indigo-300 dark:ring-indigo-800/70',
            self::PURPLE => 'bg-purple-100 text-purple-700 ring-1 ring-purple-200 dark:bg-purple-950/70 dark:text-purple-300 dark:ring-purple-800/70',
            self::PINK => 'bg-pink-100 text-pink-700 ring-1 ring-pink-200 dark:bg-pink-950/70 dark:text-pink-300 dark:ring-pink-800/70',
        };
    }

    public function swatchClasses(): string
    {
        return match ($this) {
            self::SLATE => 'bg-slate-500',
            self::RED => 'bg-red-500',
            self::ORANGE => 'bg-orange-500',
            self::AMBER => 'bg-amber-500',
            self::EMERALD => 'bg-emerald-500',
            self::SKY => 'bg-sky-500',
            self::INDIGO => 'bg-indigo-500',
            self::PURPLE => 'bg-purple-500',
            self::PINK => 'bg-pink-500',
        };
    }
}
