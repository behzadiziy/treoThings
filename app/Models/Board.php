<?php

namespace App\Models;

use App\Enums\BoardTheme;
use App\Enums\BoardVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;

class Board extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'theme',
        'visibility',
        'public_token',
        'is_starred',
        'is_template',
        'description',
        'owner_id',
        'workspace_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'owner_id' => 'integer',
        'workspace_id' => 'integer',
        'is_starred' => 'boolean',
        'is_template' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'board_user')
            ->withPivot('permission')
            ->withTimestamps();
    }

    public function columns(): HasMany
    {
        return $this->hasMany(Column::class);
    }

    public function cards(): HasManyThrough
    {
        return $this->hasManyThrough(Card::class, Column::class);
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }

    public function customFields(): HasMany
    {
        return $this->hasMany(CustomField::class)->orderBy('order')->orderBy('id');
    }

    public function automations(): HasMany
    {
        return $this->hasMany(BoardAutomation::class)->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(BoardActivity::class)->latest('id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(BoardInvitation::class)->latest('id');
    }

    public function members(): Collection
    {
        $this->loadMissing(['user', 'users', 'workspace.owner', 'workspace.users']);

        $members = collect();
        if ($this->user !== null) {
            $members->push($this->user);
        }

        $members = $members->concat($this->users);

        if (in_array($this->visibility, [BoardVisibility::WORKSPACE->value, BoardVisibility::PUBLIC->value], true)
            && $this->workspace !== null) {
            $members = $members->concat($this->workspace->members());
        }

        return $members
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function themeEnum(): BoardTheme
    {
        return BoardTheme::tryFrom($this->theme ?? 'slate') ?? BoardTheme::SLATE;
    }

    public function visibilityEnum(): BoardVisibility
    {
        return BoardVisibility::tryFrom($this->visibility ?? 'private') ?? BoardVisibility::PRIVATE;
    }

    public function publicUrl(): ?string
    {
        if ($this->visibility !== BoardVisibility::PUBLIC->value || blank($this->public_token)) {
            return null;
        }

        return route('boards.public.show', $this->public_token);
    }
}
