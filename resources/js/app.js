/*
 * ThesisHub — progressive enhancement only.
 *
 * Every screen works without this file: forms post normally, navigation is
 * plain links, and the similarity panel is an aid rather than the gate (the
 * server refuses a duplicate on submit regardless of what the browser shows).
 */

// Auth page styles (login/register) — scoped to .auth so safe to load everywhere
import '../css/auth.css';

const onReady = (fn) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
    } else {
        fn();
    }
};

onReady(() => {
    initTheme();
    initSidebar();
    initSidebarCollapse();
    initMenus();
    initSelects();
    initCommandPalette();
    initFlashDismiss();
    initToasts();
    initConfirmations();
    initResponsiveTables();
    initModals();
    initPasswordToggles();
    initFormValidation();
    initDemoAccounts();
    initCharacterCounter();
    initProposalReadiness();
    initSimilarityPreview();
    initQueueFromPage();
});

/* ------------------------------------------------------------------ theme */

function initTheme() {
    const root = document.documentElement;
    const toggle = document.querySelector('[data-theme-toggle]');
    const meta = document.querySelector('meta[name="theme-color"]');

    const apply = (theme, persist = true) => {
        root.dataset.theme = theme;

        if (meta) {
            meta.setAttribute('content', theme === 'dark' ? '#0a0f19' : '#f5f7fb');
        }

        if (toggle) {
            toggle.setAttribute('aria-label', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
            toggle.setAttribute('aria-pressed', String(theme === 'dark'));
            toggle.title = theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme';
        }

        if (persist) {
            try {
                window.localStorage.setItem('thesishub.theme', theme);
            } catch (error) {
                // Private browsing may refuse storage; the theme still applies.
            }
        }
    };

    apply(root.dataset.theme === 'dark' ? 'dark' : 'light', false);

    toggle?.addEventListener('click', () => {
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        apply(theme);
        persistThemePreference(theme);
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', (event) => {
        try {
            if (window.localStorage.getItem('thesishub.theme')) {
                return;
            }
        } catch (error) {
            // fall through and follow the system
        }

        apply(event.matches ? 'dark' : 'light', false);
    });
}

/**
 * Mirror the theme choice into the PHP-issued cookie.
 *
 * localStorage still wins on this device, but the cookie is what lets the
 * server apply the theme on the next request before paint (and on a device
 * where localStorage is blocked). Failure is silent: the visual toggle has
 * already happened, so a refused request must not undo it.
 */
function persistThemePreference(theme) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!token) {
        return;
    }

    fetch('/preferences/theme', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({ theme }),
        keepalive: true,
    }).catch(() => {
        // Offline or a blocked cookie; the local choice still applies.
    });
}

/* ------------------------------------------------------------------ nav */

function initSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const toggle = document.querySelector('[data-sidebar-toggle]');

    if (!sidebar || !toggle) {
        return;
    }

    let scrim = null;

    const close = (restoreFocus = true) => {
        sidebar.dataset.open = 'false';
        toggle.setAttribute('aria-expanded', 'false');
        scrim?.remove();
        scrim = null;

        if (restoreFocus) {
            toggle.focus();
        }
    };

    const open = () => {
        sidebar.dataset.open = 'true';
        toggle.setAttribute('aria-expanded', 'true');

        scrim = document.createElement('div');
        scrim.className = 'sidebar-scrim';
        scrim.addEventListener('click', () => close());
        document.body.appendChild(scrim);

        sidebar.querySelector('a, button')?.focus();
    };

    toggle.addEventListener('click', () => {
        if (sidebar.dataset.open === 'true') {
            close();
        } else {
            open();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.dataset.open === 'true') {
            close();
        }
    });

    // A resize back to desktop must not leave a scrim or a translated rail.
    window.addEventListener('resize', () => {
        if (window.innerWidth > 880 && scrim) {
            sidebar.dataset.open = 'false';
            toggle.setAttribute('aria-expanded', 'false');
            scrim.remove();
            scrim = null;
        }
    });
}

/* ------------------------------------------------------- collapsible rail */

function initSidebarCollapse() {
    const shell = document.querySelector('.shell');
    const toggle = document.querySelector('[data-sidebar-collapse]');

    if (!shell || !toggle) {
        return;
    }

    const storageKey = 'thesishub.sidebar.collapsed';

    const apply = (collapsed) => {
        shell.dataset.collapsed = String(collapsed);
        toggle.setAttribute('aria-expanded', String(!collapsed));

        const label = collapsed ? 'Expand navigation' : 'Collapse navigation';
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
    };

    let stored = null;

    try {
        stored = window.localStorage.getItem(storageKey);
    } catch (error) {
        stored = null;
    }

    apply(stored === 'true');

    toggle.addEventListener('click', () => {
        const collapsed = shell.dataset.collapsed !== 'true';
        apply(collapsed);

        try {
            window.localStorage.setItem(storageKey, String(collapsed));
        } catch (error) {
            // Private browsing may refuse storage; the toggle still works.
        }
    });
}

