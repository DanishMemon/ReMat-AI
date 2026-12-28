<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('material_match_feedback')]
#[Fillable([
    'material_match_id',
    'user_id',
    'feedback',
    'comment',
])]
class MaterialMatchFeedback extends Model
{
    public const UPDATED_AT = null;

    public function materialMatch(): BelongsTo
    {
        return $this->belongsTo(MaterialMatch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
