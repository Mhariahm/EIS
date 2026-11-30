export function initProgramDialog() {
    if (!document.getElementById('popup')) return;

    const programCards = document.querySelectorAll('.program-card');
                const popup = document.getElementById('popup');
                const popupClose = document.querySelector('.popup-close');
                const popupTitle = document.querySelector('.popup-title');
                const popupDescription = document.querySelector('.popup-description');
                const popupImage = document.querySelector('.program-popup-img');

                programCards.forEach(card => {
                    card.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });

        card.addEventListener('click', function() {
                        const details = this.querySelector('.program-details');
                        const title = details.getAttribute('data-title');
                        const description = details.getAttribute('data-description');
                        const image = details.getAttribute('data-image');

                    popupTitle.textContent = title;
                        popupDescription.textContent = description;
                        popupImage.hidden = !image;
        if (image) popupImage.src = image;
                        popupImage.alt = title;

                        popup.classList.add('active');
                        document.body.style.overflow = 'hidden';
                  });
                });

                // Close popup
                function closePopup() {
                    popup.classList.remove('active');
                    document.body.style.overflow = 'auto';
                }

                popupClose.addEventListener('click', closePopup);
                document.querySelector('.popup-backdrop').addEventListener('click', closePopup);

                // Close popup with Escape key
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && popup.classList.contains('active')) {
                        closePopup();
                    }
                });
}
