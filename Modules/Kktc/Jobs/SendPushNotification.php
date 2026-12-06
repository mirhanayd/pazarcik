<?php

declare(strict_types=1);

namespace Modules\Kktc\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Modules\Kktc\Models\DeviceToken;

class SendPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @param list<string> $tokens */
    public function __construct(
        public array $tokens,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function handle(): void
    {
        $messages = collect($this->tokens)
            ->filter(static fn (string $token): bool => str_starts_with($token, 'ExponentPushToken[') || str_starts_with($token, 'ExpoPushToken['))
            ->map(fn (string $token): array => [
                'to' => $token,
                'title' => $this->title,
                'body' => $this->body,
                'data' => $this->data,
                'sound' => 'default',
                'channelId' => 'default',
            ])
            ->values();

        if ($messages->isEmpty()) {
            return;
        }

        $request = Http::timeout(10)->acceptJson();
        $accessToken = (string) config('kktc.push.expo_access_token');

        if ($accessToken !== '') {
            $request = $request->withToken($accessToken);
        }

        $response = $request->post('https://exp.host/--/api/v2/push/send', $messages->all());

        // Uygulamayı silen cihazların token'larını temizle.
        foreach ((array) $response->json('data', []) as $index => $ticket) {
            if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                DeviceToken::query()->where('token', $messages[$index]['to'] ?? '')->delete();
            }
        }
    }
}
