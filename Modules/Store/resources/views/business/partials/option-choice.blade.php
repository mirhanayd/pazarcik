<div class="option-choice" data-option-choice>
    <input type="hidden" name="options[{{ $index }}][choices][{{ $position }}][key]" value="{{ $choice['key'] ?? '' }}">
    <input type="text" name="options[{{ $index }}][choices][{{ $position }}][name]" value="{{ $choice['name'] ?? '' }}" class="input" maxlength="60" placeholder="{{ __('store::messages.choice_name_placeholder') }}" aria-label="{{ __('store::messages.choice_name') }}">
    <span class="input-affix input-affix--end">
        <input type="number" name="options[{{ $index }}][choices][{{ $position }}][price]" value="{{ $choice['price'] ?? '' }}" min="0" step="0.01" inputmode="decimal" class="input" placeholder="0" aria-label="{{ __('store::messages.extra_price') }}">
        <span class="input-affix__suffix">₺</span>
    </span>
    <button type="button" class="icon-button" data-option-choice-remove aria-label="{{ __('store::messages.remove') }}"><x-ui.icon name="close"/></button>
</div>
