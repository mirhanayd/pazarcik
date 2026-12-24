<?php

declare(strict_types=1);

namespace Modules\User\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;

class ProfileController extends Controller
{
    public function edit(): RedirectResponse
    {
        return redirect()->route('panel.profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => User::normalizeEmail($request->string('email')->toString())]);

        $validated = $request->validateWithBag('updateProfile', [
            'name' => ['required', 'string', 'max:80'],
            'email' => [
                'required',
                'string',
                'email',
                'max:190',
                Rule::unique('users')->ignore($request->user()->id)->withoutTrashed(),
            ],
            'phone' => ['nullable', 'string', Profile::PHONE_RULE],
        ]);

        $request->user()->updateProfile($validated);

        return redirect()->route('panel.profile.edit')->with('success', __('user::messages.profile_updated'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();
        $user->closeAccount();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
