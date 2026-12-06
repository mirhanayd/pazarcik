<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Category\Models\Category;
use Modules\Kktc\Support\ItemCondition;
use Modules\Kktc\Support\KktcLocations;
use Modules\Report\Models\Report;

class MetaController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()->active()->ordered()->get(['id', 'name', 'slug', 'parent_id', 'icon']);
        $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');

        return response()->json([
            'brand' => config('kktc.brand'),
            'currencies' => config('kktc.currencies'),
            'default_currency' => config('kktc.currencies')[0] ?? 'TRY',
            'conditions' => ItemCondition::VALUES,
            'report_reasons' => Report::reasons(),
            'max_images' => (int) config('kktc.max_images'),
            'categories' => $categories->whereNull('parent_id')->values()->map(static fn (Category $category): array => [
                'id' => (int) $category->id,
                'slug' => (string) $category->slug,
                'name' => (string) $category->name,
                'icon_url' => $category->iconUrl(),
                'children' => collect($children->get($category->id, []))->map(static fn (Category $child): array => [
                    'id' => (int) $child->id,
                    'slug' => (string) $child->slug,
                    'name' => (string) $child->name,
                ])->values()->all(),
            ])->all(),
            'locations' => KktcLocations::tree(),
            'realtime' => filled(config('kktc.realtime.key')) ? [
                'key' => (string) config('kktc.realtime.key'),
                'host' => (string) config('kktc.realtime.host'),
                'port' => (int) config('kktc.realtime.port'),
                'scheme' => (string) config('kktc.realtime.scheme'),
            ] : null,
        ]);
    }
}