/* --------------------------------------------------------------- menus */

function initMenus() {
    const triggers = Array.from(document.querySelectorAll('[data-menu-trigger]'));

    if (triggers.length === 0) {
        return;
    }

    const close = (trigger) => {
        const panelId = trigger.getAttribute('aria-expanded') === 'true'
            ? trigger.getAttribute('data-menu-trigger')
            : trigger.getAttribute('data-menu-trigger');

        trigger.setAttribute('aria-expanded', 'false');
        const panel = document.getElementById(panelId);
        if (panel) {
            panel.hidden = true;
        }
    };

    const closeAll = (except = null) => {
        triggers.forEach((trigger) => {
            if (trigger !== except) {
                close(trigger);
            }
        });
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const panel = document.getElementById(trigger.dataset.menuTrigger);
            const isOpen = trigger.getAttribute('aria-expanded') === 'true';

            closeAll(trigger);

            if (panel) {
                panel.hidden = isOpen;
            }

            trigger.setAttribute('aria-expanded', String(!isOpen));
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.notification-pop, .user-menu')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        triggers.forEach((trigger) => {
            if (trigger.getAttribute('aria-expanded') === 'true') {
                close(trigger);
                trigger.focus();
            }
        });
    });
}

/* ---------------------------------------------------------------- selects */

