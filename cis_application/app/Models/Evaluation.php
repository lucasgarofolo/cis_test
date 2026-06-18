<?php

namespace App\Models;

use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    protected $fillable = ['simulation_id', 'sub_item_id', 'value', 'observation'];

    /** @var array<string, string> */
    protected $casts = [
        'value' => 'decimal:2',
    ];

    public function simulation(): BelongsTo
    {
        return $this->belongsTo(Simulation::class);
    }

    public function subItem(): BelongsTo
    {
        return $this->belongsTo(SubItem::class);
    }
}
