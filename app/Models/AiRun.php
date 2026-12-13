<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRun extends Model
{
    protected $fillable = [
        'user_id',
        'board_id',
        'feature',
        'provider',
        'model',
        'status',
        'input_summary',
        'output_json',
        'error_message',
        'duration_ms',
        'prompt_tokens',
        'completion_tokens',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'board_id' => 'integer',
        'output_json' => 'array',
        'duration_ms' => 'integer',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }
}