function initSelects() {
    const selects = Array.from(document.querySelectorAll('select')).filter(
        (select) => !select.multiple && !select.dataset.selectEnhanced
    );

    if (selects.length === 0) {
        return;
    }

    let openControl = null;
    let uid = 0;

    const close = (focus = false) => {
        if (!openControl) {
            return;
        }

        openControl.menu.hidden = true;
        openControl.trigger.setAttribute('aria-expanded', 'false');

        if (focus) {
            openControl.trigger.focus();
        }

        openControl = null;
    };

    document.addEventListener('click', (event) => {
        if (!openControl) {
            return;
        }

        if (openControl.menu.contains(event.target) || openControl.trigger.contains(event.target)) {
            return;
        }

        close();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openControl) {
            event.stopPropagation();
            close(true);
        }
    });

    window.addEventListener('scroll', (event) => {
        const typing = document.activeElement?.classList.contains('select-control__search');

        if (openControl?.menu.contains(event.target) || typing) {
            return;
        }

        close();
    }, true);

    let lastWidth = window.innerWidth;

    window.addEventListener('resize', () => {
        if (!openControl) {
            lastWidth = window.innerWidth;
            return;
        }

        if (window.innerWidth !== lastWidth) {
            lastWidth = window.innerWidth;
            close();
            return;
        }

        // The on-screen keyboard changes height, not width; reposition instead.
        openControl.position();
    });

    // The header menus stop click propagation, so close an open select directly.
    document.querySelectorAll('[data-menu-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => close());
    });

    selects.forEach((select) => {
        const baseId = select.id || `select-${++uid}`;
        const controlId = `${baseId}-${++uid}`;

        select.id = baseId;
        select.dataset.selectEnhanced = 'true';
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');
        select.classList.add('select-control__native');

        const wrapper = document.createElement('div');
        wrapper.className = 'select-control';

        const inlineStyle = select.getAttribute('style');
        if (inlineStyle) {
            wrapper.setAttribute('style', inlineStyle);
            select.removeAttribute('style');
        }

        if (!wrapper.style.width) {
            wrapper.style.width = '100%';
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = `${controlId}-trigger`;
        trigger.className = 'select-control__trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.disabled = select.disabled;

        if (select.classList.contains('input--sm')) {
            trigger.classList.add('select-control__trigger--sm');
        }

        if (select.classList.contains('input--error')) {
            trigger.classList.add('select-control__trigger--error');
        }

        if (select.required) {
            trigger.setAttribute('aria-required', 'true');
        }

        const value = document.createElement('span');
        value.className = 'select-control__value';
        trigger.appendChild(value);
        trigger.insertAdjacentHTML(
            'beforeend',
            '<svg class="select-control__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="6 9 12 15 18 9" /></svg>'
        );

        const menu = document.createElement('div');
        menu.id = `${controlId}-menu`;
        menu.className = 'select-control__menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        const error = document.createElement('p');
        error.id = `${controlId}-error`;
        error.className = 'select-control__error';
        error.textContent = 'Please choose an option.';
        error.hidden = true;

        const parent = select.parentNode;
        parent.insertBefore(wrapper, select);
        wrapper.appendChild(trigger);
        wrapper.appendChild(select);
        wrapper.appendChild(error);
        document.body.appendChild(menu);

        const labels = Array.from(document.querySelectorAll(`label[for="${baseId}"]`));
        const form = select.closest('form');
        const label = labels.find((candidate) => candidate.closest('form') === form) || labels[0] || select.closest('label');
        const labelText = label?.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
        const accessibleName = labelText || select.getAttribute('aria-label') || select.name.replace(/_/g, ' ');

        if (accessibleName) {
            trigger.setAttribute('aria-label', accessibleName);
            menu.setAttribute('aria-label', accessibleName);
        }

        trigger.setAttribute('aria-controls', menu.id);

        const searchable = select.options.length >= 8;
        let optionButtons = [];
        let searchInput = null;
        let emptyState = null;

        const filterOptions = () => {
            const query = searchInput?.value.trim().toLowerCase() ?? '';
            let visible = 0;

            optionButtons.forEach((button) => {
                const match = query === '' || button.textContent.toLowerCase().includes(query);
                button.hidden = !match;

                if (match) {
                    visible++;
                }
            });

            if (emptyState) {
                emptyState.hidden = visible > 0;
            }
        };

        const sync = () => {
            const option = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
            const text = option ? option.textContent.replace(/\s+/g, ' ').trim() : '';

            value.textContent = text || 'Choose an option…';
            value.classList.toggle('is-placeholder', !option || option.value === '');
            wrapper.dataset.value = option?.value ?? '';

            optionButtons.forEach((button, index) => {
                const selected = select.selectedIndex === index;
                button.setAttribute('aria-selected', String(selected));
                button.classList.toggle('is-selected', selected);
            });

            if (select.value !== '') {
                clearInvalid();
            }
        };

        const buildOptions = () => {
            menu.textContent = '';
            optionButtons = [];
            searchInput = null;
            emptyState = null;

            if (searchable) {
                const searchWrap = document.createElement('div');
                searchWrap.className = 'select-control__search-wrap';
                searchWrap.insertAdjacentHTML(
                    'afterbegin',
                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7" /><line x1="16.5" y1="16.5" x2="21" y2="21" /></svg>'
                );

                searchInput = document.createElement('input');
                searchInput.type = 'search';
                searchInput.className = 'select-control__search';
                searchInput.placeholder = 'Search options…';
                searchInput.autocomplete = 'off';
                searchInput.spellcheck = false;
                searchInput.setAttribute('aria-label', `Search ${accessibleName || 'options'}`);
                searchInput.addEventListener('input', filterOptions);
                searchWrap.appendChild(searchInput);
                menu.appendChild(searchWrap);
            }

            Array.from(select.options).forEach((option, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'select-control__option';
                button.setAttribute('role', 'option');
                button.dataset.index = String(index);
                button.textContent = option.textContent.replace(/\s+/g, ' ').trim() || '—';
                button.disabled = option.disabled;
                button.addEventListener('click', () => choose(index));
                menu.appendChild(button);
                optionButtons.push(button);
            });

            if (searchable) {
                emptyState = document.createElement('p');
                emptyState.className = 'select-control__empty';
                emptyState.textContent = 'No matches.';
                emptyState.hidden = true;
                menu.appendChild(emptyState);
            }
        };

        const markInvalid = () => {
            wrapper.classList.add('is-invalid');
            trigger.setAttribute('aria-invalid', 'true');
            trigger.setAttribute('aria-describedby', error.id);
            error.hidden = false;
        };

        const clearInvalid = () => {
            wrapper.classList.remove('is-invalid');
            trigger.removeAttribute('aria-invalid');
            trigger.removeAttribute('aria-describedby');
            error.hidden = true;
        };

        const choose = (index) => {
            const option = select.options[index];

            if (!option || option.disabled) {
                return;
            }

            const changed = select.selectedIndex !== index;
            select.selectedIndex = index;
            trigger.classList.remove('select-control__trigger--error');
            sync();
            close(true);

            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        const positionMenu = () => {
            const rect = trigger.getBoundingClientRect();
            const width = Math.min(Math.max(rect.width, 180), window.innerWidth - 20);

            menu.style.width = `${width}px`;
            menu.style.left = `${Math.min(Math.max(10, rect.left), window.innerWidth - width - 10)}px`;
            menu.style.top = '0px';

            const height = menu.offsetHeight;
            let top = rect.bottom + 6;

            if (top + height > window.innerHeight - 10) {
                top = Math.max(10, rect.top - height - 6);
            }

            top = Math.min(top, Math.max(10, window.innerHeight - height - 10));
            menu.style.top = `${top}px`;
        };

        const open = () => {
            if (select.disabled) {
                return;
            }

            if (openControl && openControl.menu === menu) {
                close(true);
                return;
            }

            close();
            buildOptions();
            sync();

            trigger.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
            positionMenu();
            lastWidth = window.innerWidth;
            openControl = { trigger, menu, position: positionMenu };

            if (searchInput) {
                searchInput.focus();
            } else {
                const selected = optionButtons[select.selectedIndex] || optionButtons[0];
                selected?.focus();
            }
        };

        trigger.addEventListener('click', () => {
            if (trigger.getAttribute('aria-expanded') === 'true') {
                close(true);
            } else {
                open();
            }
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                open();
            }
        });

        menu.addEventListener('keydown', (event) => {
            const enabled = optionButtons.filter((button) => !button.disabled && !button.hidden);
            const current = enabled.indexOf(document.activeElement);
            const isSearch = event.target.classList.contains('select-control__search');

            if (isSearch && event.key === 'ArrowDown') {
                event.preventDefault();
                enabled[0]?.focus();
            } else if (isSearch && event.key === 'ArrowUp') {
                event.preventDefault();
                enabled[enabled.length - 1]?.focus();
            } else if (isSearch && event.key === 'Enter') {
                event.preventDefault();
                enabled[0]?.click();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                enabled[Math.min(current + 1, enabled.length - 1)]?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                enabled[Math.max(current - 1, 0)]?.focus();
            } else if (event.key === 'Home') {
                event.preventDefault();
                enabled[0]?.focus();
            } else if (event.key === 'End') {
                event.preventDefault();
                enabled[enabled.length - 1]?.focus();
            } else if (event.key === 'Tab') {
                close();
            } else if (!isSearch && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                const char = event.key.toLowerCase();
                const start = current + 1;
                const ordered = [...enabled.slice(start), ...enabled.slice(0, Math.max(start, 0))];
                ordered.find((button) => button.textContent.trim().toLowerCase().startsWith(char))?.focus();
            }
        });

        select.addEventListener('change', sync);
        select.addEventListener('invalid', (event) => {
            event.preventDefault();
            markInvalid();

            window.setTimeout(() => {
                const first = select.form?.querySelector('.select-control.is-invalid .select-control__trigger');
                (first || trigger).focus();
            }, 0);
        });

        select.form?.addEventListener('reset', () => {
            window.setTimeout(() => {
                sync();
                clearInvalid();
            }, 0);
        });

        sync();
    });

    document.addEventListener('click', (event) => {
        const label = event.target.closest('label[for]');

        if (!label) {
            return;
        }

        const form = label.closest('form');
        const select = form
            ? Array.from(form.querySelectorAll('select')).find((candidate) => candidate.id === label.htmlFor)
            : document.getElementById(label.htmlFor);
        const control = select?.closest('.select-control');

        if (!control) {
            return;
        }

        event.preventDefault();
        control.querySelector('.select-control__trigger')?.click();
    });
}

