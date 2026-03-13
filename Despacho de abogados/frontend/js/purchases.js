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
                        <button class="btn btn-sm btn-danger" onclick="Purchases.cancelPurchase()">
                            🗑️ Cancelar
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
        if (!confirm(`¿Cancelar venta #${lastPurchase.id_venta}?\n\nLos productos volverán al inventario.`)) return;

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
