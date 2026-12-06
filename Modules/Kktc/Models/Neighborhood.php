<?php

declare(strict_types=1);

namespace Modules\Kktc\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Location\Models\District;

/**
 * Mahalle. OpenClassify `neighborhoods` tablosunu oluşturuyor ama modelini tanımlamıyor.
 */
class Neighborhood extends Model
{
    use SoftDeletes;

    protected $table = 'neighborhoods';

    protected $fillable = ['name', 'district_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
