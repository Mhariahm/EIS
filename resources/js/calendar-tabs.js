export function initCalendarTabs() {
    const list = document.querySelector('.calendar-tabs');
    if (!list) return;

    const tabs = [...list.querySelectorAll('.tab-btn')];
    const panelOf = (tab) => document.getElementById(tab.dataset.tab);

    // Les rôles sont ajoutés ici : sans JavaScript, toutes les sections sont visibles.
    list.setAttribute('role', 'tablist');
    tabs.forEach((tab) => {
        const panel = panelOf(tab);
        tab.id = `tab-${tab.dataset.tab}`;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
    });

    const select = (selected) => {
        tabs.forEach((tab) => {
            const isSelected = tab === selected;
            tab.classList.toggle('active', isSelected);
            tab.setAttribute('aria-selected', String(isSelected));
            tab.tabIndex = isSelected ? 0 : -1;
            panelOf(tab).style.display = isSelected ? 'block' : 'none';
        });
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (event) => {
            const target = {
                ArrowRight: tabs[(index + 1) % tabs.length],
                ArrowLeft: tabs[(index - 1 + tabs.length) % tabs.length],
                Home: tabs[0],
                End: tabs[tabs.length - 1],
            }[event.key];

            if (target) {
                event.preventDefault();
                select(target);
                target.focus();
            }
        });
    });

    select(tabs.find((tab) => tab.classList.contains('active')) ?? tabs[0]);
}