/* --------------------------------------------------------- command palette */

function initCommandPalette() {
    const dialog = document.querySelector('[data-command]');

    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    const input = dialog.querySelector('[data-command-input]');
    const list = dialog.querySelector('[data-command-list]');
    const endpoint = dialog.dataset.commandEndpoint;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const pageCommands = Array.from(document.querySelectorAll('.sidebar .nav-link[href]'))
        .map((link) => ({
            label: link.querySelector('span')?.textContent.trim() || link.textContent.trim(),
            meta: link.getAttribute('title') || 'Page',
            url: link.getAttribute('href'),
            icon: link.querySelector('svg')?.outerHTML || '',
            keywords: link.dataset.navKeywords || '',
            type: 'Page',
        }));

    const notifications = dialog.dataset.notificationsUrl;
    if (notifications) {
        pageCommands.push({
            label: 'Notifications',
            meta: 'Recent updates and decisions',
            url: notifications,
            icon: iconSvg('bell'),
            keywords: 'inbox alerts updates',
            type: 'Page',
        });
    }

    let records = [];
    let selectedIndex = 0;
    let debounce = null;
    let controller = null;

    const escapeHtml = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const matches = (command, query) => {
        const haystack = `${command.label} ${command.meta} ${command.keywords}`.toLowerCase();
        return haystack.includes(query.toLowerCase());
    };

    const render = (query, isLoading = false) => {
        const trimmed = query.trim();
        const pages = pageCommands.filter((command) => trimmed === '' || matches(command, trimmed));
        const all = [...pages, ...records];

        if (isLoading) {
            list.innerHTML = '<div class="command__loading">Searching your records…</div>';
            return;
        }

        if (all.length === 0) {
            list.innerHTML = `
                <div class="command__empty">
                    <strong>No matches</strong><br>
                    Try a title, a group code, a person's name or a page.
                </div>`;
            return;
        }

        const sections = [];

        if (pages.length > 0) {
            sections.push(`
                <div class="command__group-label">Pages &amp; actions</div>
                ${pages.map((command, index) => itemMarkup(command, index)).join('')}
            `);
        }

        if (records.length > 0) {
            sections.push(`
                <div class="command__group-label">Records</div>
                ${records.map((command, index) => itemMarkup(command, pages.length + index)).join('')}
            `);
        }

        list.innerHTML = sections.join('');
        selectedIndex = 0;
        applySelection();
    };

    const itemMarkup = (command, index) => `
        <a
            class="command__item"
            href="${escapeHtml(command.url)}"
            role="option"
            aria-selected="${index === selectedIndex ? 'true' : 'false'}"
            data-command-index="${index}"
        >
            <span class="command__item-icon" aria-hidden="true">${command.icon || iconSvg(command.iconName || 'document')}</span>
            <span class="command__item-main">
                <span class="command__item-label">${escapeHtml(command.label)}</span>
                <span class="command__item-meta">${escapeHtml(command.meta || '')}</span>
            </span>
            <span class="command__item-type">${escapeHtml(command.type || '')}</span>
        </a>`;

    const applySelection = () => {
        const items = Array.from(list.querySelectorAll('.command__item'));
        items.forEach((item, index) => {
            item.setAttribute('aria-selected', String(index === selectedIndex));
        });
        items[selectedIndex]?.scrollIntoView({ block: 'nearest' });
    };

    const move = (delta) => {
        const items = Array.from(list.querySelectorAll('.command__item'));

        if (items.length === 0) {
            return;
        }

        selectedIndex = (selectedIndex + delta + items.length) % items.length;
        applySelection();
    };

    const open = () => {
        if (dialog.open) {
            return;
        }

        dialog.showModal();
        input.value = '';
        records = [];
        render('');
        window.setTimeout(() => input.focus(), 30);
    };

    const close = () => {
        if (dialog.open) {
            dialog.close();
        }
    };

    document.querySelectorAll('[data-command-open]').forEach((button) => {
        button.addEventListener('click', open);
    });

    dialog.querySelector('[data-command-close]')?.addEventListener('click', close);

    document.addEventListener('keydown', (event) => {
        const modifier = event.metaKey || event.ctrlKey;

        if (modifier && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            dialog.open ? close() : open();
            return;
        }

        if (!dialog.open) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            move(1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            move(-1);
        } else if (event.key === 'Enter') {
            const item = list.querySelectorAll('.command__item')[selectedIndex];
            if (item) {
                event.preventDefault();
                window.location.href = item.getAttribute('href');
            }
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    dialog.addEventListener('close', () => {
        controller?.abort();
        window.clearTimeout(debounce);
    });

    input.addEventListener('input', () => {
        const query = input.value.trim();

        records = [];
        render(query);
        window.clearTimeout(debounce);

        if (query.length < 2 || !endpoint) {
            return;
        }

        render(query, true);
        debounce = window.setTimeout(() => {
            controller?.abort();
            controller = new AbortController();

            fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' },
                signal: controller.signal,
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(`Search failed: ${response.status}`);
                    }
                    return response.json();
                })
                .then((data) => {
                    records = (data.results || []).map((result) => ({
                        label: result.label,
                        meta: result.meta,
                        url: result.url,
                        type: result.type,
                        iconName: result.icon,
                    }));
                    render(input.value);
                })
                .catch((error) => {
                    if (error.name !== 'AbortError') {
                        render(input.value);
                    }
                });
        }, 180);
    });
}

