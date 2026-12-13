<?php

namespace App\Models;

use App\Events\BoardUpdated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'card_id',
        'user_id',
        'action',
        'description',
        'meta',
    ];

    protected $casts = [
        'id' => 'integer',
        'board_id' => 'integer',
        'card_id' => 'integer',
        'user_id' => 'integer',
        'meta' => 'array',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        Board $board,
        ?Card $card,
        ?User $actor,
        string $action,
        string $description,
        array $meta = []
    ): self {
        $activity = static::create([
            'board_id' => $board->id,
            'card_id' => $card?->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'description' => $description,
            'meta' => $meta ?: null,
        ]);

        $board->touch();
        event(new BoardUpdated($board->id, $action, $actor?->id));

        return $activity;
    }
}
