// Módulo API - Solicitudes HTTP genéricas
const API = (() => {
    const getRouteUrl = (route) => `${window.location.origin}${route}`;
    const isDev = window.location.hostname === 'localhost';

    const createRequestMeta = (url, method) => {
        if (window.DiagnosticLogger && typeof DiagnosticLogger.buildRequestMeta === 'function') {
            return DiagnosticLogger.buildRequestMeta(url, method);
        }

        return {
            requestId: `req_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
            method,
            url,
            view: window.location.pathname.split('/').pop() || 'unknown',
            action: 'unknown',
            actionText: 'N/A'
        };
    };

    const buildHeaders = (meta, authHeaders, headers) => ({
        ...authHeaders,
        ...headers,
        'X-Request-ID': meta.requestId,
        'X-Diag-Action': meta.action || 'unknown',
        'X-Diag-View': meta.view || 'unknown'
    });

    /**
     * Log silencioso (solo en dev)
     */
    const log = {
        info: (msg, data) => isDev && console.log(`[API] ${msg}`, data || ''),
        error: (msg, err) => isDev && console.error(`[API] ${msg}`, err || '')
    };

    /**
     * Manejo centralizado de respuestas
     */
    async function handleResponse(response, meta, startedAt) {
        let data;

        try {
            data = await response.json();
        } catch (_) {
            data = {
                success: false,
                error: 'Respuesta no válida del servidor',
                code: response.status
            };
        }

        if (window.DiagnosticLogger && typeof DiagnosticLogger.logApiResult === 'function') {
            DiagnosticLogger.logApiResult(meta, response.status, data, Date.now() - startedAt);
        }

        // Manejar 401 (Unauthorized)
        if (response.status === 401) {
            const shouldForceLogout = data?.revoked || data?.expired || /token|sesión/i.test(data?.error || '');
            
            if (shouldForceLogout && window.Auth && typeof Auth.clearLocalSession === 'function') {
                Auth.clearLocalSession();
                
                Notify.warning('Tu sesión ha expirado. Inicia sesión nuevamente.');
                
                const currentPath = window.location.pathname;
                const isPublicPath = currentPath === CONFIG.ROUTES.LOGIN || currentPath === CONFIG.ROUTES.INDEX
                    || currentPath.endsWith('/login.html') || currentPath.endsWith('/index.html');

                if (!isPublicPath) {
                    setTimeout(() => {
                        window.location.href = getRouteUrl(CONFIG.ROUTES.INDEX);
                    }, 1500);
                }
            }
        }

        return data;
    }

    /**
     * Manejo de errores de red
     */
    function handleNetworkError(error, meta) {
        log.error('Error de red', error);

        if (window.DiagnosticLogger && typeof DiagnosticLogger.logApiNetworkError === 'function') {
            DiagnosticLogger.logApiNetworkError(meta, error);
        }
        
        // Detectar tipo de error
        if (error.name === 'TypeError' && error.message.includes('fetch')) {
            Notify.error('Error de conexión. Verifique su conexión a internet.');
        } else {
            Notify.error('Ocurrió un error inesperado. Intente nuevamente.');
        }
        
        return { 
            success: false, 
            error: 'Error de conexión',
            code: 0
        };
    }

    return {
        /**
         * GET request
         */
        async get(url, headers = {}) {
            const meta = createRequestMeta(url, 'GET');
            try {
                const startedAt = Date.now();
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'GET',
                    headers: buildHeaders(meta, authHeaders, headers)
                });

                return await handleResponse(response, meta, startedAt);
            } catch (error) {
                return handleNetworkError(error, meta);
            }
        },

        /**
         * POST request
         */
        async post(url, body, headers = {}) {
            const meta = createRequestMeta(url, 'POST');
            try {
                const startedAt = Date.now();
                log.info(`POST a ${url}`, body);
                
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'POST',
                    headers: buildHeaders(meta, authHeaders, headers),
                    body: JSON.stringify(body)
                });

                const data = await handleResponse(response, meta, startedAt);
                log.info('Respuesta POST', data);
                
                return data;
            } catch (error) {
                return handleNetworkError(error, meta);
            }
        },

        /**
         * PUT request
         */
        async put(url, body, headers = {}) {
            const meta = createRequestMeta(url, 'PUT');
            try {
                const startedAt = Date.now();
                log.info(`PUT a ${url}`, body);
                
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'PUT',
                    headers: buildHeaders(meta, authHeaders, headers),
                    body: JSON.stringify(body)
                });

                return await handleResponse(response, meta, startedAt);
            } catch (error) {
                return handleNetworkError(error, meta);
            }
        },

        /**
         * DELETE request
         */
        async delete(url, headers = {}) {
            const meta = createRequestMeta(url, 'DELETE');
            try {
                const startedAt = Date.now();
                log.info(`DELETE a ${url}`);
                
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: buildHeaders(meta, authHeaders, headers)
                });

                return await handleResponse(response, meta, startedAt);
            } catch (error) {
                return handleNetworkError(error, meta);
            }
        }
    };
})();

// Exportar globalmente
window.API = API;
