// Configuración de URLs y constantes
const API_BASE_URL = 'http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api';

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
            PRODUCTOS: `${API_BASE_URL}/controllers/productos.php`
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
    }
};

// Exportar para uso global
window.CONFIG = CONFIG;
