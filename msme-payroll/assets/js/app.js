function exportTableToCSV(tableId, filename) {
    const rows = document.querySelectorAll(`#${tableId} tr`);
    const csv = [];
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const data = Array.from(cols).map(col => `"${col.innerText.replace(/"/g, '""')}"`);
        csv.push(data.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
}

document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const toggle = document.querySelector('.menu-toggle');
    const fullscreenButton = document.querySelector('.fullscreen-toggle');

    if (!body || !toggle) {
        return;
    }

    const mobileQuery = window.matchMedia('(max-width: 960px)');
    const storageKey = 'tangypay-sidebar-collapsed';

    const syncSidebarState = () => {
        if (mobileQuery.matches) {
            body.classList.remove('sidebar-collapsed');
            body.classList.remove('sidebar-open');
            return;
        }

        const collapsed = window.localStorage.getItem(storageKey) === 'true';
        body.classList.toggle('sidebar-collapsed', collapsed);
        body.classList.add('sidebar-open');
    };

    syncSidebarState();

    toggle.addEventListener('click', () => {
        if (mobileQuery.matches) {
            body.classList.toggle('sidebar-open');
            return;
        }

        const nextCollapsed = !body.classList.contains('sidebar-collapsed');
        body.classList.toggle('sidebar-collapsed', nextCollapsed);
        window.localStorage.setItem(storageKey, String(nextCollapsed));
    });

    mobileQuery.addEventListener('change', syncSidebarState);

    if (fullscreenButton) {
        fullscreenButton.addEventListener('click', async () => {
            const targetId = fullscreenButton.getAttribute('data-fullscreen-target');
            const target = targetId ? document.getElementById(targetId) : null;

            if (!target) {
                return;
            }

            if (document.fullscreenElement) {
                await document.exitFullscreen();
                fullscreenButton.textContent = 'Enter Fullscreen';
                return;
            }

            await target.requestFullscreen();
            fullscreenButton.textContent = 'Exit Fullscreen';
        });

        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement) {
                fullscreenButton.textContent = 'Enter Fullscreen';
            }
        });
    }
});
