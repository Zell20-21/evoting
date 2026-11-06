(function () {
    'use strict';

    const header = document.getElementById('site-header');

    initMobileMenu();
    initNavSpy();

    function initMobileMenu() {
        const button = document.getElementById('mobileMenuBtn');
        const menu = document.getElementById('mobileMenu');

        if (!button || !menu) {
            return;
        }

        function setExpanded(expanded) {
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            if (expanded) {
                menu.classList.remove('hidden');
                requestAnimationFrame(function () {
                    menu.classList.remove('opacity-0', 'scale-95');
                    menu.classList.add('opacity-100', 'scale-100');
                });
            } else {
                menu.classList.remove('opacity-100', 'scale-100');
                menu.classList.add('opacity-0', 'scale-95');
                setTimeout(function () {
                    if (button.getAttribute('aria-expanded') === 'false') {
                        menu.classList.add('hidden');
                    }
                }, 150);
            }
        }

        button.addEventListener('click', function () {
            setExpanded(menu.classList.contains('hidden'));
        });

        menu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setExpanded(false);
            });
        });

        document.addEventListener('click', function (event) {
            if (menu.classList.contains('hidden')) {
                return;
            }

            if (button.contains(event.target) || menu.contains(event.target)) {
                return;
            }

            setExpanded(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setExpanded(false);
            }
        });

        window.matchMedia('(min-width: 1024px)').addEventListener('change', function (event) {
            if (event.matches) {
                setExpanded(false);
            }
        });
    }

    function initNavSpy() {
        const nav = document.querySelector('nav[aria-label="Navigasi Utama"]');
        const indicator = document.getElementById('navIndicator');

        if (!nav || !indicator) {
            return;
        }

        const links = Array.from(nav.querySelectorAll('[data-nav-link]'));
        const entries = links
            .map(function (link) {
                return { link: link, section: document.getElementById(link.getAttribute('data-nav')) };
            })
            .filter(function (entry) {
                return entry.section;
            });

        if (!entries.length) {
            return;
        }

        let activeLink = null;
        let frame = null;

        function paint(link) {
            indicator.style.width = link.offsetWidth + 'px';
            indicator.style.transform = 'translateX(' + link.offsetLeft + 'px)';
        }

        function setActive(link) {
            links.forEach(function (item) {
                const isActive = item === link;
                item.classList.toggle('active', isActive);
                item.classList.toggle('text-primary', isActive);
                item.classList.toggle('text-on-surface-variant', !isActive);

                if (isActive) {
                    item.setAttribute('aria-current', 'page');
                } else {
                    item.removeAttribute('aria-current');
                }
            });

            activeLink = link;
            paint(link);
        }

        function update() {
            const offset = (header ? header.offsetHeight : 0) + 24;
            let candidate = entries[0].link;

            entries.forEach(function (entry) {
                if (entry.section.getBoundingClientRect().top <= offset) {
                    candidate = entry.link;
                }
            });

            const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
            if (atBottom) {
                candidate = entries[entries.length - 1].link;
            }

            if (candidate !== activeLink) {
                setActive(candidate);
            }
        }

        function requestUpdate() {
            if (frame !== null) {
                return;
            }

            frame = window.requestAnimationFrame(function () {
                frame = null;
                update();
            });
        }

        const hashLink = links.find(function (link) {
            return '#' + link.getAttribute('data-nav') === window.location.hash;
        });

        if (hashLink) {
            setActive(hashLink);
        } else {
            update();
        }

        window.addEventListener('scroll', requestUpdate, { passive: true });
        window.addEventListener('resize', function () {
            requestUpdate();

            if (activeLink) {
                paint(activeLink);
            }
        });
        window.addEventListener('hashchange', function () {
            const target = links.find(function (link) {
                return '#' + link.getAttribute('data-nav') === window.location.hash;
            });

            if (target) {
                setActive(target);
            } else {
                requestUpdate();
            }
        });

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                if (activeLink) {
                    paint(activeLink);
                }
            });
        }
    }
})();
