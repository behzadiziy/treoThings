<?php

namespace App\Models;

use App\Enums\CardPriority;
use App\Enums\LabelColor;
use App\Models\Traits\Archivable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use League\CommonMark\CommonMarkConverter;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Card extends Model implements Sortable
{
    use HasFactory, SortableTrait, Archivable;

    public $sortable = [
        'order_column_name' => 'order',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'title',
        'notes',
        'owner_id',
        'column_id',
        'order',
        'archived_at',
        'is_done',
        'priority',
        'start_date',
        'due_date',
        'cover_type',
        'cover_value',
        'cover_size',
        'is_template',
    ];

    protected $casts = [
        'id' => 'integer',
        'owner_id' => 'integer',
        'column_id' => 'integer',
        'order' => 'integer',
        'is_done' => 'boolean',
        'start_date' => 'date',
        'due_date' => 'date',
        'is_template' => 'boolean',
    ];

    public function buildSortQuery(): Builder
    {
        return static::query()->where('column_id', $this->column_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'card_label')->withTimestamps();
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class)->orderBy('order')->orderBy('id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('order')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->latest('id');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'card_user')->withTimestamps()->orderBy('name');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'card_watchers')->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CardComment::class)->orderBy('created_at')->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(BoardActivity::class)->latest('id');
    }

    public function customFieldValues(): HasMany
    {
        return $this->hasMany(CardCustomFieldValue::class);
    }

    public function priorityEnum(): ?CardPriority
    {
        return $this->priority ? CardPriority::tryFrom($this->priority) : null;
    }

    public function coverColorEnum(): ?LabelColor
    {
        if ($this->cover_type !== 'color' || blank($this->cover_value)) {
            return null;
        }

        return LabelColor::tryFrom($this->cover_value);
    }

    public function coverAttachment(): ?CardAttachment
    {
        if ($this->cover_type !== 'image' || ! is_numeric($this->cover_value)) {
            return null;
        }

        $id = (int) $this->cover_value;

        return $this->relationLoaded('attachments')
            ? $this->attachments->firstWhere('id', $id)
            : $this->attachments()->whereKey($id)->first();
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->is_done
            && $this->due_date->isPast()
            && ! $this->due_date->isToday();
    }

    public function isDueToday(): bool
    {
        return $this->due_date !== null
            && ! $this->is_done
            && $this->due_date->isToday();
    }

    public function renderedNotes(): string
    {
        if (blank($this->notes)) {
            return '';
        }

        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return (string) $converter->convert($this->notes);
    }
}
