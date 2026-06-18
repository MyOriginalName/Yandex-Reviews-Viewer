<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'organization_id',
        'author',
        'rating',
        'text',
        'date',
        'yandex_review_id',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'date' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
