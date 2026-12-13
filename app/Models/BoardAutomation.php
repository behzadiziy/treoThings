<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardAutomation extends Model
{
    use HasFactory;

    protected $fillable = [
        'board_id',
        'name',
        'trigger_type',
        'trigger_config',
        'action_type',
        'action_config',
        'is_active',
        'is_card_button',
        'runs_count',
    ];

    protected $casts = [
        'id' => 'integer',
        'board_id' => 'integer',
        'trigger_config' => 'array',
        'action_config' => 'array',
        'is_active' => 'boolean',
        'is_card_button' => 'boolean',
        'runs_count' => 'integer',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }
}
