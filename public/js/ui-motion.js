/**
 * Animasi UI YeneRo
 * - Motion: animasi masuk card (scroll reveal) + efek hover.
 * - Lenis: smooth scroll halaman.
 *
 * Elemen yang dianimasikan cukup diberi atribut:
 * - data-motion-card  -> animasi masuk saat terlihat di viewport
 * - data-motion-hover -> efek angkat saat kursor di atas card
 */
(() => {
    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    root.classList.add('motion-ui');

    const style = document.createElement('style');
    style.textContent = `
        html.lenis,
        html.lenis body {
            height: auto;
        }
        .lenis.lenis-smooth {
            scroll-behavior: auto !important;
        }
        .lenis.lenis-stopped {
            overflow: hidden;
        }
    `;
    document.head.appendChild(style);

    if (prefersReducedMotion) {
        root.classList.remove('motion-ui');
        return;
    }

    const motion = window.Motion;
    const Lenis = window.Lenis;

    // ---------------------------------------------------------------- Lenis
    if (Lenis) {
        const lenis = new Lenis({
            duration: 1.1,
            smoothWheel: true,
            wheelMultiplier: 1,
            touchMultiplier: 1.4,
        });

        const raf = (time) => {
            lenis.raf(time);
            requestAnimationFrame(raf);
        };
        requestAnimationFrame(raf);

        // Smooth scroll untuk tautan anchor di dalam halaman.
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href^="#"]');
            if (!link) {
                return;
            }

            const hash = link.getAttribute('href');
            if (!hash || hash === '#') {
                return;
            }

            const target = document.querySelector(hash);
            if (!target) {
                return;
            }

            event.preventDefault();
            lenis.scrollTo(target, { offset: -80, duration: 1.1 });
        });

        window.lenis = lenis;
    }

    if (!motion) {
        root.classList.remove('motion-ui');
        return;
    }

    const { animate, inView, hover } = motion;
    let cardIndex = 0;

    const revealCard = (element) => {
        animate(
            element,
            {
                opacity: [0, 1],
                y: [28, 0],
                scale: [0.97, 1],
            },
            {
                duration: 0.6,
                delay: Math.min(cardIndex++ * 0.06, 0.3),
                ease: [0.22, 1, 0.36, 1],
            },
        );
    };

    const bindHover = (element) => {
        if (!canHover || element.dataset.motionHoverBound) {
            return;
        }
        element.dataset.motionHoverBound = 'true';

        hover(
            element,
            () => animate(element, { y: -8, scale: 1.015 }, { duration: 0.28, ease: 'ease-out' }),
            () => animate(element, { y: 0, scale: 1 }, { duration: 0.35, ease: 'ease-out' }),
        );
    };

    const observeCard = (element) => {
        if (element.dataset.motionCardBound) {
            return;
        }
        element.dataset.motionCardBound = 'true';

        // Sembunyikan awal lewat inline style agar tetap terlihat jika JS gagal.
        element.style.opacity = '0';
        element.style.transform = 'translateY(28px) scale(0.97)';

        const revealWhenVisible = () => {
            const rect = element.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                if (!element.dataset.motionShown) {
                    element.dataset.motionShown = 'true';
                    revealCard(element);
                }
                return true;
            }
            return false;
        };

        if (!revealWhenVisible()) {
            inView(
                element,
                () => {
                    if (element.dataset.motionShown) {
                        return;
                    }
                    element.dataset.motionShown = 'true';
                    revealCard(element);
                },
                { amount: 0.15, margin: '0px 0px -60px 0px' },
            );
        }
    };

    const scan = () => {
        document.querySelectorAll('[data-motion-card]').forEach(observeCard);
        document.querySelectorAll('[data-motion-hover]').forEach(bindHover);
    };

    scan();

    // Card dari Alpine (x-for / x-if) baru dibuat setelah halaman siap.
    document.addEventListener('alpine:initialized', () => setTimeout(scan, 0));

    new MutationObserver(scan).observe(document.body, {
        childList: true,
        subtree: true,
    });

    // Cadangan: pastikan card yang terlihat di viewport tidak tetap tak terlihat.
    setTimeout(() => {
        document.querySelectorAll('[data-motion-card]').forEach((element) => {
            if (element.dataset.motionShown) {
                return;
            }
            const rect = element.getBoundingClientRect();
            const inViewport = rect.top < window.innerHeight && rect.bottom > 0;
            if (inViewport) {
                element.style.opacity = '1';
                element.style.transform = '';
                element.dataset.motionShown = 'true';
            }
        });
    }, 2500);
})();
