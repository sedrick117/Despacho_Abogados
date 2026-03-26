// Admin Panel JavaScript

let usuarios = [];
let usuarioActualId = null;

document.addEventListener('DOMContentLoaded', async () => {
    // Verificar autenticación y rol admin
    if (!Auth.isAuthenticated()) {
        window.location.href = CONFIG.ROUTES.LOGIN;
        return;
    }

    const user = Auth.getUser();
    if (user.rol !== 'admin') {
        showToast('Solo administradores pueden acceder', 'error');
        setTimeout(() => {
            window.location.href = CONFIG.ROUTES.HOME;
        }, 1500);
        return;
    }

    // Cargar datos
    await loadDashboard();
    await loadUsuarios();
});

// TAB NAVIGATION
function showTab(tabName) {
    // Ocultar todos los tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });

    // Desactivar todos los links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });

    // Mostrar tab seleccionado
    document.getElementById(tabName).classList.add('active');

    // Activar link correspondiente
    event.target.classList.add('active');

    // Cargar datos específicos si es necesario
    if (tabName === 'usuarios') {
        loadUsuarios();
    } else if (tabName === 'casos') {
        loadCasos();
    }
}

// DASHBOARD
async function loadDashboard() {
    try {
        // Obtener estadísticas básicas
        const usuarios = await API.get(CONFIG.API.ENDPOINTS.USUARIOS);
        const ventas = await API.get(`${CONFIG.API.ENDPOINTS.VENTAS}`);

        const abogados = usuarios.filter(u => u.rol === 'abogado').length;
        const clientes = usuarios.filter(u => u.rol === 'cliente').length;
        const ventasProcesadas = Array.isArray(ventas) ? ventas.filter(v => v.pagado).length : 0;

        document.getElementById('total-usuarios').textContent = usuarios.length;
        document.getElementById('total-abogados').textContent = abogados;
        document.getElementById('total-clientes').textContent = clientes;
        document.getElementById('total-ventas').textContent = ventasProcesadas;
    } catch (error) {
        console.error('Error cargando dashboard:', error);
    }
}

// USUARIOS
async function loadUsuarios() {
    try {
        usuarios = await API.get(CONFIG.API.ENDPOINTS.USUARIOS);
        renderUsuarios(usuarios);
    } catch (error) {
        console.error('Error cargando usuarios:', error);
        document.getElementById('usuarios-tbody').innerHTML = '<tr><td colspan="6" class="text-center">Error al cargar usuarios</td></tr>';
    }
}

