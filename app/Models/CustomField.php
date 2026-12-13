<?php

namespace App\Models;

use App\Enums\CustomFieldType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class CustomField extends Model implements Sortable
{
    use HasFactory, SortableTrait;

    public $sortable = [
        'order_column_name' => 'order',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'board_id',
        'name',
        'type',
        'options',
        'show_on_card',
        'order',
    ];

    protected $casts = [
        'id' => 'integer',
        'board_id' => 'integer',
        'options' => 'array',
        'show_on_card' => 'boolean',
        'order' => 'integer',
    ];

    public function buildSortQuery(): Builder
    {
        return static::query()->where('board_id', $this->board_id);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(CardCustomFieldValue::class);
    }

    public function typeEnum(): CustomFieldType
    {
        return CustomFieldType::tryFrom($this->type ?? 'text') ?? CustomFieldType::TEXT;
    }
}
