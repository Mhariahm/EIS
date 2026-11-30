// Le formulaire fonctionne sans JavaScript. Ce script adapte seulement le bouton
// et évite les envois en double.
export function initContactForm() {
    const form = document.querySelector('.contact-form');
    if (!form) return;

    const button = document.getElementById('submit-btn');
    const icon = document.getElementById('submit-icon');
    const text = document.getElementById('submit-text');
    const channels = form.querySelectorAll('input[name="channel"]');

    const update = () => {
        const isWhatsApp = form.querySelector('input[name="channel"]:checked')?.value === 'whatsapp';
        icon.className = isWhatsApp ? 'fab fa-whatsapp' : 'fas fa-envelope';
        text.textContent = isWhatsApp ? form.dataset.whatsapp : form.dataset.email;
        button.className = `submit-btn ${isWhatsApp ? 'whatsapp-btn' : 'email-btn'}`;
    };

    channels.forEach((channel) => channel.addEventListener('change', update));
    update();

    form.addEventListener('submit', () => {
        button.disabled = true;
        text.textContent = form.dataset.sending;
    });

    // Retour arrière : le navigateur peut réafficher la page avec le bouton bloqué.
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        update();
    });
}
