<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\Listing\Models\Listing;
use Modules\Report\Models\Report;
use Modules\User\App\Models\User;

class ReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in([Report::SUBJECT_LISTING, Report::SUBJECT_USER])],
            'subject_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(Report::reasons())],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        $reporterId = (int) $request->user()->getKey();
        $subjectId = (int) $data['subject_id'];

        $exists = $data['subject_type'] === Report::SUBJECT_LISTING
            ? Listing::existsById($subjectId)
            : User::query()->whereKey($subjectId)->exists();
        abort_unless($exists, 404);

        if (! Report::alreadyFiledBy($reporterId, $data['subject_type'], $subjectId)) {
            Report::file($data['subject_type'], $subjectId, $reporterId, $data['reason'], $data['details'] ?? null);
        }

        if ($data['subject_type'] === Report::SUBJECT_LISTING) {
            $this->unpublishIfOverThreshold($subjectId);
        }

        return response()->json(['ok' => true], 201);
    }

    /** Farklı kullanıcılardan gelen açık şikâyet sayısı eşiği aşarsa ilan admin onayına düşer. */
    private function unpublishIfOverThreshold(int $listingId): void
    {
        $reporters = Report::query()
            ->open()
            ->forSubject(Report::SUBJECT_LISTING, $listingId)
            ->distinct()
            ->count('reporter_id');

        if ($reporters < (int) config('kktc.report_unpublish_threshold', 3)) {
            return;
        }

        $listing = Listing::query()->find($listingId);

        if ($listing && $listing->statusValue() === 'active') {
            $listing->forceFill(['status' => 'pending', 'moderation_status' => 'reported'])->save();
        }
    }
}
