<?php

namespace App\Models\Concerns;

use App\Models\House;
use App\Support\CurrentHouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isola os dados por casa de jogo:
 *  - todas as consultas só devolvem registos da casa activa;
 *  - os registos novos ficam automaticamente na casa activa.
 */
trait BelongsToHouse
{
    protected static function bootBelongsToHouse(): void
    {
        static::addGlobalScope('house', function (Builder $builder) {
            if ($houseId = CurrentHouse::id()) {
                $builder->where($builder->getModel()->getTable() . '.house_id', $houseId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->house_id) && ($houseId = CurrentHouse::id())) {
                $model->house_id = $houseId;
            }
        });
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }
}
