document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (toggleBtn) {
        const saved = localStorage.getItem('erp_sidebar_collapsed');
        if (saved === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
        toggleBtn.addEventListener('click', () => {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(
                'erp_sidebar_collapsed',
                document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
            );
        });
    }

    // Auto-dismiss flash alerts after 6 seconds
    document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach((el) => {
        setTimeout(() => {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

    // Basic Bootstrap form validation feedback
    document.querySelectorAll('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
});
