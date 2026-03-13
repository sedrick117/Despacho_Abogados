// Módulo de Autenticación y Gestión de JWT
const Auth = (() => {
    const TOKEN_KEY = CONFIG.STORAGE.TOKEN_KEY;
    const USER_KEY = CONFIG.STORAGE.USER_KEY;

    return {
        /**
         * Guardar token y usuario en localStorage
         */
        setAuth(token, user) {
            localStorage.setItem(TOKEN_KEY, token);
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        },

        /**
         * Obtener token del localStorage
         */
        getToken() {
            return localStorage.getItem(TOKEN_KEY);
        },

        /**
         * Obtener datos del usuario logged
         */
        getUser() {
            const user = localStorage.getItem(USER_KEY);
            if (!user) return null;
            try {
                return JSON.parse(user);
            } catch (err) {
                console.warn('[Auth] usuario en localStorage inválido, limpiando:', user);
                localStorage.removeItem(USER_KEY);
                return null;
            }
        },

        /**
         * Guarda token y usuario (asegurándose de que sea un objeto válido)
         */
        setAuth(token, user) {
            localStorage.setItem(TOKEN_KEY, token);
            try {
                const safeUser = user && typeof user === 'object' ? user : {};
                localStorage.setItem(USER_KEY, JSON.stringify(safeUser));
            } catch (err) {
                console.error('[Auth] Error guardando usuario en localStorage', err);
                localStorage.setItem(USER_KEY, JSON.stringify({}));
            }
        },

        /**
         * Verificar si está autenticado
         */
        isAuthenticated() {
            return this.getToken() !== null;
        },

        /**
         * Verificar si el usuario tiene un rol específico
         */
        hasRole(role) {
            const user = this.getUser();
            return user && user.rol === role;
        },

        /**
         * Obtener headers con JWT para solicitudes
         */
        getAuthHeaders() {
            const token = this.getToken();
            return {
                'Content-Type': 'application/json',
                'Authorization': token ? `Bearer ${token}` : ''
            };
        },

        /**
         * Actualizar datos del usuario en localStorage
         */
        setUser(user) {
            localStorage.setItem(USER_KEY, JSON.stringify(user));
        },

        /**
         * Cerrar sesión
         */
        logout() {
            localStorage.removeItem(TOKEN_KEY);
            localStorage.removeItem(USER_KEY);
            localStorage.removeItem(CONFIG.STORAGE.CART_KEY);
            window.location.href = '/7A_Concurrente/Despacho%20de%20abogados/frontend/index.html';
        },

        /**
         * Registro de nuevo usuario
         */
        async register(nombre, email, password, telefono = '', saldo = 0) {
            try {
                const response = await fetch(`${CONFIG.API.ENDPOINTS.USUARIOS}?action=registro`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        nombre,
                        email,
                        password,
                        telefono,
                        rol: 'cliente',
                        saldo
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.setAuth(data.data.token, data.data.user);
                    return { success: true, data };
                } else {
                    return { success: false, error: data.error };
                }
            } catch (error) {
                return { success: false, error: error.message };
            }
        },

        /**
         * Sincronizar saldo desde BD
         */
        async syncSaldo() {
            try {
                const token = this.getToken();
                if (!token) return null;

                const response = await fetch(
                    `${CONFIG.API.BASE}/get_saldo_actual.php`,
                    {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': `Bearer ${token}`
                        }
                    }
                );

                const data = await response.json();
                if (data.success && typeof data.saldo !== 'undefined') {
                    // Actualizar usuario con nuevo saldo
                    const user = this.getUser();
                    if (user) {
                        user.saldo = data.saldo;
                        this.setUser(user);
                        // Actualizar también el DOM
                        this.updateSaldoDOM(data.saldo);
                    }
                    return data.saldo;
                } else {
                    // en caso de error o usuario no cliente retornamos 0 y actualizamos UI
                    const saldo0 = 0.0;
                    const user = this.getUser();
                    if (user) {
                        user.saldo = saldo0;
                        this.setUser(user);
                    }
                    this.updateSaldoDOM(saldo0);
                    return saldo0;
                }
            } catch (error) {
                console.error('Error sincronizando saldo:', error);
                return null;
            }
        },

        /**
         * Actualizar saldo en el DOM
         */
        updateSaldoDOM(saldo) {
            const saldoSpan = document.getElementById('user-saldo');
            if (saldoSpan && typeof saldo !== 'undefined') {
                saldoSpan.textContent = `$${parseFloat(saldo).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
            }
        },

        /**
         * Login de usuario
         */
        async login(email, password) {
            try {
                const response = await fetch(`${CONFIG.API.ENDPOINTS.USUARIOS}?action=login`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email, password })
                });

                const data = await response.json();

                if (data.success) {
                    this.setAuth(data.data.token, data.data.user);
                    return { success: true, data };
                } else {
                    return { success: false, error: data.error };
                }
            } catch (error) {
                return { success: false, error: error.message };
            }
        }
    };
})();

// Escuchar eventos de storage para sincronizar usuario/saldo entre pestañas
window.addEventListener('storage', (e) => {
    if (e.key === CONFIG.STORAGE.USER_KEY) {
        const user = Auth.getUser();
        if (user) {
            Auth.updateSaldoDOM(user.saldo || 0);
            const nameElem = document.getElementById('user-name');
            if (nameElem) {
                nameElem.textContent = user.nombre || 'Usuario';
            }
        }
    }
});

// Exportar globalmente
window.Auth = Auth;
