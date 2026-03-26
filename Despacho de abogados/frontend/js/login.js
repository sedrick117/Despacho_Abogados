// Login/Registro Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Si ya está autenticado, redirigir a home
    if (Auth.isAuthenticated()) {
        window.location.href = CONFIG.ROUTES.HOME;
    }
});

/**
 * Cambiar entre tabs
 */
function switchTab(evt, tab) {
    // Ocultar todos los tabs
    document.querySelectorAll('.auth-form').forEach(form => {
        form.classList.remove('active');
    });

    // Desactivar todos los botones
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Limpiar notificaciones previas
    Notify.clearAll();

    // Mostrar tab seleccionado
    const targetTab = document.getElementById(tab + '-tab');
    if (targetTab) {
        targetTab.classList.add('active');
    }

    // Limpiar campos al cambiar
    document.querySelectorAll('.auth-form input').forEach(i => i.value = '');

    // Activar botón correspondiente
    if (evt && evt.currentTarget) {
        evt.currentTarget.classList.add('active');
    }
}

/**
 * Validar email
 */
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Validar contraseña con requisitos
 */
function validatePassword(password) {
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*()_+\-=\[\]{};:'",.<>?/]/.test(password)
    };
    
    return requirements;
}

/**
 * Obtener mensaje de validación de contraseña
 */
function getPasswordValidationMessage(requirements) {
    const messages = [];
    
    if (!requirements.length) messages.push('Al menos 8 caracteres');
    if (!requirements.uppercase) messages.push('Una mayúscula');
    if (!requirements.lowercase) messages.push('Una minúscula');
    if (!requirements.number) messages.push('Un número');
    if (!requirements.special) messages.push('Un símbolo especial');
    
    return messages.length > 0 
        ? `La contraseña debe contener: ${messages.join(', ')}`
        : null;
}

/**
 * Manejar Login
 */
async function handleLogin(event) {
    event.preventDefault();

    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;
    const submitBtn = document.getElementById('login-submit');

    // Validaciones básicas
    if (!email) {
        Notify.warning('Por favor ingresa tu email');
        return;
    }

    if (!validateEmail(email)) {
        Notify.warning('Email no válido');
        return;
    }

    if (!password) {
        Notify.warning('Por favor ingresa tu contraseña');
        return;
    }

    // Mostrar loading
    submitBtn.disabled = true;
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Iniciando sesión...';

    const result = await Auth.login(email, password);

    if (result.success) {
        if (window.DiagnosticLogger && typeof DiagnosticLogger.logAuth === 'function') {
            DiagnosticLogger.logAuth('login_success_ui', {
                email,
                source: 'frontend/js/login.js'
            });
        }
        Notify.success('Sesión iniciada correctamente');
        
        // Guardar usuario y saldo
        if (result.data && result.data.user) {
            Auth.setUser(result.data.user);
            Auth.updateSaldoDOM(result.data.user.saldo || 0);
        }
        
        // Sincronizar saldo real desde BD antes de redirigir
        await Auth.syncSaldo();
        
        setTimeout(() => {
            window.location.href = CONFIG.ROUTES.HOME;
        }, 1000);
    } else {
        const errorMsg = result.error || 'Error al iniciar sesión. Intenta nuevamente.';
        if (window.DiagnosticLogger && typeof DiagnosticLogger.logAuth === 'function') {
            DiagnosticLogger.logAuth('login_failure_ui', {
                email,
                error: errorMsg,
                source: 'frontend/js/login.js'
            });
        }
        Notify.error(errorMsg);
        
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

/**
 * Manejar Registro
 */
async function handleRegister(event) {
    event.preventDefault();

    const nombre = document.getElementById('registro-nombre').value.trim();
    const email = document.getElementById('registro-email').value.trim();
    const password = document.getElementById('registro-password').value;
    const confirm = document.getElementById('registro-confirm').value;
    const telefono = document.getElementById('registro-telefono').value.trim();
    const submitBtn = document.getElementById('registro-submit');
    
    // Intentar parsear saldo, por defecto 0
    let saldo = 0;
    const saldoInput = document.getElementById('registro-saldo');
    if (saldoInput) {
        const saldoValue = parseFloat(saldoInput.value);
        saldo = isNaN(saldoValue) ? 0 : saldoValue;
    }

    // Validaciones
    if (!nombre) {
        Notify.warning('Por favor ingresa tu nombre');
        return;
    }

    if (nombre.length < 3) {
        Notify.warning('El nombre debe tener al menos 3 caracteres');
        return;
    }

    if (!email) {
        Notify.warning('Por favor ingresa tu email');
        return;
    }

    if (!validateEmail(email)) {
        Notify.warning('Email no válido');
        return;
    }

    if (!password) {
        Notify.warning('Por favor ingresa una contraseña');
        return;
    }

    // Validar requisitos de contraseña
    const passwordReqs = validatePassword(password);
    const passwordError = getPasswordValidationMessage(passwordReqs);
    
    if (passwordError) {
        Notify.warning(passwordError);
        return;
    }

    if (password !== confirm) {
        Notify.warning('Las contraseñas no coinciden');
        return;
    }

    if (saldo < 0) {
        Notify.warning('El saldo inicial debe ser mayor o igual a 0');
        return;
    }

    // Mostrar loading
    submitBtn.disabled = true;
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Registrando...';

    const result = await Auth.register(nombre, email, password, telefono, saldo);

    if (result.success) {
        if (window.DiagnosticLogger && typeof DiagnosticLogger.logAuth === 'function') {
            DiagnosticLogger.logAuth('register_success_ui', {
                email,
                source: 'frontend/js/login.js'
            });
        }
        Notify.success('Cuenta creada correctamente. Iniciando sesión...');
        
        if (result.data && result.data.user) {
            Auth.setUser(result.data.user);
            Auth.updateSaldoDOM(result.data.user.saldo || 0);
        }
        
        // Sincronizar saldo real desde BD antes de redirigir
        await Auth.syncSaldo();
        
        setTimeout(() => {
            window.location.href = CONFIG.ROUTES.HOME;
        }, 1500);
    } else {
        const errorMsg = result.error || 'Error al crear la cuenta. Intenta nuevamente.';
        if (window.DiagnosticLogger && typeof DiagnosticLogger.logAuth === 'function') {
            DiagnosticLogger.logAuth('register_failure_ui', {
                email,
                error: errorMsg,
                source: 'frontend/js/login.js'
            });
        }
        Notify.error(errorMsg);
        
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

window.switchTab = switchTab;
window.handleLogin = handleLogin;
window.handleRegister = handleRegister;
