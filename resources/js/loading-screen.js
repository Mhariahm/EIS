export function initLoadingScreen() {
    const screen = document.getElementById('loading-screen');
    if (!screen) return;

    const hide = () => {
        setTimeout(() => {
            screen.style.opacity = '0';
            setTimeout(() => {
                screen.style.display = 'none';
            }, Number(screen.dataset.fade));
        }, Number(screen.dataset.delay));
    };

    if (document.readyState === 'complete') {
        hide();
    } else {
        window.addEventListener('load', hide);
    }
}
