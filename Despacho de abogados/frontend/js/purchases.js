// Módulo de Compras - mantiene y muestra la última venta del usuario
const Purchases = (() => {
    let lastPurchase = null;

    async function getLastPurchase() {
        const user = Auth.getUser();
        if (!user || !user.id_usuario) return null;

        // primero intento con API
        const url = `${CONFIG.API.ENDPOINTS.VENTAS}?cliente=${user.id_usuario}`;
        const response = await API.get(url);
        let ventasArray = Array.isArray(response) ? response : response?.ventas || [];

        if (ventasArray.length > 0) {
            lastPurchase = ventasArray[0];
            lastPurchase.user_id = user.id_usuario;
            localStorage.setItem('last_purchase', JSON.stringify(lastPurchase));
        } else {
            lastPurchase = null;
            localStorage.removeItem('last_purchase');
        }
        updateUI();
        return lastPurchase;
    }

    function setLastPurchase(purchase) {
        if (!purchase || !purchase.id_venta) return;
        lastPurchase = purchase;
        localStorage.setItem('last_purchase', JSON.stringify(lastPurchase));
        updateUI();
    }

    function updateUI() {
        const btn = document.getElementById('purchases-btn');
        const indicator = document.getElementById('purchases-indicator');
        const dropdown = document.getElementById('purchases-dropdown');
        const container = document.querySelector('.purchases-menu');

        if (!lastPurchase) {
            if (container) container.style.display = 'none';
            if (btn) btn.style.display = 'none';
            if (indicator) indicator.style.display = 'none';
            if (dropdown) {
                dropdown.classList.remove('active');
                dropdown.style.display = 'none';
            }
            return;
        }

        if (container) container.style.display = 'flex';
        if (btn) btn.style.display = 'inline-block';
        if (indicator) indicator.style.display = 'inline-flex';

        const ventaId = lastPurchase.id_venta;
        const total = parseFloat(lastPurchase.total || 0).toFixed(2);
        const abogado = lastPurchase.abogado || 'Abogado Asignado';
        const fecha = new Date(lastPurchase.fecha).toLocaleDateString('es-MX');
        const status = lastPurchase.pagado ? '✓ Pagada' : '⏳ Pendiente';

        if (dropdown) {
            dropdown.innerHTML = `
                <div class="purchases-card">
                    <div class="purchases-row">
                        <span class="purchases-label">Venta #${ventaId}</span>
                        <span class="purchases-status ${lastPurchase.pagado ? 'pagada' : 'pendiente'}">${status}</span>
                    </div>
                    <div class="purchases-row">
                        <span><strong>Abogado:</strong> ${abogado}</span>
                    </div>
                    <div class="purchases-row">
                        <span><strong>Total:</strong> $${total}</span>
                        <span><strong>Fecha:</strong> ${fecha}</span>
                    </div>
                    <div class="purchases-actions">
                        <button class="btn btn-sm btn-facturar" onclick="Purchases.irAFacturacion()">
                            <span class="btn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6.75V3.75m0 3h3m-3 0-4.5 4.5m-4.5.75h4.5m-4.5 3h7.5M6 21h9a2.25 2.25 0 0 0 2.25-2.25v-6"/></svg></span>
                            <span>Facturar</span>
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="Purchases.imprimirTicket()">
                            <span class="btn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 9V4.875A1.875 1.875 0 0 1 8.625 3h6.75a1.875 1.875 0 0 1 1.875 1.875V9M6.75 18.75h10.5M6.75 14.25H5.625A1.875 1.875 0 0 1 3.75 12.375v-1.5A1.875 1.875 0 0 1 5.625 9h12.75a1.875 1.875 0 0 1 1.875 1.875v1.5a1.875 1.875 0 0 1-1.875 1.875H17.25m0 0v4.875A1.875 1.875 0 0 1 15.375 21h-6.75a1.875 1.875 0 0 1-1.875-1.875V14.25"/></svg></span>
                            <span>Ticket</span>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="Purchases.cancelPurchase()">
                            <span class="btn-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9 14.394 18m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673A2.25 2.25 0 0 1 15.916 21H8.084a2.25 2.25 0 0 1-2.245-1.327L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.089-2.201a51.964 51.964 0 0 0-3.322 0c-1.179.037-2.089 1.022-2.089 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg></span>
                            <span>Cancelar</span>
                        </button>
                    </div>
                </div>
            `;
        }
    }

    async function cancelPurchase() {
        if (!lastPurchase) {
            showToast('No hay compra para cancelar', 'error');
            return;
        }
        const ok = await Notify.confirm(`¿Cancelar venta #${lastPurchase.id_venta}? Los productos volverán al inventario.`, {
            title: 'Confirmar cancelación',
            confirmText: 'Sí, cancelar',
            cancelText: 'No',
            danger: true
        });
        if (!ok) return;

        const user = Auth.getUser();
        const response = await API.post(
            `${CONFIG.API.ENDPOINTS.VENTAS}?action=cancelar`,
            { id_venta: lastPurchase.id_venta, id_cliente: user.id_usuario }
        );

        if (response.success) {
            showToast('Venta cancelada correctamente', 'success');
            // Actualizar saldo en la UI si está disponible
            if (response.data && typeof response.data.saldo_actualizado !== 'undefined') {
                const saldoSpan = document.getElementById('user-saldo');
                if (saldoSpan) {
                    saldoSpan.textContent = `$${parseFloat(response.data.saldo_actualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
                }
            }
            lastPurchase = null;
            updateUI();
        } else {
            showToast(response.error || 'Error al cancelar', 'error');
        }
    }

    async function imprimirTicket() {
        if (!lastPurchase) {
            showToast('No hay compra para imprimir ticket', 'error');
            return;
        }

        try {
            console.log('[Purchases] Generando ticket para venta:', lastPurchase.id_venta);
            
            // Mostrar indicador de carga
            showToast('Generando ticket...', 'info');
            
            const response = await API.get(`${CONFIG.API.ENDPOINTS.TICKETS}?venta_id=${lastPurchase.id_venta}`);
            
            console.log('[Purchases] Respuesta de ticket:', response);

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
                console.error('[Purchases] Error al generar ticket:', response.error);
                showToast(response.error || 'No se pudo generar el HTML del ticket', 'error');
            }
        } catch (error) {
            console.error('[Purchases] Error al imprimir ticket:', error);
            showToast('Error al generar ticket: ' + error.message, 'error');
        }
    }

    function irAFacturacion() {
        if (!lastPurchase || !lastPurchase.id_venta) {
            showToast('No hay venta disponible para facturar', 'error');
            return;
        }
        const ventaId = encodeURIComponent(lastPurchase.id_venta);
        window.location.href = `${CONFIG.ROUTES.FACTURACION}?venta_id=${ventaId}`;
    }

    function toggleDropdown() {
        const dropdown = document.getElementById('purchases-dropdown');
        if (!dropdown) return;
        const open = dropdown.classList.toggle('active');
        dropdown.style.display = open ? 'block' : 'none';
    }

    // cerrar al hacer clic afuera
    document.addEventListener('click', (e) => {
        const btn = document.getElementById('purchases-btn');
        const dropdown = document.getElementById('purchases-dropdown');
        if (btn && dropdown && !btn.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
            dropdown.style.display = 'none';
        }
    });

    return {
        getLastPurchase,
        setLastPurchase,
        updateUI,
        cancelPurchase,
        imprimirTicket,
        irAFacturacion,
        toggleDropdown
    };
})();

window.Purchases = Purchases;

// inicialización mínima: asociar click al botón de compras
window.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('purchases-btn');
    if (btn) {
        btn.addEventListener('click', e => {
            e.stopPropagation();
            Purchases.toggleDropdown();
        });
    }
});
