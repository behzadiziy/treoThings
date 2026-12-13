<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Subtask extends Model implements Sortable
{
    use HasFactory, SortableTrait;

    public $sortable = [
        'order_column_name' => 'order',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'card_id',
        'checklist_id',
        'title',
        'is_completed',
        'order',
    ];

    protected $casts = [
        'id' => 'integer',
        'card_id' => 'integer',
        'checklist_id' => 'integer',
        'is_completed' => 'boolean',
        'order' => 'integer',
    ];

    public function buildSortQuery(): Builder
    {
        return $this->checklist_id !== null
            ? static::query()->where('checklist_id', $this->checklist_id)
            : static::query()->where('card_id', $this->card_id);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }
}
