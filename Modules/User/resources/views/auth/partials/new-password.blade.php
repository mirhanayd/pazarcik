<div class="field">
    <label class="field__label" for="password">{{ __('user::messages.password') }}</label>
    <input id="password" type="password" name="password" class="input" required autocomplete="new-password"
           aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
    @error('password')<p class="field__error">{{ $message }}</p>@enderror
</div>

<div class="field">
    <label class="field__label" for="password_confirmation">{{ __('user::messages.confirm_password') }}</label>
    <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
</div>

<div class="field">
    <label class="checkbox">
        <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
        <span>{{ __('user::messages.accept_terms') }}</span>
    </label>
    <p class="field__hint">
        <a href="{{ route('pages.show', 'terms') }}" class="text-link" target="_blank" rel="noopener">{{ __('user::messages.terms') }}</a>
        · <a href="{{ route('pages.show', 'privacy') }}" class="text-link" target="_blank" rel="noopener">{{ __('user::messages.privacy') }}</a>
    </p>
    @error('terms')<p class="field__error">{{ $message }}</p>@enderror
</div>
