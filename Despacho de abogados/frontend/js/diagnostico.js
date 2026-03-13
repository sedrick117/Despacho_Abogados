// =============================================================================
// Diagnóstico Frontend - Verifica configuración y conectividad
// Ejecutar en consola del navegador: cargarDiagnostico()
// =============================================================================

async function cargarDiagnostico() {
    console.clear();
    console.log('%c=== DIAGNÓSTICO FRONTEND ===', 'color: #ad1457; font-size: 16px; font-weight: bold;');
    
    const diagnóstico = {
        timestamp: new Date().toLocaleString(),
        browser: navigator.userAgent,
        modulos: {},
        api: {},
        localStorage: {},
        errores: []
    };

    // 1. Verificar módulos cargados
    console.log('%c1. MÓDULOS CARGADOS:', 'color: #6500ea; font-weight: bold;');
    
    if (window.CONFIG) {
        console.log('✓ CONFIG:', CONFIG);
        diagnóstico.modulos.CONFIG = 'OK';
    } else {
        console.error('✗ CONFIG no está definido');
        diagnóstico.errores.push('CONFIG no cargado');
    }

    if (window.Auth) {
        console.log('✓ Auth:', 'Métodos disponibles');
        diagnóstico.modulos.Auth = 'OK';
    } else {
        console.error('✗ Auth no está definido');
        diagnóstico.errores.push('Auth no cargado');
    }

    if (window.API) {
        console.log('✓ API:', 'Métodos disponibles');
        diagnóstico.modulos.API = 'OK';
    } else {
        console.error('✗ API no está definido');
        diagnóstico.errores.push('API no cargado');
    }

    if (window.Cart) {
        console.log('✓ Cart:', 'Módulo cargado');
        diagnóstico.modulos.Cart = 'OK';
    } else {
        console.error('✗ Cart no está definido');
        diagnóstico.errores.push('Cart no cargado');
    }

    // 2. Verificar autenticación
    console.log('%c2. AUTENTICACIÓN:', 'color: #6500ea; font-weight: bold;');
    
    const token = Auth ? Auth.getToken() : null;
    const user = Auth ? Auth.getUser() : null;

    console.log('Token:', token ? 'Presente' : 'NO presente');
    console.log('Usuario:', user);
    diagnóstico.localStorage.token = token ? 'Presente' : 'NO presente';
    diagnóstico.localStorage.user = user ? 'OK' : 'NO presente';

    // 3. Probar conectividad con API
    console.log('%c3. CONECTIVIDAD API:', 'color: #6500ea; font-weight: bold;');

    try {
        const healthResponse = await fetch('backend/api/health.php');
        const healthData = await healthResponse.json();
        console.log('Health check:', healthData);
        diagnóstico.api.health = healthData;
    } catch (error) {
        console.error('Error en health check:', error);
        diagnóstico.errores.push('Health check falló: ' + error.message);
    }

    // 4. Intentar obtener abogados
    console.log('%c4. TEST ENDPOINTS:', 'color: #6500ea; font-weight: bold;');

    if (CONFIG && CONFIG.API) {
        try {
            console.log('Intentando: GET ' + CONFIG.API.ENDPOINTS.USUARIOS + '?action=abogados');
            const abogadosResponse = await fetch(
                CONFIG.API.ENDPOINTS.USUARIOS + '?action=abogados',
                { headers: Auth && Auth.getAuthHeaders ? Auth.getAuthHeaders() : {} }
            );
            const abogadosData = await abogadosResponse.json();
            console.log('Abogados response:', abogadosData);
            diagnóstico.api.abogados = Array.isArray(abogadosData) ? `${abogadosData.length} encontrados` : 'Error';
        } catch (error) {
            console.error('Error obteniendo abogados:', error);
            diagnóstico.errores.push('Abogados endpoint falló: ' + error.message);
        }

        try {
            console.log('Intentando: GET ' + CONFIG.API.ENDPOINTS.SERVICIOS);
            const serviciosResponse = await fetch(
                CONFIG.API.ENDPOINTS.SERVICIOS,
                { headers: Auth && Auth.getAuthHeaders ? Auth.getAuthHeaders() : {} }
            );
            const serviciosData = await serviciosResponse.json();
            console.log('Servicios response:', serviciosData);
            diagnóstico.api.servicios = Array.isArray(serviciosData) ? `${serviciosData.length} encontrados` : 'Error';
        } catch (error) {
            console.error('Error obteniendo servicios:', error);
            diagnóstico.errores.push('Servicios endpoint falló: ' + error.message);
        }
    }

    // 5. Resumen completo
    console.log('%c5. RESUMEN:', 'color: #00c853; font-weight: bold;');
    console.table(diagnóstico);

    if (diagnóstico.errores.length > 0) {
        console.error('%cERRORES DETECTADOS:', 'color: #d50000; font-weight: bold;');
        diagnóstico.errores.forEach((err, i) => {
            console.error(`${i + 1}. ${err}`);
        });
    } else {
        console.log('%c✓ Sin errores detectados', 'color: #00c853; font-weight: bold;');
    }

    return diagnóstico;
}

// Alias corto
window.diag = cargarDiagnostico;

console.log('%c[Diagnóstico cargado] Usa diag() o cargarDiagnostico() para ejecutar', 'color: #666;');
