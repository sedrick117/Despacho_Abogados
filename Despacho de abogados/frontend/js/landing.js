// Landing Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Verificar si ya está autenticado
    if (Auth.isAuthenticated()) {
        // Redirigir a home
        window.location.href = 'home.html';
    }
});

function goToAuth() {
    if (Auth.isAuthenticated()) {
        window.location.href = 'home.html';
    } else {
        window.location.href = 'login.html';
    }
}
