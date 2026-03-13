// Login/Registro Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Si ya está autenticado, redirigir a home
    if (Auth.isAuthenticated()) {
        window.location.href = 'home.html';
    }
});

// Cambiar entre tabs
// Recibe el evento para poder acceder al botón que disparó el cambio
function switchTab(evt, tab) {
    // Ocultar todos los tabs
    document.querySelectorAll('.auth-form').forEach(form => {
        form.classList.remove('active');
    });

    // Desactivar todos los botones
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Mostrar tab seleccionado
    const targetTab = document.getElementById(tab + '-tab');
    if (targetTab) {
        targetTab.classList.add('active');
    }

    // limpiar alertas y campos al cambiar
    document.querySelectorAll('.alert').forEach(a => a.style.display = 'none');
    document.querySelectorAll('.auth-form input').forEach(i => i.value = '');

    // Activar botón correspondiente, si tenemos el elemento
    if (evt && evt.currentTarget) {
        evt.currentTarget.classList.add('active');
    }
}

// Manejar Login
async function handleLogin(event) {
    event.preventDefault();

    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    const alertDiv = document.getElementById('login-alert');
    const submitBtn = document.getElementById('login-submit');

    // Mostrar loading
    submitBtn.disabled = true;
    submitBtn.textContent = 'Iniciando sesión...';

    const result = await Auth.login(email, password);

    if (result.success) {
        // Mostrar éxito
        alertDiv.style.display = 'none';
        // guardar usuario inicial
        if (result.data && result.data.user) {
            Auth.setUser(result.data.user);
            Auth.updateSaldoDOM(result.data.user.saldo || 0);
        }
        // Sincronizar saldo real desde BD antes de redirigir
        await Auth.syncSaldo();
        setTimeout(() => {
            window.location.href = 'home.html';
        }, 500);
    } else {
        // Mostrar error
        alertDiv.textContent = result.error || 'Error al iniciar sesión';
        alertDiv.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Iniciar Sesión';
    }
}

// Manejar Registro
async function handleRegister(event) {
    event.preventDefault();

    const nombre = document.getElementById('registro-nombre').value;
    const email = document.getElementById('registro-email').value;
    const password = document.getElementById('registro-password').value;
    const confirm = document.getElementById('registro-confirm').value;
    const telefono = document.getElementById('registro-telefono').value;
    const alertDiv = document.getElementById('registro-alert');
    const submitBtn = document.getElementById('registro-submit');
    const saldo = parseFloat(document.getElementById('registro-saldo').value);

    // Validaciones
    if (nombre.length < 3) {
        alertDiv.textContent = 'El nombre debe tener al menos 3 caracteres';
        alertDiv.style.display = 'block';
        return;
    }

    // Validar formato de email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alertDiv.textContent = 'Email no válido';
        alertDiv.style.display = 'block';
        return;
    }

    // Validar contraseña
    if (password.length < 8) {
        alertDiv.textContent = 'La contraseña debe tener al menos 8 caracteres';
        alertDiv.style.display = 'block';
        return;
    }

    if (!/[A-Z]/.test(password)) {
        alertDiv.textContent = 'La contraseña debe contener mayúsculas';
        alertDiv.style.display = 'block';
        return;
    }

    if (!/[a-z]/.test(password)) {
        alertDiv.textContent = 'La contraseña debe contener minúsculas';
        alertDiv.style.display = 'block';
        return;
    }

    if (!/[0-9]/.test(password)) {
        alertDiv.textContent = 'La contraseña debe contener números';
        alertDiv.style.display = 'block';
        return;
    }

    if (!/[!@#$%^&*()_+\-=\[\]{};:'",.<>?/]/.test(password)) {
        alertDiv.textContent = 'La contraseña debe contener un símbolo especial';
        alertDiv.style.display = 'block';
        return;
    }

    if (password !== confirm) {
        alertDiv.textContent = 'Las contraseñas no coinciden';
        alertDiv.style.display = 'block';
        return;
    }

    // Mostrar loading
    submitBtn.disabled = true;
    submitBtn.textContent = 'Registrando...';

    const result = await Auth.register(nombre, email, password, telefono, saldo);

    if (result.success) {
        // Mostrar éxito
        alertDiv.style.display = 'none';
        if (result.data && result.data.user) {
            Auth.setUser(result.data.user);
            Auth.updateSaldoDOM(result.data.user.saldo || 0);
        }
        // Sincronizar saldo real desde BD antes de redirigir
        await Auth.syncSaldo();
        setTimeout(() => {
            window.location.href = 'home.html';
        }, 500);
    } else {
        // Mostrar error
        alertDiv.textContent = result.error || 'Error al registrarse';
        alertDiv.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Registrarse';
    }
}
