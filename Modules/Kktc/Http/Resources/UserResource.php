<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\User\App\Models\User;

/**
 * Herkese açık kullanıcı kartı. E-posta yalnızca kullanıcının kendisine gösterilir.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSelf = (int) $request->user()?->getKey() === (int) $this->getKey();

        return [
            'id' => (int) $this->getKey(),
            'name' => (string) $this->name,
            'avatar_url' => $this->getFilamentAvatarUrl(),
            'member_since' => $this->created_at?->toIso8601String(),
            'email' => $this->when($isSelf, fn (): string => (string) $this->email),
        ];
    }
}
