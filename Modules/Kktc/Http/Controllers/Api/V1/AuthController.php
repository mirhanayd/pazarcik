<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Modules\Kktc\Http\Resources\UserResource;
use Modules\Kktc\Models\DeviceToken;
use Modules\Listing\Models\Listing;
use Modules\User\App\Models\User;
use Modules\User\App\States\BannedUserStatus;
use Modules\User\App\States\SuspendedUserStatus;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email,NULL,id,deleted_at,NULL'],
            'password' => ['required', 'string', Password::min(8)],
            'device_name' => ['nullable', 'string', 'max:80'],
            'accept_terms' => ['accepted'],
        ]);

        $user = User::registerFrom([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
        ]);

        return response()->json($this->tokenPayload($user, $data['device_name'] ?? null, $request), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::query()->where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $user || ! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['email' => [__('kktc::api.invalid_credentials')]]);
        }

        if ($user->status instanceof BannedUserStatus || $user->status instanceof SuspendedUserStatus) {
            throw ValidationException::withMessages(['email' => [__('kktc::api.account_blocked')]]);
        }

        return response()->json($this->tokenPayload($user, $data['device_name'] ?? null, $request));
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => (new UserResource($user))->resolve($request),
            'stats' => [
                'listings' => Listing::countForUser((int) $user->getKey()),
                'active_listings' => Listing::activeCountForUser((int) $user->getKey()),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'password' => ['sometimes', 'required', 'string', Password::min(8)],
            'current_password' => ['required_with:password', 'string'],
        ]);

        if (isset($data['password'])) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), (string) $user->password)) {
                throw ValidationException::withMessages(['current_password' => [__('kktc::api.invalid_credentials')]]);
            }

            $user->updatePassword($data['password']);
        }

        if (isset($data['name'])) {
            $user->updateProfile(['name' => trim($data['name'])]);
        }

        return response()->json(['user' => (new UserResource($user->refresh()))->resolve($request)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Hesap silme. Play Store ve App Store uygulama içinden silmeyi zorunlu tutuyor.
     * İlanlar yayından kalkar, token'lar ve cihazlar silinir, kullanıcı soft-delete edilir.
     */
    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            throw ValidationException::withMessages(['password' => [__('kktc::api.invalid_credentials')]]);
        }

        DB::transaction(function () use ($user): void {
            Listing::query()->ownedByUser($user->getKey())->get()->each->delete();
            DeviceToken::query()->where('user_id', $user->getKey())->delete();
            $user->tokens()->delete();
            // E-posta serbest kalsın: aynı adresle yeniden kayıt olunabilir.
            $user->forceFill(['email' => 'deleted+'.$user->getKey().'+'.now()->timestamp.'@deleted.invalid'])->save();
            $user->delete();
        });

        return response()->json(['ok' => true]);
    }

    private function tokenPayload(User $user, ?string $deviceName, Request $request): array
    {
        $token = $user->createToken($deviceName ?: 'mobile')->plainTextToken;

        return [
            'token' => $token,
            'user' => (new UserResource($user))->resolve($request->setUserResolver(static fn (): User => $user)),
        ];
    }
}
