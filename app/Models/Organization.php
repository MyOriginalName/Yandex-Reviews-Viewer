<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'yandex_url',
        'yandex_sid',
        'average_rating',
        'total_ratings',
        'total_reviews',
        'parsing',
        'parsed_at',
    ];

    protected function casts(): array
    {
        return [
            'average_rating' => 'decimal:2',
            'total_ratings' => 'integer',
            'total_reviews' => 'integer',
            'parsing' => 'boolean',
            'parsed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
