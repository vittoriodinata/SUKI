@props(['name', 'items', 'selected' => [], 'mode' => 'multiple', 'limit' => 8, 'showClear' => true, 'idPrefix' => 'chip'])
@php
    $rawSelected = old($name, $selected ?? []);
    $selectedValues = $mode === 'single'
        ? [(string) (is_array($rawSelected) ? ($rawSelected[0] ?? '') : $rawSelected)]
        : array_map('strval', is_array($rawSelected) ? $rawSelected : ($rawSelected === null || $rawSelected === '' ? [] : [$rawSelected]));
    $allItems = collect($items)->map(function ($item) {
        return ['id' => (string) data_get($item, 'id'), 'label' => (string) (data_get($item, 'label') ?? data_get($item, 'name'))];
    });
    $isCollapsed = $allItems->count() > $limit;
@endphp
<div class="chip-group" data-chip-group data-limit="{{ $limit }}" data-mode="{{ $mode }}">
    <div class="chip-group-heading">
        <span class="chip-selection-count" aria-live="polite"><span data-selected-count>{{ count(array_filter($selectedValues, fn ($value) => $value !== '')) }}</span> selected</span>
        @if ($showClear && $mode === 'multiple')<button type="button" class="chip-clear" data-chip-clear>Clear</button>@endif
    </div>
    <div class="category-chip-list" role="{{ $mode === 'single' ? 'radiogroup' : 'group' }}" aria-label="{{ $name }}">
        @foreach ($allItems as $index => $item)
            @php($checked = in_array($item['id'], $selectedValues, true))
            <label class="category-chip {{ $index >= $limit && ! $checked ? 'chip-collapsed' : '' }}" data-chip-item data-chip-index="{{ $index }}" @if($index >= $limit && ! $checked) hidden @endif>
                <input class="sr-only" type="{{ $mode === 'single' ? 'radio' : 'checkbox' }}" name="{{ $mode === 'single' ? $name : $name.'[]' }}" value="{{ $item['id'] }}" @checked($checked)>
                <span>{{ $item['label'] }}<svg class="chip-check" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 10 3.2 3.2L15 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            </label>
        @endforeach
    </div>
    @if ($isCollapsed)
        <button type="button" class="chip-expand" data-chip-expand aria-expanded="false">Show all {{ $allItems->count() }}</button>
    @endif
</div>
@once
    @push('scripts')
        <script>
        document.addEventListener('change', event => {
            const input = event.target.closest('[data-chip-group] input');
            if (!input) return;
            const group = input.closest('[data-chip-group]');
            const item = input.closest('[data-chip-item]');
            const expand = group.querySelector('[data-chip-expand]');
            const isCollapsed = expand && expand.getAttribute('aria-expanded') !== 'true';
            if (input.checked) {
                item.classList.remove('chip-collapsed');
                item.hidden = false;
            } else if (Number(item.dataset.chipIndex) >= Number(group.dataset.limit) && isCollapsed) {
                item.classList.add('chip-collapsed');
                item.hidden = true;
            }
            group.querySelector('[data-selected-count]').textContent = group.querySelectorAll('input:checked').length;
        });
        document.addEventListener('click', event => {
            const clear = event.target.closest('[data-chip-clear]');
            if (clear) {
                const group = clear.closest('[data-chip-group]');
                group.querySelectorAll('input:checked').forEach(input => { input.checked = false; input.dispatchEvent(new Event('change', { bubbles: true })); });
                return;
            }
            const expand = event.target.closest('[data-chip-expand]');
            if (expand) {
                const group = expand.closest('[data-chip-group]');
                const expanded = expand.getAttribute('aria-expanded') === 'true';
                expand.setAttribute('aria-expanded', String(!expanded));
                group.querySelectorAll('[data-chip-item]').forEach(chip => {
                    const beyondLimit = Number(chip.dataset.chipIndex) >= Number(group.dataset.limit);
                    chip.hidden = expanded ? false : beyondLimit && !chip.querySelector('input').checked;
                });
                expand.textContent = expanded ? `Show all ${group.querySelectorAll('[data-chip-item]').length}` : 'Show fewer';
            }
        });
        </script>
    @endpush
@endonce
