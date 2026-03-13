// Módulo API - Solicitudes HTTP genéricas
const API = (() => {
    return {
        /**
         * GET request
         */
        async get(url, headers = {}) {
            try {
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'GET',
                    headers: { ...authHeaders, ...headers }
                });

                return await response.json();
            } catch (error) {
                console.error('Error en GET:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * POST request
         */
        async post(url, body, headers = {}) {
            try {
                console.log('[API] POST a:', url, 'con body:', body);
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { ...authHeaders, ...headers },
                    body: JSON.stringify(body)
                });

                const data = await response.json();
                console.log('[API] Respuesta POST:', data);
                return data;
            } catch (error) {
                console.error('[API] Error en POST:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * PUT request
         */
        async put(url, body, headers = {}) {
            try {
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'PUT',
                    headers: { ...authHeaders, ...headers },
                    body: JSON.stringify(body)
                });

                return await response.json();
            } catch (error) {
                console.error('Error en PUT:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * DELETE request
         */
        async delete(url, headers = {}) {
            try {
                const authHeaders = Auth.getAuthHeaders();
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: { ...authHeaders, ...headers }
                });

                return await response.json();
            } catch (error) {
                console.error('Error en DELETE:', error);
                return { success: false, error: error.message };
            }
        }
    };
})();

// Exportar globalmente
window.API = API;
