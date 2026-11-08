const container = document.querySelector('[data-hero-background]');
const photos = container ? Array.from(container.querySelectorAll('[data-hero-photo]')) : [];
const dots = container ? Array.from(container.querySelectorAll('[data-hero-dot]')) : [];
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const INTERVAL_MS = 6000;
const TRANSITION_MS = 1400;

// Warm the off-screen photos after the first paint so the first auto-rotation
// never paints a not-yet-decoded image.
photos.slice(1).forEach((photo) => {
    if (photo.complete && photo.naturalWidth > 0) {
        return;
    }
    const preload = new Image();
    preload.decoding = 'async';
    preload.src = photo.currentSrc || photo.src;
});

if (container && photos.length > 1) {
    let activeIndex = 0;
    let rafId = 0;
    let intervalId = 0;
    let startedAt = 0;

    const activate = (index) => {
        activeIndex = ((index % photos.length) + photos.length) % photos.length;

        photos.forEach((photo, i) => {
            const isActive = i === activeIndex;
            photo.classList.toggle('is-active', isActive);
            photo.classList.toggle('is-leaving', isActive === false && photo.classList.contains('is-active') === false && i === activeIndex - 1);
            if (isActive) {
                photo.classList.remove('is-entering');
                void photo.offsetWidth;
                photo.classList.add('is-entering');
            }
        });

        dots.forEach((dot, i) => dot.classList.toggle('is-active', i === activeIndex));
    };

    const step = () => {
        if (prefersReducedMotion) {
            return;
        }
        activate(activeIndex + 1);
    };

    const cancelLoop = () => {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }
        if (intervalId) {
            clearInterval(intervalId);
            intervalId = 0;
        }
    };

    const startLoop = () => {
        cancelLoop();
        if (prefersReducedMotion) {
            return;
        }
        startedAt = performance.now();
        intervalId = window.setInterval(step, INTERVAL_MS);

        const ticker = () => {
            const elapsed = performance.now() - startedAt;
            const progress = Math.min(1, elapsed / TRANSITION_MS);
            const eased = progress * progress * (3 - 2 * progress);

            photos.forEach((photo, i) => {
                let scale = 1.08;
                let drift = 0;

                if (i === activeIndex && elapsed < TRANSITION_MS) {
                    scale = 1.14 - eased * 0.06;
                    drift = (1 - eased) * 1.2;
                } else if (i === activeIndex - 1 && elapsed < TRANSITION_MS) {
                    scale = 1.08 + eased * 0.04;
                    drift = eased * -1.2;
                }

                photo.style.transform =
                    'scale(' + scale.toFixed(3) + ') translateY(' + drift.toFixed(2) + '%)';
            });

            if (elapsed < TRANSITION_MS) {
                rafId = requestAnimationFrame(ticker);
            } else {
                rafId = 0;
            }
        };
        rafId = requestAnimationFrame(ticker);
    };

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            activate(i);
            startLoop();
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            cancelLoop();
        } else {
            startLoop();
        }
    });

    activate(0);
    startLoop();
}
