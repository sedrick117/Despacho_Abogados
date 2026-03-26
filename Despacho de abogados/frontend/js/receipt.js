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
            const fechaRaw = sale_data?.fecha;
            const fecha = fechaRaw
                ? new Date(fechaRaw).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' })
                : new Date().toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' });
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
                    saldoElement.textContent = `$${parseFloat(saldoActualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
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

            const ok = await Notify.confirm('¿Deseas cancelar esta venta? Los productos volverán al inventario y se restaurará tu saldo.', {
                title: 'Cancelar venta',
                confirmText: 'Sí, cancelar venta',
                cancelText: 'Conservar venta',
                type: 'danger'
            });

            if (!ok) {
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
                    showToast(response.message || 'Venta cancelada correctamente. Tu saldo fue actualizado.', 'success');
                    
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
                        window.location.href = CONFIG.ROUTES.HOME;
                    }, 2000);
                } else {
                    console.error('[PurchaseReceipt] Error en respuesta:', response.error);
                    showToast(response.error || 'Error al cancelar la venta', 'error');
                }
            } catch (error) {
                console.error('[PurchaseReceipt] Error al cancelar venta:', error);
                showToast('Error al cancelar la venta: ' + error.message, 'error');
            }
        },

        /**
         * Imprimir ticket de la venta
         */
        async imprimirTicket() {
            if (!this.current_sale_id) {
                console.error('[PurchaseReceipt] No hay venta para imprimir ticket');
                showToast('No hay venta para imprimir', 'error');
                return;
            }

            try {
                console.log('[PurchaseReceipt] Generando ticket para venta:', this.current_sale_id);
                
                // Mostrar indicador de carga
                showToast('Generando ticket...', 'info');
                
                const response = await API.get(`${CONFIG.API.ENDPOINTS.TICKETS}?venta_id=${this.current_sale_id}`);
                
                console.log('[PurchaseReceipt] Respuesta de ticket:', response);

                if (response.success && response.html) {
                    // Abrir el HTML del ticket en una nueva ventana para impresión
                    const ticketWindow = window.open('', '_blank', 'width=400,height=600');
                    if (!ticketWindow) {
                        showToast('Tu navegador bloqueó la ventana del ticket. Permite ventanas emergentes.', 'error');
                        return;
                    }
                    ticketWindow.document.write(response.html);
                    ticketWindow.document.close();
                    
                    // Esperar a que cargue y luego mostrar diálogo de impresión
                    setTimeout(() => {
                        ticketWindow.print();
                    }, 500);
                    
                    showToast('Ticket generado exitosamente', 'success');
                } else {
                    console.error('[PurchaseReceipt] Error al generar ticket:', response.error);
                    showToast(response.error || 'No se pudo generar el HTML del ticket', 'error');
                }
            } catch (error) {
                console.error('[PurchaseReceipt] Error al imprimir ticket:', error);
                showToast('Error al generar ticket: ' + error.message, 'error');
            }
        },

        irAFacturacion() {
            if (!this.current_sale_id) {
                showToast('No hay venta seleccionada para facturar', 'error');
                return;
            }
            const ventaId = encodeURIComponent(this.current_sale_id);
            window.location.href = `${CONFIG.ROUTES.FACTURACION}?venta_id=${ventaId}`;
        }
    };
})();

window.PurchaseReceipt = PurchaseReceipt;
