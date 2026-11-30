export function initCalendarTabs() {
    const tabs = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.calendar-content');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((other) => other.classList.toggle('active', other === tab));
            panels.forEach((panel) => {
                panel.style.display = panel.id === tab.dataset.tab ? 'block' : 'none';
            });
        });
    });
}
