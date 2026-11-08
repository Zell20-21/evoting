/**
 * ==============================================================================
 * Landing Scroll-Reveal Engine (F2-F11 + footer)
 * Target File: resources/js/components/scroll-reveal.js
 *
 * One-shot, staggered entry motion for landing sections and the institutional
 * footer. House pattern:
 * - Progressive enhancement: content is visible by default; JS adds .reveal-ready
 *   to <body> only when [data-reveal] targets exist, IntersectionObserver exists
 *   AND motion is allowed. Nothing is ever hidden if scripts fail or observers
 *   never run.
 * - transform/opacity only; no layout properties, no scroll handlers.
 * - prefers-reduced-motion is honored twice: JS gate here + CSS media query.
 * ==============================================================================
 */

(function () {
    'use strict';

    function initScrollReveal() {
        const targets = document.querySelectorAll('[data-reveal]');
        if (!targets.length) return;

        // Reduced motion: leave every element in its final, visible state.
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        // No IntersectionObserver (very old browsers): keep content visible.
        if (typeof IntersectionObserver === 'undefined') return;

        // Opt the document into motion only now that everything is verified.
        // The CSS scope .reveal-ready [data-reveal] matches nothing on pages
        // without data-reveal attributes (admin, login, booth).
        document.body.classList.add('reveal-ready');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                const el = entry.target;

                // Stagger siblings that share a [data-reveal-group] parent,
                // e.g. KPI cards, security pillars, FAQ items.
                const parent = el.closest('[data-reveal-group]');
                if (parent && !parent.__revealIndexed) {
                    parent.__revealIndexed = true;
                    Array.prototype.forEach.call(
                        parent.querySelectorAll('[data-reveal]'),
                        (node, index) => {
                            node.style.setProperty('--reveal-delay', `${index * 90}ms`);
                        }
                    );
                }

                el.classList.add('is-visible');
                observer.unobserve(el); // one-shot: never replay on scroll-back
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });

        Array.prototype.forEach.call(targets, (el) => observer.observe(el));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScrollReveal);
    } else {
        initScrollReveal();
    }
})();
