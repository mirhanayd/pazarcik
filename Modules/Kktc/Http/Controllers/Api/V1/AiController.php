<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\Kktc\Support\ItemCondition;
use Modules\Kktc\Support\ListingAssistant;

class AiController extends Controller
{
    public function __construct(private ListingAssistant $assistant) {}

    public function listingDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.(int) config('kktc.max_image_kb', 8192)],
            'hint' => ['nullable', 'string', 'max:300'],
        ]);

        $result = $this->assistant->draftFromImage($request->file('image'), $data['hint'] ?? null);

        return response()->json($result, $result['ok'] ? 200 : 503);
    }

    public function priceSuggestion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'category_id' => ['nullable', 'integer'],
            'condition' => ['nullable', Rule::in(ItemCondition::VALUES)],
        ]);

        return response()->json($this->assistant->suggestPrice(
            $data['title'],
            isset($data['category_id']) ? (int) $data['category_id'] : null,
            $data['condition'] ?? null,
        ));
    }
}
