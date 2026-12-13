<?php

namespace App\Models;

use App\Enums\LabelColor;
use App\Models\Traits\Archivable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Column extends Model implements Sortable
{
    use HasFactory, SortableTrait, Archivable;

    public $sortable = [
        'order_column_name' => 'order',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'title',
        'owner_id',
        'board_id',
        'order',
        'color',
        'wip_limit',
        'is_collapsed',
        'archived_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'owner_id' => 'integer',
        'board_id' => 'integer',
        'order' => 'integer',
        'wip_limit' => 'integer',
        'is_collapsed' => 'boolean',
    ];

    public function buildSortQuery(): Builder
    {
        return static::query()->where('board_id', $this->board_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'column_watchers')->withTimestamps();
    }

    public function colorEnum(): ?LabelColor
    {
        return $this->color ? LabelColor::tryFrom($this->color) : null;
    }

    public function isOverWipLimit(int $count): bool
    {
        return $this->wip_limit !== null && $this->wip_limit > 0 && $count > $this->wip_limit;
    }
}
