<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class StoreSection extends Model
{
    use SoftDeletes;

    protected $fillable = ['store_id', 'name', 'position'];

    protected $casts = ['position' => 'integer'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(StoreProduct::class);
    }

    public static function addTo(Store $store, string $name): self
    {
        return $store->sections()->create([
            'name' => trim($name),
            'position' => (int) $store->sections()->max('position') + 1,
        ]);
    }

    public function rename(string $name): void
    {
        $this->update(['name' => trim($name)]);
    }

    public function moveUp(): void
    {
        $this->swapWith($this->neighbours()->where('position', '<', $this->getAttribute('position'))->orderByDesc('position')->first());
    }

    public function remove(): void
    {
        DB::transaction(function (): void {
            $this->products()->update(['store_section_id' => null]);
            $this->delete();
        });
    }

    private function neighbours(): HasMany
    {
        return $this->store->hasMany(self::class);
    }

    private function swapWith(?self $other): void
    {
        if ($other === null) {
            return;
        }

        DB::transaction(function () use ($other): void {
            $position = $this->getAttribute('position');
            $this->update(['position' => $other->getAttribute('position')]);
            $other->update(['position' => $position]);
        });
    }
}
