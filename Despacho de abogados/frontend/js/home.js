// Home Page JavaScript

// Variables globales
let servicioActual = null;
let abogados = [];

document.addEventListener('DOMContentLoaded', async () => {
    // Inicio de inicialización de la página

    // Verificar autenticación
    if (!Auth.isAuthenticated()) {
        window.location.href = CONFIG.ROUTES.LOGIN;
        return;
    }

    const user = Auth.getUser();
    console.log('%c✓ Usuario autenticado:', 'color: #4CAF50;', user);

    // no limpiar localStorage; se usa para persistencia de última compra


    // Mostrar nombre del usuario
    document.getElementById('user-name').textContent = user.nombre || 'Usuario';
    // Mostrar saldo si está disponible
    if (typeof user.saldo !== 'undefined') {
        const saldoSpan = document.getElementById('user-saldo');
        if (saldoSpan) {
            saldoSpan.textContent = `$${parseFloat(user.saldo).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
        }
    }

    // Verificar si es admin
    if (user.rol === 'admin') {
        const adminLink = document.querySelector('[data-role="admin-link"]');
        if (adminLink) adminLink.style.display = 'block';
    }

    // Cargar datos
    console.log('%c→ Cargando abogados, servicios, trámites...', 'color: #FF9800;');
    await loadAbogados();
    await loadServicios();
    await loadTramites();
    await Cart.getCart();
    updateCartUI();

    // iniciar módulo de compras
    if (window.Purchases) {
        await Purchases.getLastPurchase();
        Purchases.updateUI();
    }

    // eventos globales
    window.addEventListener('cartUpdated', updateCartUI);

    // navegación interna
    document.querySelectorAll('.nav-menu a[data-section]').forEach(a => {
        a.addEventListener('click', e => {
            e.preventDefault();
            showSection(a.dataset.section);
        });
    });

    const cartWidget = document.querySelector('.cart-widget');
    if (cartWidget) cartWidget.addEventListener('click', toggleCart);

    // user menu listeners
    const userBtn = document.getElementById('user-btn');
    const userDropdown = document.getElementById('user-dropdown');
    if (userBtn) {
        userBtn.addEventListener('click', e => {
            e.stopPropagation();
            toggleUserMenu();
        });
    }
    const adminLink = document.getElementById('admin-link');
    if (adminLink) adminLink.addEventListener('click', e => {
        e.preventDefault();
        goToAdmin();
    });
    const logoutLink = document.getElementById('logout-link');
    if (logoutLink) logoutLink.addEventListener('click', e => {
        e.preventDefault();
        logout();
    });

    // close dropdown when clicking outside
    document.addEventListener('click', e => {
        if (userDropdown && userBtn && !userBtn.contains(e.target) && !userDropdown.contains(e.target)) {
            userDropdown.classList.remove('active');
        }
    });
});

// SECCIONES
function showSection(sectionName) {
    // Ocultar todas las secciones
    document.querySelectorAll('.section').forEach(section => {
        section.classList.remove('active');
    });

    // Mostrar sección seleccionada
    document.getElementById(sectionName + '-section').classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ABOGADOS
async function loadAbogados() {
    try {
        const response = await API.get(`${CONFIG.API.ENDPOINTS.USUARIOS}?action=abogados`);
        abogados = response;

        const abogadosList = document.getElementById('abogados-list');
        abogadosList.innerHTML = '';

        if (Array.isArray(response) && response.length > 0) {
            response.forEach(abogado => {
                abogadosList.innerHTML += `
                    <div class="card service-card">
                        <h3>${abogado.nombre}</h3>
                        <p><strong>Especialidad:</strong> ${abogado.especialidad || 'General'}</p>
                        <p><strong>Experiencia:</strong> ${abogado.experiencia_anos || 0} años</p>
                        <p><strong>Correo:</strong> ${abogado.email}</p>
                        <p><strong>Teléfono:</strong> ${abogado.telefono || 'No disponible'}</p>
                        <button class="btn btn-primary" onclick="consultarAbogado(${abogado.id_usuario})">
                            Consultar
                        </button>
                    </div>
                `;
            });
        } else {
            abogadosList.innerHTML = '<p class="text-center">No hay abogados disponibles</p>';
        }
    } catch (error) {
        console.error('Error cargando abogados:', error);
        document.getElementById('abogados-list').innerHTML = '<p class="text-center text-muted">Error al cargar abogados</p>';
    }
}

async function consultarAbogado(idAbogado) {
    // si ya hay servicios en el carrito y el abogado es diferente, avisar
    const cart = Cart.getLocalCart();
    if (cart.items && cart.items.length > 0 && cart.id_abogado && cart.id_abogado != idAbogado) {
        const ok = await Notify.confirm('Tu carrito contiene servicios con otro abogado. ¿Deseas vaciarlo para cambiar?', {
            title: 'Cambiar abogado',
            confirmText: 'Sí, vaciar carrito',
            cancelText: 'No cambiar'
        });
        if (!ok) return;
        await Cart.clearCart();
        updateCartUI();
    }

    // Mostrar servicios disponibles
    showSection('servicios');
    showToast('Selecciona un servicio para agendar con este abogado', 'info');
}

// SERVICIOS
async function loadServicios() {
    try {
        const response = await API.get(CONFIG.API.ENDPOINTS.SERVICIOS);
        const serviciosList = document.getElementById('servicios-list');
        serviciosList.innerHTML = '';

        if (Array.isArray(response) && response.length > 0) {
            response.forEach(servicio => {
                serviciosList.innerHTML += `
                    <div class="card service-card">
                        <h3>${servicio.nombre}</h3>
                        <p>${servicio.descripcion || ''}</p>
                        <p class="text-muted"><strong>Categoría:</strong> ${servicio.categoria}</p>
                        <div class="service-price">$${parseFloat(servicio.precio).toFixed(2)}</div>
                        <button class="btn btn-primary" onclick="openAddToCartModal(${servicio.id_servicio}, '${servicio.nombre}', ${servicio.precio}, 'servicio')">
                            Agregar al Carrito
                        </button>
                    </div>
                `;
            });
        } else {
            serviciosList.innerHTML = '<p class="text-center">No hay servicios disponibles</p>';
        }
    } catch (error) {
        console.error('Error cargando servicios:', error);
        document.getElementById('servicios-list').innerHTML = '<p class="text-center text-muted">Error al cargar servicios</p>';
    }
}

// TRÁMITES
async function loadTramites() {
    try {
        const response = await API.get(CONFIG.API.ENDPOINTS.TRAMITES);
        const tramitesList = document.getElementById('tramites-list');
        tramitesList.innerHTML = '';

        if (Array.isArray(response) && response.length > 0) {
            response.forEach(tramite => {
                tramitesList.innerHTML += `
                    <div class="card service-card">
                        <h3>${tramite.nombre || 'Trámite'}</h3>
                        <p>${tramite.descripcion || ''}</p>
                        <p class="text-muted"><strong>Categoría:</strong> ${tramite.categoria || 'General'}</p>
                        <div class="service-price">$${parseFloat(tramite.precio || 0).toFixed(2)}</div>
                        <button class="btn btn-primary" onclick="openAddToCartModal(${tramite.id_tramite || 1}, '${tramite.nombre || 'Trámite'}', ${tramite.precio || 0}, 'tramite')">
                            Agregar al Carrito
                        </button>
                    </div>
                `;
            });
        } else {
            tramitesList.innerHTML = '<p class="text-center">No hay trámites disponibles</p>';
        }
    } catch (error) {
        console.error('Error cargando trámites:', error);
        document.getElementById('tramites-list').innerHTML = '<p class="text-center text-muted">Error al cargar trámites</p>';
    }
}

// CARRITO
function openAddToCartModal(servicioId, servicioNombre, precio, tipo = 'servicio') {
    servicioActual = { id: servicioId, nombre: servicioNombre, precio: precio, tipo };

    // Poblar abogados en select
    const abogadoSelect = document.getElementById('modal-abogado');
    abogadoSelect.innerHTML = '<option value="">-- Selecciona un abogado --</option>';
    abogados.forEach(abogado => {
        abogadoSelect.innerHTML += `<option value="${abogado.id_usuario}">${abogado.nombre} - ${abogado.especialidad}</option>`;
    });

    // si ya hay carrera en el carrito, bloquear otros abogados
    const cart = Cart.getLocalCart();
    if (cart.items && cart.items.length > 0 && cart.id_abogado) {
        Array.from(abogadoSelect.options).forEach(opt => {
            if (opt.value && opt.value !== String(cart.id_abogado)) {
                opt.disabled = true;
            }
        });
        abogadoSelect.value = cart.id_abogado;
        showToast('Solo puedes agregar servicios del mismo abogado (vacía el carrito para cambiar)', 'info');
    }

    // Mostrar info del servicio
    document.getElementById('modal-servicio-info').innerHTML = `
        <div class="card">
            <h3>${servicioNombre}</h3>
            <p class="service-price">$${parseFloat(precio).toFixed(2)}</p>
        </div>
    `;

    // Mostrar modal
    document.getElementById('cart-modal').classList.add('active');
    document.getElementById('modal-overlay').classList.add('active');
}

function closeCartModal() {
    document.getElementById('cart-modal').classList.remove('active');
    document.getElementById('modal-overlay').classList.remove('active');
    servicioActual = null;
}

async function addToCart() {
    const idAbogado = document.getElementById('modal-abogado').value;

    if (!idAbogado) {
        showToast('Por favor selecciona un abogado', 'error');
        return;
    }

    if (!servicioActual) {
        showToast('Error al agregar servicio', 'error');
        return;
    }

    // comprobar conflicto con abogado en carrito local
    const cart = Cart.getLocalCart();
    if (cart.items && cart.items.length > 0 && cart.id_abogado && cart.id_abogado != idAbogado) {
        showToast('Tu carrito ya contiene servicios con otro abogado. Vacíalo para cambiar.', 'error');
        return;
    }

    const result = await Cart.addItem(servicioActual.id, idAbogado, servicioActual.precio, servicioActual.nombre, servicioActual.tipo);

    if (result.success) {
        showToast('Servicio agregado al carrito', 'success');
        closeCartModal();
        updateCartUI();
    } else {
        showToast(result.error || 'Error al agregar al carrito', 'error');
    }
}

function toggleCart() {
    document.getElementById('cart-sidebar').classList.toggle('active');
}

async function updateCartUI() {
    const cart = Cart.getLocalCart();
    const cartList = document.getElementById('cart-items');
    const cartCount = document.getElementById('cart-count');
    const cartTotal = document.getElementById('cart-total');

    cartCount.textContent = cart.items ? cart.items.length : 0;
    cartTotal.textContent = `$${parseFloat(Cart.getTotal() || 0).toFixed(2)}`;

    if (!cart.items || cart.items.length === 0) {
        cartList.innerHTML = '<p class="text-center text-muted">Carrito vacío</p>';
        return;
    }

    cartList.innerHTML = '';
    cart.items.forEach(item => {
        // item.id_item, item.tipo, item.cantidad y item.precio_unitario vienen de la consulta SQL
        cartList.innerHTML += `
            <div class="cart-item">
                <div class="cart-item-name">${item.nombre}${item.cantidad > 1 ? ' x'+item.cantidad : ''}</div>
                <div class="cart-item-price">$${parseFloat(item.precio_unitario).toFixed(2)}</div>
                <div class="cart-item-actions">
                    <button class="btn btn-danger btn-small" onclick="removeFromCart(${item.id_item}, '${item.tipo}')">
                        Eliminar
                    </button>
                </div>
            </div>
        `;
    });
}

async function removeFromCart(itemId, tipo='servicio') {
    const result = await Cart.removeItem(itemId, tipo);
    if (result.success) {
        showToast('Elemento removido del carrito', 'success');
        updateCartUI();
    }
}

async function clearCart() {
    const ok = await Notify.confirm('¿Estás seguro de que deseas vaciar el carrito?', {
        title: 'Vaciar carrito',
        confirmText: 'Vaciar',
        cancelText: 'Cancelar'
    });

    if (!ok) return;

    const result = await Cart.clearCart();
    if (result.success) {
        showToast('Carrito vaciado', 'success');
        updateCartUI();
    }
}

async function checkout() {
    const cart = Cart.getLocalCart();
    if (!cart.items || cart.items.length === 0) {
        showToast('El carrito está vacío', 'error');
        return;
    }

    const amount = parseFloat(Cart.getTotal()).toFixed(2);
    const confirmCheckout = await Notify.confirm(`¿Deseas procesar la compra por $${amount}?`, {
        title: 'Confirmar compra',
        confirmText: 'Procesar compra',
        cancelText: 'Revisar carrito'
    });

    if (!confirmCheckout) return;

    console.log('[Home] Iniciando checkout con total:', amount);
    const result = await Cart.checkout();
    
    console.log('[Home] Resultado de checkout:', result);
    
    if (result.success) {
        showToast('Compra procesada correctamente', 'success');
        updateCartUI();
        toggleCart();

        // Actualizar saldo en UI si está disponible
        console.log('[Home] Sale data disponible:', result.sale_data);
        console.log('[Home] Saldo actualizado disponible:', result.sale_data?.saldo_actualizado);
        
        if (result.sale_data && typeof result.sale_data.saldo_actualizado !== 'undefined') {
            console.log('[Home] Actualizando saldo en UI con:', result.sale_data.saldo_actualizado);
            
            const saldoSpan = document.getElementById('user-saldo');
            console.log('[Home] Elemento user-saldo encontrado:', !!saldoSpan);
            
            if (saldoSpan) {
                const formatted = `$${parseFloat(result.sale_data.saldo_actualizado).toLocaleString('es-MX', {minimumFractionDigits: 2})}`;
                console.log('[Home] Texto formateado:', formatted);
                saldoSpan.textContent = formatted;
                console.log('[Home] Saldo en DOM actualizado a:', saldoSpan.textContent);
            }
            
            // Actualizar también el usuario en localStorage
            const user = Auth.getUser();
            console.log('[Home] Usuario actual en localStorage:', user);
            
            if (user) {
                user.saldo = result.sale_data.saldo_actualizado;
                Auth.setUser(user);
                console.log('[Home] Usuario actualizado en localStorage:', Auth.getUser());
            }
        } else {
            console.warn('[Home] No hay saldo_actualizado en la respuesta');
        }

        if (result.sale_data) {
            Purchases.setLastPurchase(result.sale_data);
            if (window.PurchaseReceipt) {
                PurchaseReceipt.show(result.sale_data);
            }
        }
    } else {
        showToast(result.error || 'Error al procesar la compra', 'error');
        console.error('[Home] Error en checkout:', result.error);
    }
}

// HISTORIAL DE VENTAS


// CONTACTO
function handleContact(event) {
    event.preventDefault();
    showToast('Mensaje enviado exitosamente. Nos pondremos en contacto pronto.', 'success');
    document.getElementById('contact-form').reset();
}

// USER MENU
function toggleUserMenu() {
    const dropdown = document.getElementById('user-dropdown');
    if (!dropdown) return;
    dropdown.classList.toggle('active');
}

function goToAdmin() {
    const user = Auth.getUser();
    if (user.rol === 'admin') {
        window.location.href = CONFIG.ROUTES.ADMIN;
    } else {
        showToast('Solo los administradores pueden acceder', 'error');
    }
}

async function logout() {
    const ok = await Notify.confirm('¿Deseas cerrar sesión?', {
        title: 'Cerrar sesión',
        confirmText: 'Cerrar sesión',
        cancelText: 'Permanecer'
    });

    if (!ok) return;

    Auth.logout();
}

// UTILIDADES
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.classList.add('active', type);
    setTimeout(() => {
        toast.classList.remove('active', type);
    }, 3000);
}
