<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Kktc\Support\PushNotifier;
use Modules\Listing\Models\Listing;
use Modules\Offer\Models\Offer;

class OfferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'box' => ['nullable', Rule::in(['received', 'sent'])],
            'status' => ['nullable', 'string'],
        ]);
        $userId = (int) $request->user()->getKey();

        $paginator = ($data['box'] ?? 'received') === 'sent'
            ? Offer::sentByBuyer($userId, 20)
            : Offer::receivedBySeller($userId, (string) ($data['status'] ?? 'all'), 20);

        $listings = Listing::summariesByIds(collect($paginator->items())->pluck('listing_id')->unique()->all())->keyBy('id');

        return response()->json([
            'data' => collect($paginator->items())->map(fn (Offer $offer): array => $this->payload($offer, $listings->get($offer->listing_id), $userId))->all(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, Listing $listing): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);
        $buyerId = (int) $request->user()->getKey();

        if ($listing->statusValue() !== 'active') {
            throw ValidationException::withMessages(['amount' => [__('kktc::api.listing_not_active')]]);
        }

        if ((int) $listing->user_id === $buyerId) {
            throw ValidationException::withMessages(['amount' => [__('kktc::api.own_listing')]]);
        }

        $offer = Offer::place(
            (int) $listing->getKey(),
            $buyerId,
            (int) $listing->user_id,
            (float) $data['amount'],
            (string) ($listing->currency ?: 'TRY'),
            $data['message'] ?? null,
        );

        PushNotifier::toUser((int) $listing->user_id, __('kktc::api.push_new_offer_title'), __('kktc::api.push_new_offer_body', [
            'amount' => $offer->amountLabel(),
            'title' => $listing->title,
        ]), ['type' => 'offer', 'listing_id' => (int) $listing->getKey()]);

        return response()->json(['data' => $this->payload($offer, $listing, $buyerId)], 201);
    }

    public function respond(Request $request, Offer $offer, string $action): JsonResponse
    {
        $userId = (int) $request->user()->getKey();

        abort_unless($offer->isPending(), 422);

        $allowed = $action === 'withdraw'
            ? $offer->belongsToBuyer($userId)
            : $offer->belongsToSeller($userId);

        abort_unless($allowed, 403);

        match ($action) {
            'accept' => $offer->accept(),
            'decline' => $offer->decline(),
            'withdraw' => $offer->withdraw(),
        };

        if ($action !== 'withdraw') {
            PushNotifier::toUser($offer->buyerId(), __('kktc::api.push_offer_'.$action.'_title'), $offer->amountLabel(), [
                'type' => 'offer',
                'listing_id' => $offer->listingId(),
            ]);
        }

        $listing = Listing::query()->find($offer->listingId());

        return response()->json(['data' => $this->payload($offer->refresh(), $listing, $userId)]);
    }

    private function payload(Offer $offer, ?Listing $listing, int $viewerId): array
    {
        return [
            'id' => (int) $offer->getKey(),
            'amount' => (float) $offer->amount,
            'currency' => (string) $offer->currency,
            'amount_label' => $offer->amountLabel(),
            'message' => $offer->message,
            'status' => (string) $offer->status,
            'is_mine' => (int) $offer->buyer_id === $viewerId,
            'listing' => $listing ? [
                'id' => (int) $listing->getKey(),
                'title' => (string) $listing->title,
                'cover_url' => $listing->primaryImageUrl('card', 'mobile'),
                'price' => $listing->price !== null ? (float) $listing->price : null,
                'currency' => (string) $listing->currency,
            ] : null,
            'created_at' => $offer->created_at?->toIso8601String(),
            'responded_at' => $offer->responded_at?->toIso8601String(),
        ];
    }
}
