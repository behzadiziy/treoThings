<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentReaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_comment_id',
        'user_id',
        'emoji',
    ];

    protected $casts = [
        'id' => 'integer',
        'card_comment_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(CardComment::class, 'card_comment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
