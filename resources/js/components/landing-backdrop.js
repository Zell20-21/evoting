const photos = Array.from(document.querySelectorAll('[data-backdrop-photo]'));

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (photos.length > 1 && !prefersReducedMotion) {
    // Two neighbours cross-blend inside every segment. Their opacities always
    // add up to 1, so the layer never dips to bare surface between photos.
    const BLEND = 0.28;

    let target = 0;
    let current = 0;
    let frame = 0;

    const paint = () => {
        const scaled = current * (photos.length - 1);
        const segment = Math.min(photos.length - 2, Math.floor(scaled));
        const progress = scaled - segment;

        const raw = progress <= 1 - BLEND ? 0 : (progress - (1 - BLEND)) / BLEND;
        const eased = raw * raw * (3 - 2 * raw);

        photos.forEach((photo, index) => {
            let opacity = 0;

            if (index === segment) {
                opacity = 1 - eased;
            } else if (index === segment + 1) {
                opacity = eased;
            }

            photo.style.opacity = opacity.toFixed(3);
        });
    };

    const tick = () => {
        current += (target - current) * 0.12;

        if (Math.abs(target - current) < 0.001) {
            current = target;
            paint();
            frame = 0;
            return;
        }

        paint();
        frame = requestAnimationFrame(tick);
    };

    const updateTarget = () => {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        target = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;

        if (!frame) {
            frame = requestAnimationFrame(tick);
        }
    };

    updateTarget();
    window.addEventListener('scroll', updateTarget, { passive: true });
    window.addEventListener('resize', updateTarget);

    paint();
}