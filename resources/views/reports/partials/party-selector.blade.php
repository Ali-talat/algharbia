@php
    $selectorId = $selectorId ?? 'party-selector';
    $selectedParty = $selectedParty ?? null;
    $partyLabel = $partyLabel ?? 'الطرف';
    $partyPlaceholder = $partyPlaceholder ?? 'ابحث بالاسم أو الكود';
    $partyOptions = $parties->map(fn ($party) => ['id' => $party->id, 'name' => $party->name, 'code' => $party->code])->values();
@endphp
<label>{{ $partyLabel }}
    <div class="party-combobox item-report-combobox" id="{{ $selectorId }}">
        <input type="search"
               id="{{ $selectorId }}-search"
               value="{{ $selectedParty ? $selectedParty->name.' ('.$selectedParty->code.')' : '' }}"
               placeholder="{{ $partyPlaceholder }}"
               autocomplete="off"
               role="combobox"
               aria-autocomplete="list"
               aria-expanded="false"
               aria-controls="{{ $selectorId }}-options"
               required>
        <input type="hidden" name="party_id" id="{{ $selectorId }}-id" value="{{ $selectedParty?->id }}">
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
    const parties = @json($partyOptions);
    let matches = [];
    let activeIndex = -1;

    const closeOptions = () => {
        options.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const selectParty = party => {
        input.value = party.name + ' (' + party.code + ')';
        hiddenId.value = party.id;
        input.setCustomValidity('');
        closeOptions();
    };

    const renderOptions = term => {
        const query = (term || '').trim().toLocaleLowerCase();
        matches = parties.filter(party => !query || (party.name + ' ' + party.code).toLocaleLowerCase().includes(query)).slice(0, 40);
        options.replaceChildren();

        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'party-options-empty';
            empty.textContent = 'لا توجد نتائج مطابقة';
            options.appendChild(empty);
        } else {
            matches.forEach((party, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'party-option';
                button.setAttribute('role', 'option');
                button.setAttribute('aria-selected', 'false');

                const name = document.createElement('span');
                name.className = 'party-name';
                name.textContent = party.name;
                const code = document.createElement('span');
                code.className = 'party-code';
                code.textContent = party.code;

                button.append(name, code);
                button.addEventListener('mousedown', event => event.preventDefault());
                button.addEventListener('click', () => selectParty(party));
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
            if (matches[index]) selectParty(matches[index]);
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
        if (!hiddenId.value) {
            input.setCustomValidity('اختر عميلًا أو موردًا من نتائج البحث.');
            input.reportValidity();
            event.preventDefault();
        }
    });
})();
</script>