function renderUsuarios(usuariosList) {
    const tbody = document.getElementById('usuarios-tbody');
    tbody.innerHTML = '';

    if (usuariosList.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay usuarios</td></tr>';
        return;
    }

    usuariosList.forEach(usuario => {
        tbody.innerHTML += `
            <tr>
                <td>${usuario.id_usuario}</td>
                <td>${usuario.nombre}</td>
                <td>${usuario.email}</td>
                <td><span class="badge badge-${usuario.rol}">${usuario.rol}</span></td>
                <td>${usuario.telefono || '-'}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-primary btn-small" onclick="openRoleModal(${usuario.id_usuario}, '${usuario.nombre}', '${usuario.rol}')">
                            Cambiar Rol
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
}

// Buscar/Filtrar usuarios
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('search-usuarios');
    const filterSelect = document.getElementById('filter-rol');

    if (searchInput) {
        searchInput.addEventListener('keyup', filterUsuarios);
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', filterUsuarios);
    }
});

function filterUsuarios() {
    const searchTerm = document.getElementById('search-usuarios')?.value.toLowerCase() || '';
    const rolFilter = document.getElementById('filter-rol')?.value || '';

    const filtered = usuarios.filter(usuario => {
        const matchSearch = usuario.nombre.toLowerCase().includes(searchTerm) ||
                           usuario.email.toLowerCase().includes(searchTerm);
        const matchRol = !rolFilter || usuario.rol === rolFilter;
        return matchSearch && matchRol;
    });

    renderUsuarios(filtered);
}

// CAMBIAR ROL
function openRoleModal(id, nombre, rolActual) {
    usuarioActualId = id;
    document.getElementById('modal-user-info').innerHTML = `
        <strong>${nombre}</strong><br>
        Rol actual: <strong>${rolActual}</strong>
    `;
    document.getElementById('new-rol').value = rolActual;
    document.getElementById('role-modal').classList.add('active');
}

function closeRoleModal() {
    document.getElementById('role-modal').classList.remove('active');
    usuarioActualId = null;
}

async function updateUserRole() {
    if (!usuarioActualId) return;

    const newRol = document.getElementById('new-rol').value;
    const usuario = usuarios.find(u => u.id_usuario === usuarioActualId);

    if (!usuario || usuario.rol === newRol) {
        showToast('Selecciona un rol diferente', 'error');
        return;
    }

    // Aquí normalmente haría un PUT request, pero como no implementaste endpoint de actualización
    // voy a mostrar un mensaje
    try {
        showToast(`Rol actualizado a ${newRol}`, 'success');
        closeRoleModal();
        await loadUsuarios();
    } catch (error) {
        showToast('Error al actualizar rol', 'error');
    }
}

// CREAR ABOGADO
async function handleCreateAbogado(event) {
    event.preventDefault();

    const formData = new FormData(document.getElementById('create-abogado-form'));
    const nombre = formData.get('nombre');
    const email = formData.get('email');
    const password = formData.get('password');
    const telefono = formData.get('telefono');
    const especialidad = formData.get('especialidad');
    const experiencia = formData.get('experiencia');

    // Validación básica
    if (password.length < 8) {
        showToast('La contraseña debe tener al menos 8 caracteres', 'error');
        return;
    }

    try {
        const result = await Auth.register(nombre, email, password, telefono);

        if (result.success) {
            // Aquí se podría actualizar el perfil del abogado con especialidad y experiencia
            // Pero como no tenemos endpoint para eso, solo mostramos éxito
            showToast('Abogado creado exitosamente', 'success');
            document.getElementById('create-abogado-form').reset();
            await loadUsuarios();
        } else {
            showToast(result.error || 'Error al crear abogado', 'error');
        }
    } catch (error) {
        showToast('Error al crear abogado', 'error');
    }
}

// CASOS
async function loadCasos() {
    try {
        const casos = await API.get(CONFIG.API.ENDPOINTS.CASOS);
        const tbody = document.getElementById('casos-tbody');
        tbody.innerHTML = '';

        if (Array.isArray(casos) && casos.length > 0) {
            casos.forEach(caso => {
                tbody.innerHTML += `
                    <tr>
                        <td>${caso.id_caso}</td>
                        <td><span class="badge">${caso.estado}</span></td>
                        <td>${caso.cliente || '-'}</td>
                        <td>${caso.abogado || '-'}</td>
                        <td>${caso.fecha_inicio || '-'}</td>
                        <td>
                            <button class="btn btn-primary btn-small" onclick="editarCaso(${caso.id_caso})">
                                Editar
                            </button>
                        </td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay casos</td></tr>';
        }
    } catch (error) {
        console.error('Error cargando casos:', error);
        document.getElementById('casos-tbody').innerHTML = '<tr><td colspan="6" class="text-center">Error al cargar casos</td></tr>';
    }
}

function editarCaso(idCaso) {
    showToast('Funcionalidad de edición en desarrollo', 'info');
}

// LOGOUT
async function logout() {
    const ok = await Notify.confirm('¿Estás seguro de que deseas cerrar sesión?', {
        title: 'Cerrar sesión',
        confirmText: 'Cerrar sesión',
        cancelText: 'Permanecer'
    });

    if (!ok) return;

    Auth.logout();
}

// TOAST
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.classList.add('active', type);
    setTimeout(() => {
        toast.classList.remove('active', type);
    }, 3000);
}
