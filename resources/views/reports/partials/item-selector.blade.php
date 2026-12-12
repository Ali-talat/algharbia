@php
    $includeAll = $includeAll ?? false;
    $selectorId = $selectorId ?? 'monthly-item';
    $selectedItem = $selectedItem ?? null;
    $itemOptions = $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'code' => $item->code])->values();
@endphp
<label>الصنف
    <div class="party-combobox item-report-combobox" id="{{ $selectorId }}">
        <input type="search"
               id="{{ $selectorId }}-search"
               value="{{ $selectedItem ? $selectedItem->name.' ('.$selectedItem->code.')' : '' }}"
               placeholder="{{ $includeAll ? 'ابحث بالصنف أو اختر كل الأصناف' : 'ابحث باسم الصنف أو الكود' }}"
               autocomplete="off"
               role="combobox"
               aria-autocomplete="list"
               aria-expanded="false"
               aria-controls="{{ $selectorId }}-options"
               @unless($includeAll) required @endunless>
        <input type="hidden" name="item_id" id="{{ $selectorId }}-id" value="{{ $selectedItem?->id }}">
        <div class="party-options" id="{{ $selectorId }}-options" role="listbox" hidden></div>
    </div>
</label>
<script>
(() => {
    const root = document.getElementById(@json($selectorId));
    if (!root) return;

    const input = root.querySelector('input[type="search"]');
    const hiddenId = root.querySelector('input[type="hidden"]');
    const options = root.querySelector('[role="listbox"]');
    const form = root.closest('form');
    const items = @json($itemOptions);
    const includeAll = @json($includeAll);
    let matches = [];
    let activeIndex = -1;

    const closeOptions = () => {
        options.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const selectItem = item => {
        input.value = item ? `${item.name} (${item.code})` : '';
        hiddenId.value = item ? item.id : '';
        input.setCustomValidity('');
        closeOptions();
    };

    const renderOptions = term => {
        const query = (term || '').trim().toLocaleLowerCase();
        matches = items.filter(item => !query || (item.name + ' ' + item.code).toLocaleLowerCase().includes(query)).slice(0, 40);
        options.replaceChildren();

        if (includeAll && (!query || 'كل الأصناف'.includes(query))) {
            matches.unshift({ id: '', name: 'كل الأصناف', code: '' });
        }

        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'party-options-empty';
            empty.textContent = 'لا توجد أصناف مطابقة';
            options.appendChild(empty);
        } else {
            matches.forEach((item, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'party-option';
                button.setAttribute('role', 'option');
                button.setAttribute('aria-selected', 'false');
                const name = document.createElement('span');
                name.className = 'party-name';
                name.textContent = item.name;
                const code = document.createElement('span');
                code.className = 'party-code';
                code.textContent = item.code;
                button.append(name, code);
                button.addEventListener('mousedown', event => event.preventDefault());
                button.addEventListener('click', () => selectItem(item.id ? item : null));
                options.appendChild(button);
            });
        }

        options.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('focus', () => renderOptions(input.value));
    input.addEventListener('input', () => {
        hiddenId.value = '';
        input.setCustomValidity('');
        renderOptions(input.value);
    });
    input.addEventListener('keydown', event => {
        const buttons = options.querySelectorAll('button');
        if (event.key === 'Escape') {
            closeOptions();
            return;
        }
        if (!buttons.length || !['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Enter') {
            const index = activeIndex < 0 ? 0 : activeIndex;
            selectItem(matches[index].id ? matches[index] : null);
            return;
        }
        activeIndex = event.key === 'ArrowDown'
            ? (activeIndex + 1) % buttons.length
            : (activeIndex - 1 + buttons.length) % buttons.length;
        buttons.forEach((button, index) => {
            button.classList.toggle('active', index === activeIndex);
            button.setAttribute('aria-selected', index === activeIndex ? 'true' : 'false');
        });
        buttons[activeIndex].scrollIntoView({ block: 'nearest' });
    });
    input.addEventListener('blur', () => setTimeout(closeOptions, 160));

    form?.addEventListener('submit', event => {
        if (!includeAll && !hiddenId.value) {
            input.setCustomValidity('اختر صنفًا من نتائج البحث.');
            input.reportValidity();
            event.preventDefault();
        }
    });
})();
</script>
