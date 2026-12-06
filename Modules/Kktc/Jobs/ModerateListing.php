<?php

declare(strict_types=1);

namespace Modules\Kktc\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Kktc\Support\ListingAssistant;
use Modules\Listing\Models\Listing;

/**
 * Yeni ilanı kontrol eder. Sorun bulunmazsa ilan yayında kalır; şüpheliyse
 * "pending" durumuna alınıp admin kuyruğuna düşer. AI ilanı hiçbir zaman silmez.
 */
class ModerateListing implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $listingId) {}

    public function handle(ListingAssistant $assistant): void
    {
        $listing = Listing::query()->find($this->listingId);

        if (! $listing || $listing->statusValue() !== 'active') {
            return;
        }

        $result = $assistant->moderate($listing);

        $listing->forceFill([
            'moderation_status' => $result['flagged'] ? 'flagged' : 'approved',
            'moderation_flags' => $result['flags'],
            'status' => $result['flagged'] ? 'pending' : $listing->statusValue(),
        ])->saveQuietly();
    }
}
