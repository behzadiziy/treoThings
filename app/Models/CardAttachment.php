<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_id',
        'user_id',
        'type',
        'name',
        'path',
        'url',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'id' => 'integer',
        'card_id' => 'integer',
        'user_id' => 'integer',
        'size' => 'integer',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        return $this->type === 'file' && str_starts_with((string) $this->mime_type, 'image/');
    }

    public function serveUrl(): string
    {
        return $this->type === 'link'
            ? (string) $this->url
            : route('attachments.show', $this);
    }
}
