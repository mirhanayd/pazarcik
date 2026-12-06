<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Conversation\App\Events\InboxMessageCreated;
use Modules\Conversation\App\Models\Conversation;
use Modules\Conversation\App\Models\ConversationMessage;
use Modules\Kktc\Support\PushNotifier;
use Modules\Kktc\Support\ScamSignals;
use Modules\Listing\Models\Listing;

/**
 * Mobil mesajlaşma. Web ile aynı Conversation modelini ve aynı Reverb olaylarını
 * kullanır; web'den yazılan mesaj uygulamada, uygulamadan yazılan web'de görünür.
 */
class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->getKey();

        return response()->json([
            'data' => Conversation::inboxForUser($userId)
                ->map(fn (Conversation $conversation): array => $conversation->summaryPayloadFor($userId))
                ->values()
                ->all(),
            'unread_total' => Conversation::unreadCountForUser($userId),
        ]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $userId = (int) $request->user()->getKey();
        abort_unless($conversation->hasParticipant($userId), 403);

        $conversation->loadThread();
        $conversation->markAsReadFor($userId);

        return response()->json($this->threadPayload($conversation, $userId));
    }

    public function start(Request $request, Listing $listing): JsonResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:2000']]);
        $buyerId = (int) $request->user()->getKey();

        abort_unless($listing->isVisibleTo($request->user()), 404);

        if ((int) $listing->user_id === $buyerId) {
            throw ValidationException::withMessages(['message' => [__('kktc::api.own_listing')]]);
        }

        $conversation = Conversation::openForListingBuyer($listing, $buyerId);
        $body = trim((string) ($data['message'] ?? ''));

        if ($body !== '') {
            $this->deliver($conversation, $buyerId, $body);
        }

        $conversation->loadThread();

        return response()->json($this->threadPayload($conversation, $buyerId), 201);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $userId = (int) $request->user()->getKey();
        abort_unless($conversation->hasParticipant($userId), 403);

        $body = trim($data['message']);

        if ($body === '') {
            throw ValidationException::withMessages(['message' => [__('conversation::messages.empty_message')]]);
        }

        $message = $this->deliver($conversation, $userId, $body);

        return response()->json([
            'message' => $message->toRealtimePayloadFor($userId),
            'warning' => ScamSignals::warningFor($body),
        ], 201);
    }

    private function deliver(Conversation $conversation, int $senderId, string $body): ConversationMessage
    {
        $message = $conversation->createMessageFor($senderId, $body);

        foreach ($conversation->participantIds() as $participantId) {
            $event = new InboxMessageCreated($participantId, $conversation->realtimePayloadFor($participantId, $message));
            $participantId === $senderId ? broadcast($event)->toOthers() : broadcast($event);

            if ($participantId !== $senderId) {
                PushNotifier::toUser($participantId, (string) ($message->sender?->name ?? config('kktc.brand')), Str::limit($body, 120), [
                    'type' => 'message',
                    'conversation_id' => (int) $conversation->getKey(),
                ]);
            }
        }

        return $message;
    }

    private function threadPayload(Conversation $conversation, int $viewerId): array
    {
        $messages = $conversation->messages
            ->map(fn (ConversationMessage $message): array => [
                ...$message->toRealtimePayloadFor($viewerId),
                'created_at' => $message->created_at?->toIso8601String(),
            ])
            ->values();

        $partnerMessages = $conversation->messages
            ->filter(fn (ConversationMessage $message): bool => (int) $message->sender_id !== $viewerId)
            ->pluck('body')
            ->implode("\n");

        return [
            'conversation' => $conversation->summaryPayloadFor($viewerId),
            'messages' => $messages->all(),
            'is_seller' => (int) $conversation->seller_id === $viewerId,
            // Karşı tarafın mesajlarında kapora/dış link gibi kalıplar varsa uygulama uyarı şeridi gösterir.
            'warning' => ScamSignals::warningFor($partnerMessages),
        ];
    }
}
