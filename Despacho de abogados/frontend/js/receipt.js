// Módulo para mostrar recibo de compra y permitir cancelación
const PurchaseReceipt = (() => {
    return {
        /**
         * Mostrar modal de recibo después de checkout
         */
        show(sale_data) {
            console.log('[PurchaseReceipt] Mostrando recibo con datos:', sale_data);
            
            const modal = document.getElementById('receipt-modal');
            const overlay = document.getElementById('receipt-overlay');
            
            if (!modal || !overlay) {
                console.error('[PurchaseReceipt] Elementos del modal no encontrados');
                return;
            }
            
            // llenar datos del recibo
            const ventaId = sale_data?.id_venta || sale_data?.venta_id || 'No disponible';
            const total = parseFloat(sale_data?.total || 0).toFixed(2);
            const abogado = sale_data?.abogado || 'Abogado Asignado';
            const fecha = sale_data?.fecha || new Date().toLocaleDateString();
            const saldoActualizado = sale_data?.saldo_actualizado;
            
            console.log('[PurchaseReceipt] Datos a mostrar:', { ventaId, total, abogado, fecha, saldoActualizado });
            
            document.getElementById('receipt-venta-id').textContent = ventaId;
            document.getElementById('receipt-total').textContent = `$${total}`;
            document.getElementById('receipt-abogado').textContent = abogado;
            document.getElementById('receipt-fecha').textContent = fecha;
            
            // Mostrar saldo actualizado si está disponible
            if (typeof saldoActualizado !== 'undefined' && saldoActualizado !== null) {
                const saldoElement = document.getElementById('receipt-saldo');
                if (saldoElement) {
                    saldoElement.textContent = `Saldo restante: $${parseFloat(saldoActualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
                    saldoElement.style.display = 'block';
                }
                // Actualizar el saldo en la barra de navegación
                const saldoSpan = document.getElementById('user-saldo');
                if (saldoSpan) {
                    saldoSpan.textContent = `$${parseFloat(saldoActualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
                }
            }
            
            // guardar id_venta y id_cliente para uso posterior
            this.current_sale_id = ventaId;
            this.current_client_id = sale_data?.id_cliente;
            
            console.log('[PurchaseReceipt] current_sale_id asignado:', this.current_sale_id);
            
            modal.classList.add('active');
            overlay.classList.add('active');
            
            console.log('[PurchaseReceipt] Modal mostrado');
        },

        /**
         * Cerrar modal de recibo
         */
        close() {
            const modal = document.getElementById('receipt-modal');
            const overlay = document.getElementById('receipt-overlay');
            modal.classList.remove('active');
            overlay.classList.remove('active');
            this.current_sale_id = null;
        },

        /**
         * Cancelar la venta
         */
        async cancelarVenta() {
            if (!this.current_sale_id) {
                console.error('[PurchaseReceipt] No hay venta para cancelar');
                showToast('No hay venta para cancelar', 'error');
                return;
            }

            console.log('[PurchaseReceipt] Cancelando venta:', this.current_sale_id);

            if (!confirm('¿Estás seguro de que deseas cancelar esta venta? Los productos volverán al inventario.')) {
                console.log('[PurchaseReceipt] Cancelación rechazada por el usuario');
                return;
            }

            try {
                console.log('[PurchaseReceipt] Enviando solicitud de cancelación...');
                const response = await API.post(
                    `${CONFIG.API.ENDPOINTS.VENTAS}?action=cancelar`,
                    { id_venta: this.current_sale_id, id_cliente: this.current_client_id }
                );

                console.log('[PurchaseReceipt] Respuesta de cancelación:', response);

                if (response.success) {
                    showToast(response.message || 'Venta cancelada correctamente', 'success');
                    
                    // Actualizar saldo si está disponible
                    if (response.data && typeof response.data.saldo_actualizado !== 'undefined') {
                        const saldoSpan = document.getElementById('user-saldo');
                        if (saldoSpan) {
                            saldoSpan.textContent = `$${parseFloat(response.data.saldo_actualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
                        }
                    }
                    
                    this.close();
                    // opcional: redirigir a home después de 2 segundos
                    setTimeout(() => {
                        console.log('[PurchaseReceipt] Redirigiendo a home...');
                        window.location.href = 'home.html';
                    }, 2000);
                } else {
                    console.error('[PurchaseReceipt] Error en respuesta:', response.error);
                    showToast(response.error || 'Error al cancelar la venta', 'error');
                }
            } catch (error) {
                console.error('[PurchaseReceipt] Error al cancelar venta:', error);
                showToast('Error al cancelar la venta: ' + error.message, 'error');
            }
        }
    };
})();

window.PurchaseReceipt = PurchaseReceipt;
