/*
 * Public landing page behaviour.
 *
 * Navigation and reveal-on-scroll are the only enhancements. Every section is
 * plain markup, so the page is fully readable with JavaScript disabled.
 */

const onReady = (fn) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fn);
    } else {
        fn();
    }
};

onReady(() => {
    initLandingNav();
    initReveal();
});

function initLandingNav() {
    const nav = document.querySelector('[data-landing-nav]');
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');

    if (!nav) {
        return;
    }

    const update = () => {
        nav.classList.toggle('is-scrolled', window.scrollY > 16);
    };

    update();
    window.addEventListener('scroll', update, { passive: true });

    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.dataset.open === 'true';
            menu.dataset.open = String(!open);
            toggle.setAttribute('aria-expanded', String(!open));
        });

        menu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                menu.dataset.open = 'false';
                toggle.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-landing-nav]')) {
                menu.dataset.open = 'false';
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
}

function initReveal() {
    const targets = document.querySelectorAll('[data-reveal]');

    if (targets.length === 0) {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        targets.forEach((target) => target.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px' });

    targets.forEach((target) => observer.observe(target));
}
