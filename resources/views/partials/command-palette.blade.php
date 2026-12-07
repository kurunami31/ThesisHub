<dialog
    class="command"
    data-command
    data-command-endpoint="{{ route('search') }}"
    data-notifications-url="{{ route('notifications.index') }}"
    aria-label="Search ThesisHub"
>
    <div class="command__search">
        <x-icon name="search" :size="19" />
        <input
            type="search"
            id="command-search"
            class="command__input"
            data-command-input
            placeholder="Search proposals, people and pages…"
            autocomplete="off"
            spellcheck="false"
            aria-label="Search ThesisHub"
            aria-controls="command-results"
        >
        <button type="button" class="command__esc" data-command-close aria-label="Close search">Esc</button>
    </div>

    <div class="command__list" id="command-results" data-command-list role="listbox" aria-label="Results"></div>

    <div class="command__foot">
        <span><kbd>↑</kbd> <kbd>↓</kbd> to move</span>
        <span><kbd>↵</kbd> to open</span>
        <span><kbd>Esc</kbd> to close</span>
        <div class="spacer"></div>
        <span>Search across your permitted records</span>
    </div>
</dialog>
