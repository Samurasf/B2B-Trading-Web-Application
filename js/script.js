document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.toast').forEach((toastEl) => {
        if (window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(toastEl).show();
        }
    });
});
