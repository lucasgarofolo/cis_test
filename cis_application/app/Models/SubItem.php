<?php

namespace App\Models;

use Database\Factories\SubItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubItem extends Model
{
    /** @use HasFactory<SubItemFactory> */
    use HasFactory;

    protected $fillable = ['aspect_id', 'description', 'max_score', 'order'];

    /** @var array<string, string> */
    protected $casts = [
        'max_score' => 'decimal:2',
    ];

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(Aspect::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('order');
    }
}
