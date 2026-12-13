<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardCustomFieldValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_id',
        'custom_field_id',
        'value',
    ];

    protected $casts = [
        'id' => 'integer',
        'card_id' => 'integer',
        'custom_field_id' => 'integer',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(CustomField::class, 'custom_field_id');
    }
}
