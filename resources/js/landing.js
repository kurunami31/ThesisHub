/*
 * Public landing page behaviour.
 *
 * The 3D model is the only part that needs WebGL. Navigation, reveal-on-scroll
 * and the section links all work without it, and the page is readable with
 * JavaScript disabled because every section is plain markup.
 */

import { initHero3D } from './hero3d';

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
    initHero3D();
});

function initLandingNav() {
    const nav = document.querySelector('[data-landing-nav]');
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');

    if (!nav) {
        return;
    }

    const update = () => {
        nav.classList.toggle('is-scrolled', window.scrollY > 24);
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
