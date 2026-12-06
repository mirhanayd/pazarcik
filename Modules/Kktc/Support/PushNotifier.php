<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Modules\Kktc\Jobs\SendPushNotification;
use Modules\Kktc\Models\DeviceToken;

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
