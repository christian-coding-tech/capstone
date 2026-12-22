document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.dashboard-workspace').forEach(workspace => {
        const sidebar = workspace.querySelector('.dashboard-sidebar');
        if (!sidebar) return;

        const toggle = sidebar.querySelector('.dashboard-sidebar-toggle');
        const navigation = sidebar.querySelector('.tabs-wrapper');
        toggle.setAttribute('aria-controls', navigation.id);

        sidebar.querySelectorAll('.dashboard-sidebar-item-label').forEach(label => {
            const item = label.closest('a, button');
            item.title = label.textContent.trim();
        });

        toggle.addEventListener('click', () => {
            const collapsed = !sidebar.classList.contains('is-collapsed');
            sidebar.classList.toggle('is-collapsed', collapsed);
            workspace.classList.toggle('is-sidebar-collapsed', collapsed);
            toggle.classList.toggle('is-collapsed', collapsed);
            toggle.setAttribute('aria-expanded', String(!collapsed));
            toggle.setAttribute('aria-label', `${collapsed ? 'Expand' : 'Minimize'} dashboard menu`);
            toggle.title = `${collapsed ? 'Expand' : 'Minimize'} dashboard menu`;
        });
    });
});
