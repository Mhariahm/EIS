const selectors = [
    '.program-card', '.news-card', '.about-container', '.testimonial-container',
    '.calendar-card', '.semester-card', '.holiday-category', '.exam-period',
    '.step-card', '.grade-card', '.requirement-category',
].join(',');

export function initReveal() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) entry.target.classList.add('animate-in');
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll(selectors).forEach((element) => observer.observe(element));
}
