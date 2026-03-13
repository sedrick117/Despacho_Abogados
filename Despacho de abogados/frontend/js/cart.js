// Módulo del Carrito de Compras
const Cart = (() => {
    const CART_KEY = CONFIG.STORAGE.CART_KEY;
    const CART_API = CONFIG.API.ENDPOINTS.CARRITO;

    return {
        /**
         * Obtener carrito del backend
         */
        async getCart() {
            try {
                const response = await API.get(CART_API);
                if (response.success) {
                    // the backend now returns id_carrito instead of id_venta
                    this.saveLocalCart(response.data);
                    return response.data;
                } else {
                    return { id_carrito: null, items: [], total: 0 };
                }
            } catch (error) {
                console.error('Error al obtener carrito:', error);
                return { id_carrito: null, items: [], total: 0 };
            }
        },

        /**
         * Guardar carrito en localStorage
         */
        saveLocalCart(cart) {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
            // Disparar evento para actualizar la UI
            window.dispatchEvent(new CustomEvent('cartUpdated', { detail: cart }));
        },

        /**
         * Obtener carrito del localStorage
         */
        getLocalCart() {
            const cart = localStorage.getItem(CART_KEY);
            return cart ? JSON.parse(cart) : { id_carrito: null, items: [], total: 0 };
        },

        /**
         * Agregar servicio al carrito
         */
        async addItem(id_item, id_abogado, precio, servicioNombre, tipo = 'servicio') {
            try {
                // tipo puede ser 'servicio' o 'tramite'; el backend decide qué campo usar
                const body = { id_abogado, precio, tipo };
                if (tipo === 'tramite') {
                    body.id_tramite = id_item;
                } else {
                    body.id_servicio = id_item;
                }

                const response = await API.post(`${CART_API}?action=agregar`, body);

                if (response.success) {
                    // Actualizar carrito desde el backend
                    const cart = await this.getCart();
                    this.saveLocalCart(cart);
                    return { success: true };
                } else {
                    return { success: false, error: response.error };
                }
            } catch (error) {
                console.error('Error al agregar item:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * Eliminar servicio del carrito
         */
        async removeItem(id_item, tipo = 'servicio') {
            try {
                let url = `${CART_API}?tipo=${tipo}`;
                if (tipo === 'tramite') {
                    url += `&id_tramite=${id_item}`;
                } else {
                    url += `&id_servicio=${id_item}`;
                }

                const response = await API.delete(url);

                if (response.success) {
                    const cart = await this.getCart();
                    this.saveLocalCart(cart);
                    return { success: true };
                } else {
                    return { success: false, error: response.error };
                }
            } catch (error) {
                console.error('Error al eliminar item:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * Vaciar carrito
         */
        async clearCart() {
            try {
                const response = await API.post(`${CART_API}?action=vaciar`, {});

                if (response.success) {
                    const emptyCart = { id_carrito: null, items: [], total: 0 };
                    this.saveLocalCart(emptyCart);
                    return { success: true };
                } else {
                    return { success: false, error: response.error };
                }
            } catch (error) {
                console.error('Error al vaciar carrito:', error);
                return { success: false, error: error.message };
            }
        },

        /**
         * Finalizar y pagar carrito
         */
        async checkout() {
            try {
                console.log('[Cart] Iniciando checkout...');
                const response = await API.post(`${CART_API}?action=finalizar`, {});

                console.log('[Cart] Respuesta completa del servidor:', response);

                if (!response) {
                    console.error('[Cart] Respuesta nula del servidor');
                    return { success: false, error: 'No hay respuesta del servidor' };
                }

                if (response.success) {
                    const saleData = response.data;
                    console.log('[Cart] Sale data recibida:', saleData);
                    
                    if (!saleData || !saleData.id_venta) {
                        console.error('[Cart] Datos de venta incompletos:', saleData);
                        return { success: false, error: 'Respuesta incompleta del servidor' };
                    }
                    
                    console.log('[Cart] Saldo actualizado en respuesta:', saleData.saldo_actualizado);
                    
                    const emptyCart = { id_carrito: null, items: [], total: 0 };
                    this.saveLocalCart(emptyCart);

                    return {
                        success: true,
                        message: response.message,
                        sale_data: saleData
                    };
                } else {
                    console.error('[Cart] Error en respuesta:', response.error);
                    return { success: false, error: response.error || 'Error desconocido' };
                }
            } catch (error) {
                console.error('[Cart] Excepción en checkout:', error);
                return { success: false, error: error.message };
            }
        },


        /**
         * Obtener cantidad de items en el carrito
         */
        getItemCount() {
            const cart = this.getLocalCart();
            return cart.items ? cart.items.length : 0;
        },

        /**
         * Obtener total del carrito
         */
        getTotal() {
            const cart = this.getLocalCart();
            // If backend provides total, prefer it. Otherwise compute from items.
            if (cart && typeof cart.total === 'number' && cart.total !== 0) {
                return cart.total;
            }

            if (!cart || !Array.isArray(cart.items)) return 0;

            return cart.items.reduce((sum, item) => {
                const price = parseFloat(item.precio_unitario || item.precio || 0) || 0;
                const qty = parseInt(item.cantidad || 1) || 1;
                return sum + price * qty;
            }, 0);
        }
    };
})();

// Exportar globalmente
window.Cart = Cart;
