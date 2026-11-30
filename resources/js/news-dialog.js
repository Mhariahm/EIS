export function initNewsDialog() {
    if (!document.getElementById('news-modal')) return;

    const newsModal = document.getElementById('news-modal');
    const newsModalClose = document.querySelector('.news-modal-close');
    const newsModalCloseBtn = document.querySelector('.news-modal-close-btn');
    const newsModalBackdrop = document.querySelector('.news-modal-backdrop');

    // Function to open news modal
    function openNewsModal(newsCard) {
        const newsDetails = newsCard.querySelector('.news-details');
        if (!newsDetails) return;

        // Get data from news card
        const title = newsDetails.getAttribute('data-title');
        const date = newsDetails.getAttribute('data-date');
        const category = newsDetails.getAttribute('data-category');
        const image = newsDetails.getAttribute('data-image');
        const content = newsDetails.getAttribute('data-content');

        // Update modal content
        document.querySelector('.news-modal-img').src = image;
        document.querySelector('.news-modal-img').alt = title;
        document.querySelector('.news-modal-badge').textContent = category;
        document.querySelector('.date-text').textContent = date;
        document.querySelector('.news-modal-category').textContent = category;
        document.querySelector('.news-modal-heading').textContent = title;
        document.querySelector('.news-modal-description').textContent = content;

        // Show modal
        newsModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    // Function to close news modal
    function closeNewsModal() {
        newsModal.classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    // Add event listeners to news links
    document.querySelectorAll('[data-modal="news-modal"]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const newsCard = this.closest('.news-card');
            openNewsModal(newsCard);
        });
    });

    // Close modal event listeners
    newsModalClose.addEventListener('click', closeNewsModal);
    newsModalCloseBtn.addEventListener('click', closeNewsModal);
    newsModalBackdrop.addEventListener('click', closeNewsModal);

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && newsModal.classList.contains('active')) {
            closeNewsModal();
        }
    });
}
