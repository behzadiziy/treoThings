<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\BoardVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Staudenmeir\LaravelMergedRelations\Eloquent\HasMergedRelationships;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasMergedRelationships;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_verified_at',
        'locale',
        'role_id',
        'job_title',
        'aliases',
        'is_active',
        'created_by',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role_id' => 'integer',
            'created_by' => 'integer',
            'aliases' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isSuperAdmin(): bool
    {
        if (! $this->role_id) {
            return false;
        }

        $this->loadMissing('role');

        return $this->role?->slug === 'super_admin';
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->is_active === false) {
            return false;
        }

        if (! $this->role_id) {
            return in_array($slug, [
                'users.view',
                'workspaces.create',
                'boards.create',
                'ai.use',
                'ai.voice_architect',
            ], true);
        }

        $this->loadMissing('role.permissions');

        if (! $this->role) {
            return false;
        }

        if ($this->role->slug === 'super_admin') {
            return true;
        }

        return $this->role->permissions->contains('slug', $slug);
    }

    public function allVoiceNames(): array
    {
        $names = [$this->name];

        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        foreach ($parts as $part) {
            if (mb_strlen($part) >= 2) {
                $names[] = $part;
            }
        }

        if (filled($this->email)) {
            $local = strstr($this->email, '@', true);
            if ($local !== false && $local !== '') {
                $names[] = $local;
            }
        }

        if (filled($this->job_title)) {
            $names[] = $this->job_title;
        }

        foreach ((array) ($this->aliases ?? []) as $alias) {
            if (filled($alias)) {
                $names[] = trim((string) $alias);
            }
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($v) => mb_strtolower(trim((string) $v)),
            $names,
        ))));
    }

    public function boards(): BelongsToMany
    {
        return $this->belongsToMany(Board::class, 'board_user')
            ->withPivot('permission')
            ->withTimestamps();
    }

    public function ownedBoards(): HasMany
    {
        return $this->hasMany(Board::class, 'owner_id');
    }

    public function friendsTo(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friends', 'user_id', 'friend_id')
            ->withPivot('is_accepted', 'accepted_at')
            ->withTimestamps();
    }

    public function friendsFrom(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friends', 'friend_id', 'user_id')
            ->withPivot('is_accepted', 'accepted_at')
            ->withTimestamps();
    }

    public function isFriendsWith(User $user)
    {
        return $this->friends->contains($user);
    }

    public function pendingFriendsTo()
    {
        return $this->friendsTo()->wherePivot('is_accepted', false);
    }

    public function pendingFriendsFrom()
    {
        return $this->friendsFrom()->wherePivot('is_accepted', false);
    }

    public function acceptedFriendsTo()
    {
        return $this->friendsTo()->wherePivot('is_accepted', true);
    }

    public function acceptedFriendsFrom()
    {
        return $this->friendsFrom()->wherePivot('is_accepted', true);
    }

    public function hasPendingFriendRequestFor(User $user)
    {
        return $this->pendingFriendsTo->contains($user);
    }

    public function friends()
    {
        return $this->mergedRelationWithModel(User::class, 'friends_view');
    }

    public function assignedCards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'card_user')->withTimestamps();
    }

    public function cardComments(): HasMany
    {
        return $this->hasMany(CardComment::class);
    }

    public function ownedWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function inboxItems(): HasMany
    {
        return $this->hasMany(InboxItem::class)->latest('id');
    }

    public function watchedCards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'card_watchers')->withTimestamps();
    }

    public function watchedColumns(): BelongsToMany
    {
        return $this->belongsToMany(Column::class, 'column_watchers')->withTimestamps();
    }

    public function accessibleBoards(): Collection
    {
        $workspaceIds = $this->ownedWorkspaces()->pluck('id')
            ->merge($this->workspaces()->pluck('workspaces.id'))
            ->unique()
            ->values();

        return Board::query()
            ->where(function ($q) use ($workspaceIds) {
                $q->where('owner_id', $this->id)
                    ->orWhereHas('users', fn ($uq) => $uq->where('users.id', $this->id));

                if ($workspaceIds->isNotEmpty()) {
                    $q->orWhere(function ($wq) use ($workspaceIds) {
                        $wq->whereIn('workspace_id', $workspaceIds)
                            ->whereIn('visibility', [
                                BoardVisibility::WORKSPACE->value,
                                BoardVisibility::PUBLIC->value,
                            ]);
                    });
                }
            })
            ->latest('updated_at')
            ->get()
            ->unique('id')
            ->values();
    }
}
