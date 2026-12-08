const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Toggle the sticky header treatment and the reading progress bar.
 */
const header = document.querySelector('[data-site-header]');
const progressBar = document.querySelector('[data-scroll-progress]');

const updateScrollState = () => {
    const scrolled = window.scrollY > 12;

    if (header) {
        header.classList.toggle('shadow-[0_18px_40px_-30px_rgba(16,17,20,0.55)]', scrolled);
        header.classList.toggle('border-line', scrolled);
        header.classList.toggle('border-transparent', ! scrolled);
    }

    if (progressBar) {
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = scrollable > 0 ? Math.min(window.scrollY / scrollable, 1) : 0;

        progressBar.style.transform = `scaleX(${ratio})`;
    }
};

/**
 * Gently move decorative layers while the page scrolls.
 */
const parallaxLayers = Array.from(document.querySelectorAll('[data-parallax]'));

const updateParallax = () => {
    if (prefersReducedMotion) {
        return;
    }

    parallaxLayers.forEach((layer) => {
        const speed = Number.parseFloat(layer.dataset.parallax ?? '0.1');
        const rect = layer.getBoundingClientRect();
        const distance = rect.top + rect.height / 2 - window.innerHeight / 2;

        layer.style.transform = `translate3d(0, ${(distance * -speed).toFixed(2)}px, 0)`;
    });
};

let ticking = false;

window.addEventListener(
    'scroll',
    () => {
        if (ticking) {
            return;
        }

        ticking = true;

        window.requestAnimationFrame(() => {
            updateScrollState();
            updateParallax();
            ticking = false;
        });
    },
    { passive: true },
);

updateScrollState();
updateParallax();

/**
 * Reveal sections as they enter the viewport.
 */
const revealElements = document.querySelectorAll('[data-reveal]');

if (prefersReducedMotion || ! ('IntersectionObserver' in window)) {
    revealElements.forEach((element) => element.classList.add('is-revealed'));
} else {
    const observer = new IntersectionObserver(
        (entries, instance) => {
            entries.forEach((entry) => {
                if (! entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                instance.unobserve(entry.target);
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -8% 0px' },
    );

    revealElements.forEach((element) => observer.observe(element));
}

/**
 * Mobile navigation.
 */
const menuToggle = document.querySelector('[data-menu-toggle]');
const menuPanel = document.querySelector('[data-menu-panel]');

if (menuToggle && menuPanel) {
    const iconOpen = menuToggle.querySelector('[data-menu-icon="open"]');
    const iconClose = menuToggle.querySelector('[data-menu-icon="close"]');

    const setMenuState = (isOpen) => {
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuPanel.classList.toggle('hidden', ! isOpen);
        iconOpen?.classList.toggle('hidden', isOpen);
        iconClose?.classList.toggle('hidden', ! isOpen);
    };

    menuToggle.addEventListener('click', () => {
        setMenuState(menuToggle.getAttribute('aria-expanded') !== 'true');
    });

    menuPanel.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setMenuState(false));
    });
}
