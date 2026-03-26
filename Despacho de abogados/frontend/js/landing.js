// Landing Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Verificar si ya está autenticado
    if (Auth.isAuthenticated()) {
        // Redirigir a home
        window.location.href = CONFIG.ROUTES.HOME;
    }
});

function goToAuth() {
    if (Auth.isAuthenticated()) {
        window.location.href = CONFIG.ROUTES.HOME;
    } else {
        window.location.href = CONFIG.ROUTES.LOGIN;
    }
}
