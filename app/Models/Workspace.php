<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Workspace extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'owner_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'owner_id' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function boards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    public function members(): Collection
    {
        $this->loadMissing(['owner', 'users']);

        $members = collect();
        if ($this->owner !== null) {
            $members->push($this->owner);
        }

        return $members
            ->concat($this->users)
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function userRole(User $user): ?string
    {
        if ($this->owner_id === $user->id) {
            return WorkspaceRole::ADMIN->value;
        }

        $member = $this->users()->where('user_id', $user->id)->first();

        return $member?->pivot?->role;
    }
}
