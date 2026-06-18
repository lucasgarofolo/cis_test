<?php

namespace App\Models;

use App\Enums\AspectType;
use Database\Factories\AspectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aspect extends Model
{
    /** @use HasFactory<AspectFactory> */
    use HasFactory;

    protected $fillable = ['module_id', 'name', 'type', 'order', 'max_score'];

    /** @var array<string, string|class-string> */
    protected $casts = [
        'type' => AspectType::class,
        'max_score' => 'decimal:2',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function subItems(): HasMany
    {
        return $this->hasMany(SubItem::class)->ordered();
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('order');
    }

    public function isMedido(): bool
    {
        return $this->type === AspectType::Medido;
    }

    public function isJulgamento(): bool
    {
        return $this->type === AspectType::Julgamento;
    }
}
