<?php

namespace App\Models;

use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory;

    protected $fillable = ['name', 'code', 'order'];

    public function aspects(): HasMany
    {
        return $this->hasMany(Aspect::class)->ordered();
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('order');
    }
}
