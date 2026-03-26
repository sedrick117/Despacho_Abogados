// Configuración de URLs y constantes
const FRONTEND_SPLIT = '/frontend/';
const EJS_DEV_ORIGIN = 'http://localhost:3000';
const projectBasePath = window.location.pathname.includes(FRONTEND_SPLIT)
    ? window.location.pathname.split(FRONTEND_SPLIT)[0]
    : '/7A_Concurrente/Despacho%20de%20abogados';
const FRONTEND_BASE = `${projectBasePath}/frontend`;

const API_BASE_URL = window.__API_BASE_URL
    || (window.location.origin === EJS_DEV_ORIGIN
        ? '/backend/api'
        : `${window.location.origin}${projectBasePath}/backend/api`);

const CONFIG = {
    API: {
        BASE: API_BASE_URL,
        ENDPOINTS: {
            USUARIOS: `${API_BASE_URL}/controllers/usuarios.php`,
            CARRITO: `${API_BASE_URL}/controllers/carrito.php`,
            SERVICIOS: `${API_BASE_URL}/controllers/servicios.php`,
            TRAMITES: `${API_BASE_URL}/controllers/tramites.php`,
            CASOS: `${API_BASE_URL}/controllers/casos.php`,
            VENTAS: `${API_BASE_URL}/controllers/ventas.php`,
            PRODUCTOS: `${API_BASE_URL}/controllers/productos.php`,
            TICKETS: `${API_BASE_URL}/controllers/tickets.php`,
            FACTURACION: `${API_BASE_URL}/controllers/facturacion.php`
        }
    },
    STORAGE: {
        TOKEN_KEY: 'auth_token',
        USER_KEY: 'auth_user',
        CART_KEY: 'cart_data'
    },
    ROLES: {
        ADMIN: 'admin',
        ABOGADO: 'abogado',
        CLIENTE: 'cliente'
    },
    ROUTES: {
        INDEX: `${FRONTEND_BASE}/index.html`,
        LOGIN: `${FRONTEND_BASE}/login.html`,
        HOME: `${FRONTEND_BASE}/home.html`,
        ADMIN: `${FRONTEND_BASE}/admin.html`,
        FACTURACION: `${FRONTEND_BASE}/facturacion.html`
    }
};

// Exportar para uso global
window.CONFIG = CONFIG;
