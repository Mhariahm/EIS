import { trapFocus } from './focus';

export function initProgramDialog() {
    const popup = document.getElementById('popup');
    if (!popup) return;

    const title = popup.querySelector('.popup-title');
    const description = popup.querySelector('.popup-description');
    const image = popup.querySelector('.program-popup-img');
    const closeButton = popup.querySelector('.popup-close');
    const background = [...document.body.children].filter((element) => element !== popup);
    let opener = null;

    const isOpen = () => popup.classList.contains('active');

    const open = (card) => {
        const { title: heading, description: text, image: source } = card.querySelector('.program-details').dataset;
        title.textContent = heading;
        description.textContent = text;
        image.hidden = !source;
        if (source) image.src = source;

        opener = card;
        popup.classList.add('active');
        document.body.style.overflow = 'hidden';
        // Le reste de la page n'est plus accessible au clavier ni aux lecteurs d'écran.
        background.forEach((element) => { element.inert = true; });
        closeButton.focus();
    };

    const close = (restoreFocus = true) => {
        if (!isOpen()) return;
        popup.classList.remove('active');
        document.body.style.overflow = '';
        background.forEach((element) => { element.inert = false; });
        if (restoreFocus) opener?.focus();
        opener = null;
    };

    document.querySelectorAll('.program-card').forEach((card) => {
        card.addEventListener('click', () => open(card));
        card.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open(card);
            }
        });
    });

    closeButton.addEventListener('click', () => close());
    popup.querySelector('.popup-backdrop').addEventListener('click', () => close());
    // Phase de capture : la page doit être réactivée avant le défilement vers le contact.
    popup.querySelector('.popup-cta')?.addEventListener('click', () => close(false), { capture: true });

    document.addEventListener('keydown', (event) => {
        if (!isOpen()) return;
        if (event.key === 'Escape') close();
        else trapFocus(popup, event);
    });
}
