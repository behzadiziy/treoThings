<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'invited_by',
        'email',
        'token',
        'permission',
        'expires_at',
        'accepted_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'board_id' => 'integer',
        'invited_by' => 'integer',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isExpired() && ($this->email === null || ! $this->isAccepted());
    }

    public function inviteUrl(): string
    {
        return route('boards.invitations.show', $this->token);
    }
}
