// Comportement du site statique : rien n'est encore enregistré (lot 5).
export function initNewsletter() {
    const form = document.querySelector('.newsletter-form');
    if (!form) return;

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!form.querySelector('input[type="email"]').value) return;

        const button = form.querySelector('button');
        button.innerHTML = '<i class="fas fa-check"></i>';
        setTimeout(() => {
            form.reset();
            button.innerHTML = '<i class="fas fa-paper-plane"></i>';
        }, 2000);
    });
}
