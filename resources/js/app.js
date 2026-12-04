/*
 * ThesisHub — progressive enhancement only.
 *
 * Every screen works without this file: forms post normally, navigation is
 * plain links, and the similarity panel is an aid rather than the gate (the
 * server refuses a duplicate on submit regardless of what the browser shows).
 */

const onReady = (fn) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
    } else {
        fn();
    }
};

onReady(() => {
    initSidebar();
    initSidebarCollapse();
    initFlashDismiss();
    initConfirmations();
    initCharacterCounter();
    initSimilarityPreview();
});

/* ------------------------------------------------------------------ nav */

function initSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const toggle = document.querySelector('[data-sidebar-toggle]');

    if (!sidebar || !toggle) {
        return;
    }

    let scrim = null;

    const close = () => {
        sidebar.dataset.open = 'false';
        toggle.setAttribute('aria-expanded', 'false');
        scrim?.remove();
        scrim = null;
        toggle.focus();
    };

    const open = () => {
        sidebar.dataset.open = 'true';
        toggle.setAttribute('aria-expanded', 'true');

        scrim = document.createElement('div');
        scrim.className = 'sidebar-scrim';
        scrim.addEventListener('click', close);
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

/* --------------------------------------------------------------- flashes */

function initFlashDismiss() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.closest('[data-flash]');
            target?.remove();
        });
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
            output.textContent = `${length} characters${min ? ` · minimum ${min}` : ''}`;
            output.classList.toggle('text-danger', min > 0 && length > 0 && length < min);
        };

        field.addEventListener('input', update);
        update();
    });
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
                const tone = match.score >= 0.7 ? '' : ' match__score--warn';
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
    const statusCounts = {
        submitted: document.getElementById('queue-count-submitted'),
        under_review: document.getElementById('queue-count-under_review'),
        approved: document.getElementById('queue-count-approved'),
        rejected: document.getElementById('queue-count-rejected'),
        revision: document.getElementById('queue-count-revision'),
        draft: document.getElementById('queue-count-draft'),
    };

    if (!countAll && Object.values(statusCounts).every(c => !c)) {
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

/* Boot page-specific behaviour from data attributes so no page needs an
 * inline module (the Content Security Policy only allows nonce'd scripts). */
document.addEventListener('DOMContentLoaded', () => {
    const queue = document.querySelector('[data-queue-term]');

    if (queue) {
        initQueuePolling(queue.dataset.queueTerm || null);
    }
});

/* Destructive actions ask first. The message lives in data-confirm so the
 * markup needs no inline event handler, which the CSP would block. */
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');

    if (trigger && !window.confirm(trigger.dataset.confirm)) {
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