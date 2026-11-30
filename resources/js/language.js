import { translations } from './translations';

export function initLanguage() {
    // Seul l'accueil a un sélecteur de langue pour l'instant.
    if (!document.querySelector('.lang-btn')) return;

    let currentLanguage = localStorage.getItem('language') || 'en';

                // Language switching functionality
                function switchLanguage(lang) {
                    currentLanguage = lang;
                    localStorage.setItem('language', lang);

                    // Update all translatable elements
                    document.querySelectorAll('[data-translate]').forEach(element => {
                        const key = element.getAttribute('data-translate');
                        if (translations[lang] && translations[lang][key]) {
                            element.textContent = translations[lang][key];
                        }
                    });

                    // Textes saisis dans l'administration
                    document.querySelectorAll('[data-text-fr]').forEach(element => {
                        element.textContent = lang === 'fr' ? element.dataset.textFr : element.dataset.textEn;
                    });

                    // Update placeholders
                    document.querySelectorAll('[data-translate-placeholder]').forEach(element => {
                        const key = element.getAttribute('data-translate-placeholder');
                        if (translations[lang] && translations[lang][key]) {
                            element.placeholder = translations[lang][key];
                        }
                    });

                    // Update language switcher buttons
                    document.querySelectorAll('.lang-btn').forEach(btn => {
                        btn.classList.remove('active');
                    });
                    document.querySelector(`[data-lang="${lang}"]`).classList.add('active');

                    // Update page direction for Arabic if needed
                    if (lang === 'ar') {
                        document.documentElement.dir = 'rtl';
                        document.documentElement.lang = 'ar';
                    } else {
                        document.documentElement.dir = 'ltr';
                        document.documentElement.lang = lang;
                    }
                }

                // Initialize language
                switchLanguage(currentLanguage);

                // Add event listeners to language switcher buttons
                document.querySelectorAll('.lang-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const lang = this.getAttribute('data-lang');
                        switchLanguage(lang);
                    });
                });
}
