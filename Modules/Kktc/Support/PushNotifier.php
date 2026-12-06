<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Modules\Kktc\Jobs\SendPushNotification;
use Modules\Kktc\Models\DeviceToken;

/**
 * Expo push servisi üzerinden bildirim gönderir (Android'de FCM, iOS'ta APNs'e iletir).
 * Gönderim kuyrukta yapılır; istek akışını yavaşlatmaz.
 */
class PushNotifier
{
    public static function toUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::tokensForUser($userId);

        if ($tokens === [] || ! config('kktc.push.enabled', true)) {
            return;
        }

        SendPushNotification::dispatch($tokens, $title, $body, $data)->afterCommit();
    }
}
