document.addEventListener('DOMContentLoaded', () => {
    if (!window.Auth || !window.API || !window.CONFIG) {
        return;
    }

    if (!Auth.isAuthenticated()) {
        window.location.href = CONFIG.ROUTES.LOGIN;
        return;
    }

    const user = Auth.getUser() || {};
    const form = document.getElementById('facturacion-form');
    const resultContainer = document.getElementById('result-container');
    const loading = document.getElementById('loading');
    const btnGenerar = document.getElementById('btn-generar');
    const userNameNode = document.getElementById('fact-user-name');
    const saleHelpNode = document.getElementById('sale-help');
    const cpField = document.getElementById('cp');
    const cpHelpNode = document.getElementById('cp-help');

    if (userNameNode) userNameNode.textContent = user.nombre || 'Usuario';
    if (saleHelpNode) saleHelpNode.textContent = 'El ID de venta se asigna automáticamente desde tu historial de compras.';

    const defaultValues = {
        pais: 'México',
        uso_cfdi: 'G03',
        regimen: '601'
    };

    const fieldIds = [
        'fiscal-id',
        'venta-id',
        'rfc',
        'razon-social',
        'correo',
        'telefono',
        'calle',
        'numero-ext',
        'numero-int',
        'colonia',
        'municipio',
        'estado',
        'pais',
        'cp',
        'regimen',
        'uso-cfdi'
    ];

    function getField(id) {
        return document.getElementById(id);
    }

    function setValue(id, value) {
        const node = getField(id);
        if (!node) return;
        node.value = value ?? '';
    }

    function getValue(id) {
        const node = getField(id);
        return node ? String(node.value || '').trim() : '';
    }

    function readVentaIdFromUrl() {
        const params = new URLSearchParams(window.location.search);
        const ventaId = params.get('venta_id');
        if (!ventaId) return '';
        const normalized = ventaId.replace(/\D/g, '');
        return normalized;
    }

    function validateCpField() {
        if (!cpField) return true;
        const cp = String(cpField.value || '').trim();
        const isValid = /^\d{5}$/.test(cp);

        cpField.classList.toggle('is-invalid', cp.length > 0 && !isValid);
        cpField.setCustomValidity(isValid ? '' : 'El código postal debe contener exactamente 5 dígitos numéricos.');

        if (cpHelpNode) {
            cpHelpNode.textContent = isValid || cp.length === 0
                ? 'Debe contener 5 dígitos numéricos.'
                : 'Código postal inválido: usa exactamente 5 dígitos.';
            cpHelpNode.classList.toggle('text-red-600', cp.length > 0 && !isValid);
            cpHelpNode.classList.toggle('text-slate-500', isValid || cp.length === 0);
        }

        return isValid;
    }

    function showLoading(show) {
        if (loading) loading.style.display = show ? 'block' : 'none';
        if (btnGenerar) {
            btnGenerar.disabled = show;
            btnGenerar.textContent = show ? 'Generando...' : 'Guardar datos y generar factura';
        }
    }

    function renderError(message) {
        if (window.Notify) Notify.error(message);
        if (!resultContainer) return;
        resultContainer.innerHTML = `
            <div class="alert alert-error">
                <strong>Error:</strong> ${message}
            </div>
        `;
    }

    function renderInfo(message) {
        if (window.Notify) Notify.info(message);
        if (!resultContainer) return;
        resultContainer.innerHTML = `
            <div class="alert alert-info">${message}</div>
        `;
    }

    function renderFactura(response) {
        const factura = response.factura || {};
        const detalles = response.detalles || [];
        let html = `
            <div class="alert alert-success">
                <strong>Factura generada.</strong>
                ${response.idempotent ? 'Ya existía una factura para esta venta.' : 'Se creó correctamente.'}
            </div>
            <div class="factura-preview">
                <h4>Factura ${factura.folio || ''}</h4>
                <div class="factura-item"><span>UUID</span><span>${factura.uuid || 'Pendiente de timbrar'}</span></div>
                <div class="factura-item"><span>Venta</span><span>#${factura.venta_id || ''}</span></div>
                <div class="factura-item"><span>Estado</span><span>${factura.estado || 'generada'}</span></div>
                <div class="factura-item"><span>RFC</span><span>${factura.rfc || ''}</span></div>
                <div class="factura-item"><span>Razón social</span><span>${factura.razon_social || ''}</span></div>
        `;

        if (detalles.length > 0) {
            html += '<h5 style="margin-top: 1rem; margin-bottom: 0.5rem;">Conceptos</h5>';
            detalles.forEach((detalle) => {
                html += `<div class="factura-item"><span>${detalle.descripcion} (${detalle.cantidad})</span><span>$${Number(detalle.importe || 0).toFixed(2)}</span></div>`;
            });
        }

        html += `
                <div class="factura-item"><span>Subtotal</span><span>$${Number(factura.subtotal || 0).toFixed(2)}</span></div>
                <div class="factura-item"><span>Impuestos</span><span>$${Number(factura.impuestos || 0).toFixed(2)}</span></div>
                <div class="factura-item is-total"><span>Total</span><span>$${Number(factura.total || 0).toFixed(2)}</span></div>
            </div>
        `;

        if (factura.estado === 'timbrada' && (factura.pdf_path || factura.xml_path)) {
            html += '<div class="download-buttons">';
            if (factura.pdf_path) {
                html += `<button class="btn-download btn-pdf" data-download="${factura.pdf_path}">Descargar PDF</button>`;
            }
            if (factura.xml_path) {
                html += `<button class="btn-download btn-xml" data-download="${factura.xml_path}">Descargar XML</button>`;
            }
            html += '</div>';
        }

        resultContainer.innerHTML = html;
    }

    async function apiRequest(path, method = 'GET', payload = {}) {
        const url = `${CONFIG.API.ENDPOINTS.FACTURACION}${path}`;
        if (method === 'GET') return API.get(url);
        if (method === 'POST') return API.post(url, payload);
        if (method === 'PUT') return API.put(url, payload);
        if (method === 'DELETE') return API.delete(url);
        return { success: false, error: 'Método no soportado' };
    }

    function toPayload() {
        return {
            venta_id: Number(getValue('venta-id')),
            rfc: getValue('rfc').toUpperCase(),
            razon_social: getValue('razon-social'),
            correo: getValue('correo'),
            telefono: getValue('telefono'),
            calle: getValue('calle'),
            numero_ext: getValue('numero-ext'),
            numero_int: getValue('numero-int'),
            colonia: getValue('colonia'),
            municipio: getValue('municipio'),
            estado: getValue('estado'),
            pais: getValue('pais') || defaultValues.pais,
            cp: getValue('cp'),
            regimen: getValue('regimen') || defaultValues.regimen,
            uso_cfdi: getValue('uso-cfdi') || defaultValues.uso_cfdi
        };
    }

    function validate(payload) {
        if (!payload.venta_id || payload.venta_id <= 0) return 'ID de venta inválido.';
        if (!payload.rfc) return 'RFC requerido.';
        if (!payload.razon_social) return 'Razón social requerida.';
        if (!payload.cp || !/^\d{5}$/.test(payload.cp)) return 'Código postal inválido (5 dígitos).';
        if (!payload.regimen) return 'Régimen fiscal requerido.';
        if (!payload.uso_cfdi) return 'Uso CFDI requerido.';

        const rfcSanitized = payload.rfc.replace(/-/g, '');
        if (!/^[A-Z&Ñ]{3,4}[0-9]{6}[A-Z0-9]{3}$/.test(rfcSanitized)) return 'Formato de RFC inválido.';

        return '';
    }

    async function loadFiscalData() {
        try {
            const ventaIdFromUrl = readVentaIdFromUrl();
            if (ventaIdFromUrl) {
                setValue('venta-id', ventaIdFromUrl);
                if (saleHelpNode) saleHelpNode.textContent = `Facturando venta #${ventaIdFromUrl}.`;
            }

            const lastPurchaseRaw = localStorage.getItem('last_purchase');
            if (!ventaIdFromUrl && lastPurchaseRaw) {
                try {
                    const lastPurchase = JSON.parse(lastPurchaseRaw);
                    if (lastPurchase && (lastPurchase.id_venta || lastPurchase.venta_id)) {
                        setValue('venta-id', String(lastPurchase.id_venta || lastPurchase.venta_id));
                    }
                } catch (_) {
                }
            }

            const response = await apiRequest(`?usuario=${user.id_usuario}`, 'GET');
            if (!response.success || !response.data) {
                setValue('pais', defaultValues.pais);
                setValue('regimen', defaultValues.regimen);
                setValue('uso-cfdi', defaultValues.uso_cfdi);
                renderInfo('Completa tus datos fiscales y genera la factura.');
                return;
            }

            const data = response.data;
            setValue('fiscal-id', data.id_facturacion || data.id || '');
            setValue('rfc', data.rfc || '');
            setValue('razon-social', data.razon_social || '');
            setValue('correo', data.correo || '');
            setValue('telefono', data.telefono || '');
            setValue('calle', data.calle || '');
            setValue('numero-ext', data.numero_ext || '');
            setValue('numero-int', data.numero_int || '');
            setValue('colonia', data.colonia || '');
            setValue('municipio', data.municipio || '');
            setValue('estado', data.estado || '');
            setValue('pais', data.pais || defaultValues.pais);
            setValue('cp', data.cp || '');
            setValue('regimen', data.regimen || defaultValues.regimen);
            setValue('uso-cfdi', data.uso_cfdi || defaultValues.uso_cfdi);
            validateCpField();

            renderInfo('Datos fiscales cargados. Revisa y genera la factura.');
        } catch (error) {
            renderError(error.message || 'No fue posible cargar datos de facturación.');
        }
    }

    async function onSubmit(event) {
        event.preventDefault();

        const payload = toPayload();
        if (!validateCpField()) {
            renderError('Código postal inválido (debe contener 5 dígitos numéricos).');
            return;
        }
        const validationError = validate(payload);
        if (validationError) {
            renderError(validationError);
            return;
        }

        try {
            showLoading(true);

            const clienteResponse = await apiRequest('?action=registrar_cliente_facturacion', 'POST', payload);
            if (!clienteResponse.success || !clienteResponse.cliente) {
                throw new Error(clienteResponse.error || 'No se pudo guardar la información fiscal.');
            }

            setValue('fiscal-id', clienteResponse.cliente.id_facturacion || clienteResponse.cliente.id || '');

            const facturaResponse = await apiRequest('?action=generar_factura_venta', 'POST', {
                venta_id: payload.venta_id,
                cliente_facturacion_id: Number(clienteResponse.cliente.id_facturacion || clienteResponse.cliente.id)
            });

            if (!facturaResponse.success) {
                throw new Error(facturaResponse.error || 'No se pudo generar la factura.');
            }

            renderFactura(facturaResponse);
            if (window.Notify) Notify.success('Factura procesada correctamente.');
        } catch (error) {
            renderError(error.message || 'Ocurrió un error al procesar la facturación.');
        } finally {
            showLoading(false);
        }
    }

    if (resultContainer) {
        resultContainer.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;
            if (target.matches('[data-download]')) {
                const url = target.getAttribute('data-download');
                if (url) window.open(url, '_blank', 'noopener,noreferrer');
            }
        });
    }

    fieldIds.forEach((id) => {
        const node = getField(id);
        if (!node) return;
        if ((node instanceof HTMLInputElement || node instanceof HTMLSelectElement) && node.dataset.autoDefault === 'true' && !node.value) {
            if (id === 'pais') node.value = defaultValues.pais;
            if (id === 'regimen') node.value = defaultValues.regimen;
            if (id === 'uso-cfdi') node.value = defaultValues.uso_cfdi;
        }
    });

    if (cpField) {
        cpField.addEventListener('input', () => {
            const onlyDigits = cpField.value.replace(/\D/g, '').slice(0, 5);
            cpField.value = onlyDigits;
            validateCpField();
        });
        cpField.addEventListener('blur', validateCpField);
    }

    if (form) form.addEventListener('submit', onSubmit);
    loadFiscalData();
});
