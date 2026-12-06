<?php

declare(strict_types=1);

namespace Modules\Kktc\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\App\Models\User;

class DeviceToken extends Model
{
    protected $fillable = ['user_id', 'token', 'platform', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function register(int $userId, string $token, string $platform): self
    {
        return static::query()->updateOrCreate(
            ['token' => $token],
            ['user_id' => $userId, 'platform' => $platform, 'last_seen_at' => now()],
        );
    }

    /** @return list<string> */
    public static function tokensForUser(int $userId): array
    {
        return static::query()->where('user_id', $userId)->pluck('token')->all();
    }
}