function iconSvg(name) {
    const paths = {
        document: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-check': '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>',
        users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/>',
        calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        bell: '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        page: '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="9" x2="15" y2="9"/><line x1="9" y1="13" x2="15" y2="13"/>',
    };

    return `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.page}</svg>`;
}

/* --------------------------------------------------------------- flashes */

function initFlashDismiss() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.closest('[data-toast], [data-flash]');
            dismissToast(target);
        });
    });
}

function dismissToast(target) {
    if (!target) {
        return;
    }

    target.classList.add('is-leaving');
    window.setTimeout(() => target.remove(), 200);
}

function initToasts() {
    document.querySelectorAll('[data-toast][data-autodismiss]').forEach((toast) => {
        const delay = Number(toast.dataset.autodismiss) || 6000;
        let timer = null;

        const start = () => {
            timer = window.setTimeout(() => dismissToast(toast), delay);
        };

        toast.addEventListener('mouseenter', () => window.clearTimeout(timer));
        toast.addEventListener('focusin', () => window.clearTimeout(timer));
        toast.addEventListener('mouseleave', start);
        toast.addEventListener('focusout', start);

        start();
    });
}

/* ---------------------------------------------------------- confirmations */

function initConfirmations() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

/* ------------------------------------------------------- responsive tables */

