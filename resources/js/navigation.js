export function initNavigation() {
    // Défilement fluide, sauf si le visiteur préfère limiter les animations.
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const id = anchor.getAttribute('href').slice(1);
            const target = id && document.getElementById(id);
            if (!target) return;

            event.preventDefault();
            target.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
            // Le clavier continue à partir de la section choisie.
            if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
            window.history.replaceState(null, '', `#${id}`);
        });
    });

    const button = document.querySelector('.hamburger');
    const menu = document.querySelector('.nav-menu');

    const toggle = (open) => {
        button.classList.toggle('active', open);
        menu.classList.toggle('active', open);
        button.setAttribute('aria-expanded', String(open));
    };

    button.addEventListener('click', () => toggle(!menu.classList.contains('active')));
    document.querySelectorAll('.nav-link').forEach((link) => link.addEventListener('click', () => toggle(false)));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.classList.contains('active')) {
            toggle(false);
            button.focus();
        }
    });
}
