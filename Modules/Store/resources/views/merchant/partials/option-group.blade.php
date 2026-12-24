<div class="option-group" data-option-group>
    <input type="hidden" name="options[{{ $index }}][key]" value="{{ $group['key'] ?? '' }}">
    <div class="option-group__head">
        <input type="text" name="options[{{ $index }}][name]" value="{{ $group['name'] ?? '' }}" class="input" maxlength="60" placeholder="{{ __('store::messages.group_name_placeholder') }}" aria-label="{{ __('store::messages.group_name') }}">
        <label class="checkbox"><input type="checkbox" name="options[{{ $index }}][required]" value="1" @checked($group['required'] ?? false)><span>{{ __('store::messages.required') }}</span></label>
        <label class="option-group__max">
            <span class="field__hint">{{ __('store::messages.most') }}</span>
            <input type="number" name="options[{{ $index }}][max]" value="{{ $group['max'] ?? 1 }}" min="1" max="{{ config('store.max_choices') }}" class="input">
        </label>
        <button type="button" class="icon-button" data-option-group-remove aria-label="{{ __('store::messages.remove') }}"><x-ui.icon name="trash"/></button>
    </div>
    <div class="option-group__choices" data-option-choices>
        @foreach(array_values($group['choices'] ?? []) as $position => $choice)
            @include('store::merchant.partials.option-choice', ['index' => $index, 'position' => $position, 'choice' => $choice])
        @endforeach
    </div>
    <button type="button" class="button button--ghost button--small" data-option-choice-add><x-ui.icon name="plus"/>{{ __('store::messages.add_choice') }}</button>
</div>