function initResponsiveTables() {
    const tables = Array.from(document.querySelectorAll('.table')).filter((table) => {
        return !table.closest('.table-wrap--scroll') && !table.hasAttribute('data-no-stack');
    });

    if (!tables.length) {
        return;
    }

    tables.forEach((table) => {
        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []).map((cell) => {
            return cell.textContent.trim();
        });

        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.cells).forEach((cell, index) => {
                if (!cell.hasAttribute('data-label')) {
                    cell.setAttribute('data-label', headers[index] || 'Details');
                }
            });
        });
    });

    const media = window.matchMedia('(max-width: 720px)');
    const apply = () => {
        tables.forEach((table) => {
            table.classList.toggle('table--stacked', media.matches);
            table.closest('.table-wrap')?.classList.toggle('table-wrap--stacked', media.matches);
        });
    };

    apply();
    media.addEventListener('change', apply);
}

/* ---------------------------------------------------------------- modals */

function initModals() {
    let lastFocus = null;

    const open = (modal) => {
        if (!modal) {
            return;
        }

        lastFocus = document.activeElement;
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        window.setTimeout(() => modal.querySelector('input, select, textarea, button')?.focus(), 30);
    };

    const close = (modal) => {
        if (!modal) {
            return;
        }

        modal.classList.remove('open');
        document.body.style.overflow = '';

        if (lastFocus instanceof HTMLElement) {
            lastFocus.focus();
        }
    };

    document.querySelectorAll('[data-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            open(document.querySelector(trigger.dataset.modal));
        });
    });

    document.querySelectorAll('.modal').forEach((modal) => {
        // Portals keep the fixed overlay centred to the viewport even when the
        // page content uses an animated transform.
        document.body.appendChild(modal);

        modal.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', () => close(modal));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const modal = document.querySelector('.modal.open');
        if (modal) {
            close(modal);
        }
    });
}

/* ------------------------------------------------------ password reveal */

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const field = document.getElementById(button.dataset.passwordToggle);

            if (!field) {
                return;
            }

            const reveal = field.type === 'password';
            field.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.title = reveal ? 'Hide password' : 'Show password';
        });
    });
}

/* ------------------------------------------------------- client validation */

/**
 * Lightweight, accessible validation for forms marked [data-validate].
 *
 * Server-side validation remains the authority — this only gives the visitor
 * an inline answer before a round trip. Fields opt in individually:
 *
 *   required                - must not be empty
 *   type="email"            - must look like an address
 *   data-minlength="8"      - minimum length
 *   data-match="other-id"   - must equal another field (password confirmation)
 *
 * Errors are real <p role="alert"> nodes tied to the field with aria-invalid,
 * so screen readers announce the same message a sighted user sees.
 */
function initFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const fields = Array.from(form.querySelectorAll('input, textarea, select')).filter((field) => {
            return field.required || field.dataset.match || field.dataset.minlength;
        });

        if (fields.length === 0) {
            return;
        }

        const messageFor = (field) => {
            const value = field.value.trim();

            if (field.required && value === '') {
                return field.type === 'checkbox' ? 'Please tick this box.' : 'This field is required.';
            }

            if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                return 'Enter a valid email address.';
            }

            const min = Number(field.dataset.minlength || field.minLength || 0);
            if (min > 0 && value.length < min) {
                return `Use at least ${min} characters.`;
            }

            if (field.dataset.match) {
                const other = document.getElementById(field.dataset.match);

                if (other && field.value !== other.value) {
                    return 'The passwords do not match.';
                }
            }

            return '';
        };

        const clear = (field) => {
            const errorId = `${field.id}-client-error`;
            document.getElementById(errorId)?.remove();
            field.removeAttribute('aria-invalid');

            const describedBy = (field.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((id) => id !== '' && id !== errorId);

            if (describedBy.length > 0) {
                field.setAttribute('aria-describedby', describedBy.join(' '));
            } else {
                field.removeAttribute('aria-describedby');
            }
        };

        const show = (field, message) => {
            if (!field.id) {
                field.id = `field-${Math.random().toString(36).slice(2, 9)}`;
            }

            let error = document.getElementById(`${field.id}-client-error`);

            if (!error) {
                error = document.createElement('p');
                error.id = `${field.id}-client-error`;
                error.className = 'text-danger text-sm mt-1';
                error.setAttribute('role', 'alert');

                const anchor = field.closest('.password-field')
                    || (field.type === 'checkbox' ? field.closest('.checkbox') : null)
                    || field;

                anchor.after(error);
            }

            error.textContent = message;

            const describedBy = (field.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter(Boolean);

            if (!describedBy.includes(error.id)) {
                describedBy.push(error.id);
            }

            field.setAttribute('aria-describedby', describedBy.join(' '));
            field.setAttribute('aria-invalid', 'true');
        };

        const validate = (field) => {
            const message = messageFor(field);

            if (message) {
                show(field, message);
            } else {
                clear(field);
            }

            return message === '';
        };

        fields.forEach((field) => {
            field.addEventListener('blur', () => {
                // Only react to a field the visitor has actually filled in.
                // An untouched required field waits for submit, otherwise
                // merely tabbing through the page would flag everything.
                if (field.value.trim() !== '') {
                    validate(field);
                }
            });

            field.addEventListener('input', () => {
                if (document.getElementById(`${field.id}-client-error`)) {
                    validate(field);
                }

                // A password change also invalidates the "must match" check.
                fields
                    .filter((candidate) => candidate.dataset.match === field.id)
                    .forEach(validate);
            });
        });

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;

            fields.forEach((field) => {
                if (!validate(field) && firstInvalid === null) {
                    firstInvalid = field;
                }
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });
    });
}

/* --------------------------------------------------------- demo accounts */

function initDemoAccounts() {
    document.querySelectorAll('[data-demo-email]').forEach((button) => {
        button.addEventListener('click', () => {
            const email = document.getElementById('email');
            const password = document.getElementById('password');

            if (email) {
                email.value = button.dataset.demoEmail;
            }

            if (password) {
                password.value = 'password';
            }

            email?.focus();
        });
    });
}

/* ------------------------------------------------------------- counters */

function initCharacterCounter() {
    document.querySelectorAll('[data-counter-for]').forEach((output) => {
        const field = document.getElementById(output.dataset.counterFor);

        if (!field) {
            return;
        }

        const min = Number(output.dataset.min || 0);
        const update = () => {
            const length = field.value.trim().length;
            const words = field.value.trim() === '' ? 0 : field.value.trim().split(/\s+/).length;

            output.textContent = `${length} characters · ${words} words${min ? ` · minimum ${min}` : ''}`;
            output.classList.toggle('text-danger', min > 0 && length > 0 && length < min);
        };

        field.addEventListener('input', update);
        update();
    });
}

/* ----------------------------------------------------- proposal readiness */

function initProposalReadiness() {
    const form = document.querySelector('[data-readiness-form]');

    if (!form) {
        return;
    }

    const card = document.querySelector('[data-readiness]');
    const value = card?.querySelector('[data-readiness-value]');
    const meter = card?.querySelector('[data-readiness-meter]');
    const title = form.querySelector('[name="title"]');
    const abstract = form.querySelector('[name="abstract"]');
    const track = form.querySelector('[name="specialization_id"]');

    if (!card || !value) {
        return;
    }

    const update = () => {
        const checks = {
            title: (title?.value.trim().length || 0) >= 20 && (title?.value.trim().split(/\s+/).length || 0) >= 4,
            abstract: (abstract?.value.trim().length || 0) >= 150,
            track: Boolean(track?.value),
        };

        Object.entries(checks).forEach(([key, done]) => {
            const item = card.querySelector(`[data-check="${key}"]`);
            if (item) {
                item.dataset.done = String(done);
            }
        });

        const items = Array.from(card.querySelectorAll('[data-check]'));
        const done = items.filter((item) => item.dataset.done === 'true').length;
        const score = items.length === 0 ? 0 : Math.round((done / items.length) * 100);

        value.textContent = String(score);
        if (meter) {
            meter.style.width = `${score}%`;
            meter.className = `meter__fill ${score >= 100 ? 'meter__fill--success' : (score >= 50 ? '' : 'meter__fill--warning')}`;
        }
    };

    [title, abstract, track].forEach((field) => {
        field?.addEventListener('input', update);
        field?.addEventListener('change', update);
    });

    update();
}

/* ----------------------------------------------------- similarity preview */

function initSimilarityPreview() {
    const form = document.querySelector('[data-similarity-form]');

    if (!form) {
        return;
    }

    const input = form.querySelector('[data-similarity-input]');
    const panel = form.querySelector('[data-similarity-panel]');
    const endpoint = form.dataset.similarityEndpoint;
    const blockThreshold = Number(form.dataset.blockThreshold || 0.7);
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!input || !panel || !endpoint) {
        return;
    }

    let timer = null;
    let controller = null;

    const render = (data) => {
        if (!data.matches || data.matches.length === 0) {
            panel.innerHTML = `
                <div class="alert alert--success" role="status">
                    <div class="alert__body">
                        <div class="alert__title">No significant overlap found</div>
                        <div>This title does not resemble anything in the archive closely enough to warn about.</div>
                    </div>
                </div>`;
            return;
        }

        const rows = data.matches
            .slice(0, 4)
            .map((match) => {
                const tone = match.score >= blockThreshold ? '' : ' match__score--warn';
                return `
                    <div class="match">
                        <div class="match__score${tone}">${(match.score * 100).toFixed(0)}%</div>
                        <div>
                            <div class="match__title">${escapeHtml(match.title)}</div>
                            <div class="match__meta">${escapeHtml(match.meta || '')}</div>
                        </div>
                    </div>`;
            })
            .join('');

        const tone = data.verdict === 'block' ? 'danger' : 'warning';
        const heading = data.verdict === 'block'
            ? 'Too similar — submission will be refused'
            : 'Possible overlap — you will be asked to justify this';

        panel.innerHTML = `
            <div class="alert alert--${tone}" role="status">
                <div class="alert__body">
                    <div class="alert__title">${heading}</div>
                    <div>Closest match: ${(data.highest * 100).toFixed(0)}%.</div>
                </div>
            </div>
            <div>${rows}</div>`;
    };

    const check = () => {
        const title = input.value.trim();

        if (title.length < 8) {
            panel.innerHTML = '';
            return;
        }

        controller?.abort();
        controller = new AbortController();

        fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ title }),
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`Preview failed: ${response.status}`);
                }
                return response.json();
            })
            .then(render)
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    panel.innerHTML = '<p class="small muted">Live check unavailable. The title is still checked when you submit.</p>';
                }
            });
    };

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(check, 450);
    });
}

/* --------------------------------------------------------- queue polling */

export function initQueuePolling(termId) {
    const indicator = document.getElementById('queue-poll-indicator');
    const countAll = document.getElementById('queue-count-all');

    if (!indicator && !countAll) {
        return;
    }

    const endpoint = '/api/queue/status' + (termId ? '?term_id=' + termId : '');
    let pollTimer = null;
    let consecutiveErrors = 0;

    const poll = async () => {
        try {
            const response = await fetch(endpoint, {
                headers: { 'Accept': 'application/json' },
            });

            if (!response.ok) {
                throw new Error('Poll failed: ' + response.status);
            }

            const data = await response.json();
            consecutiveErrors = 0;

            if (countAll) {
                countAll.textContent = data.pending;
            }

            if (indicator) {
                indicator.textContent = 'Queue updated ' + new Date(data.fetched_at).toLocaleTimeString();
                indicator.style.display = 'block';
                setTimeout(() => { indicator.style.display = 'none'; }, 3000);
            }
        } catch (error) {
            consecutiveErrors++;
            if (consecutiveErrors >= 3) {
                stop();
            }
        }

        if (pollTimer) {
            pollTimer = setTimeout(poll, 15000);
        }
    };

    const start = () => {
        if (document.visibilityState === 'visible') {
            poll();
        }
    };

    const stop = () => {
        if (pollTimer) {
            clearTimeout(pollTimer);
            pollTimer = null;
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            start();
        } else {
            stop();
        }
    });

    start();
}

function initQueueFromPage() {
    const queue = document.querySelector('[data-queue-term]');

    if (queue) {
        initQueuePolling(queue.dataset.queueTerm || null);
    }
}

/* Destructive actions ask first. The message lives in data-confirm so the
 * markup needs no inline event handler, which the CSP would block. A form
 * carrying the attribute is confirmed on submit instead, so Enter and the
 * submit button share one prompt. */
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');

    if (!trigger || trigger.tagName === 'FORM') {
        return;
    }

    if (!window.confirm(trigger.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
});

/* Filter selects that apply immediately instead of waiting for a button. */
document.addEventListener('change', (event) => {
    const control = event.target.closest('[data-autosubmit]');

    if (control && control.form) {
        control.form.submit();
    }
});

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
