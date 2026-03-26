const DiagnosticLogger = (() => {
    const STORAGE_KEY = 'diag_logs';
    const SESSION_KEY = 'diag_session_id';
    const MAX_LOGS = 250;

    const state = {
        sessionId: sessionStorage.getItem(SESSION_KEY) || `sess_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
        logs: [],
        lastAction: null,
        initialized: false
    };

    const RULES = [
        {
            test: ({ message }) => /cannot destructure property.+routesx/i.test(message || ''),
            solution: 'Referencia de configuración incorrecta.',
            exactFix: 'Cambiar CONFIG.ROUTESX por CONFIG.ROUTES.',
            fixSnippet: 'const { LOGIN } = CONFIG.ROUTES;',
            reviewFiles: ['frontend/js/login.js', 'frontend/js/config.js']
        },
        {
            test: ({ message }) => /routesx/i.test(message || ''),
            solution: 'Constante inexistente en runtime.',
            exactFix: 'Usar el objeto CONFIG.ROUTES definido en config.js.',
            fixSnippet: 'window.location.href = CONFIG.ROUTES.LOGIN;',
            reviewFiles: ['frontend/js/login.js', 'frontend/js/config.js']
        },
        {
            test: ({ message }) => /is not defined/i.test(message || ''),
            solution: 'Identificador no declarado/importado.',
            exactFix: 'Declarar la variable o corregir el nombre exacto del símbolo.',
            fixSnippet: 'const userData = ...; // o importar correctamente',
            reviewFiles: ['frontend/js']
        },
        {
            test: ({ message }) => /unexpected token/i.test(message || ''),
            solution: 'Error de sintaxis JavaScript.',
            exactFix: 'Corregir la expresión en la línea reportada (paréntesis/llaves/punto y coma).',
            fixSnippet: 'const value = expression;',
            reviewFiles: ['frontend/js']
        },
        {
            test: ({ status, url }) => status === 500 && /action=diag-fault/i.test(url || ''),
            solution: 'Fallo backend forzado detectado.',
            exactFix: 'Corregir json_encod(...) a json_encode(...) en usuarios.php.',
            fixSnippet: 'echo json_encode($payload);',
            reviewFiles: ['backend/api/controllers/usuarios.php']
        },
        {
            test: ({ status }) => status === 404,
            solution: 'Endpoint o recurso no encontrado.',
            exactFix: 'Verificar ruta exacta del endpoint y parámetros enviados.',
            fixSnippet: 'fetch(CONFIG.API.ENDPOINTS.USUARIOS + "?action=login")',
            reviewFiles: ['frontend/js/api.js', 'backend/api/index.php']
        },
        {
            test: ({ status }) => status === 401,
            solution: 'No autorizado / sesión inválida.',
            exactFix: 'Renovar token o reloguear y reenviar Authorization Bearer válido.',
            fixSnippet: 'headers.Authorization = `Bearer ${Auth.getToken()}`;',
            reviewFiles: ['frontend/js/auth.js', 'backend/api/middleware/AuthMiddleware.php']
        }
    ];

    sessionStorage.setItem(SESSION_KEY, state.sessionId);

    const safeJsonParse = (value, fallback) => {
        try {
            return JSON.parse(value);
        } catch (_) {
            return fallback;
        }
    };

    const getCurrentView = () => {
        const file = window.location.pathname.split('/').pop() || 'unknown';
        return file.toLowerCase();
    };

    const buildSelector = (el) => {
        if (!el) return 'unknown';
        if (el.id) return `#${el.id}`;
        if (el.dataset && el.dataset.section) return `[data-section="${el.dataset.section}"]`;
        if (el.name) return `${el.tagName.toLowerCase()}[name="${el.name}"]`;
        if (el.className && typeof el.className === 'string') {
            const cls = el.className.trim().split(/\s+/).slice(0, 2).join('.');
            if (cls) return `${el.tagName.toLowerCase()}.${cls}`;
        }
        return el.tagName ? el.tagName.toLowerCase() : 'unknown';
    };

    const getButtonContext = (target) => {
        const btn = target.closest('button, [role="button"], input[type="submit"], input[type="button"], a.btn');
        if (!btn) return null;

        const text = (btn.innerText || btn.value || btn.getAttribute('title') || '').trim().slice(0, 120);
        return {
            selector: buildSelector(btn),
            text: text || 'Sin texto',
            page: getCurrentView(),
            ts: Date.now()
        };
    };

    const inferReviewFiles = ({ status, url, message, page, source }) => {
        const files = new Set();

        if (page) files.add(`frontend/${page}`);
        if (source) files.add(source);
        if (url) files.add('frontend/js/api.js');

        const combined = `${status || ''} ${url || ''} ${message || ''}`.toLowerCase();

        if (combined.includes('usuarios')) {
            files.add('frontend/js/login.js');
            files.add('backend/api/controllers/usuarios.php');
        }
        if (combined.includes('carrito')) {
            files.add('frontend/js/cart.js');
            files.add('backend/api/controllers/carrito.php');
        }
        if (combined.includes('ventas')) {
            files.add('frontend/js/receipt.js');
            files.add('backend/api/controllers/ventas.php');
        }
        if (combined.includes('factur')) {
            files.add('frontend/js/facturacion.js');
            files.add('backend/api/controllers/facturacion.php');
        }

        return Array.from(files).slice(0, 6);
    };

    const inferSolution = ({ status, message, url }) => {
        const msg = (message || '').toLowerCase();
        const targetUrl = (url || '').toLowerCase();

        for (const rule of RULES) {
            if (rule.test({ status, message, url })) {
                return {
                    solution: rule.solution,
                    exactFix: rule.exactFix,
                    fixSnippet: rule.fixSnippet,
                    reviewFiles: rule.reviewFiles
                };
            }
        }

        if (msg.includes('cannot destructure property') && msg.includes('routesx')) {
            return {
                solution: 'Referencia de configuración incorrecta.',
                exactFix: 'Usar CONFIG.ROUTES en lugar de CONFIG.ROUTESX.',
                fixSnippet: 'const { LOGIN } = CONFIG.ROUTES;',
                reviewFiles: ['frontend/js/login.js', 'frontend/js/config.js']
            };
        }

        if (status === 401 || msg.includes('token') || msg.includes('sesión')) {
            return {
                solution: 'No autorizado / sesión inválida.',
                exactFix: 'Validar token JWT y reloguear usuario si está expirado.',
                fixSnippet: 'Auth.clearLocalSession(); window.location.href = CONFIG.ROUTES.LOGIN;',
                reviewFiles: ['frontend/js/auth.js', 'backend/api/middleware/AuthMiddleware.php']
            };
        }
        if (status === 404 || msg.includes('not found') || msg.includes('no encontrado')) {
            return {
                solution: 'Recurso no encontrado.',
                exactFix: 'Corregir URL/acción del endpoint y validar que el controlador exista.',
                fixSnippet: 'GET /backend/api/index.php?resource=usuarios',
                reviewFiles: ['frontend/js/api.js', 'backend/api/index.php']
            };
        }
        if (status === 400 || msg.includes('inválido') || msg.includes('requerido')) {
            return {
                solution: 'Validación fallida en entrada.',
                exactFix: 'Completar campos requeridos y respetar formato esperado.',
                fixSnippet: '{ email, password } // ambos obligatorios',
                reviewFiles: ['frontend/js/login.js', 'backend/api/controllers']
            };
        }
        if (status >= 500 || msg.includes('sql') || msg.includes('mysql')) {
            return {
                solution: 'Error interno del servidor.',
                exactFix: 'Revisar archivo/línea del backend log y corregir consulta o excepción.',
                fixSnippet: 'if (!$stmt) { throw new Error($conexion->error); }',
                reviewFiles: ['backend/api/controllers', 'backend/api/models']
            };
        }
        if (msg.includes('failed to fetch') || msg.includes('network')) {
            return {
                solution: 'Fallo de red/CORS.',
                exactFix: 'Verificar backend encendido, URL base correcta y headers CORS permitidos.',
                fixSnippet: 'Access-Control-Allow-Headers: X-Request-ID, Authorization, Content-Type',
                reviewFiles: ['frontend/js/config.js', 'backend/api/cors.php']
            };
        }

        return {
            solution: 'No hay regla exacta para este error.',
            exactFix: 'Usar archivo/línea reportados para crear una regla específica nueva en diagnostic-logger.',
            fixSnippet: '',
            reviewFiles: ['frontend/js/diagnostic-logger.js']
        };
    };

    const persist = () => {
        try {
            const clipped = state.logs.slice(-MAX_LOGS);
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(clipped));
        } catch (_) {
        }
    };

    const printConsole = (level, title, payload) => {
        const method = level === 'error' ? 'error' : (level === 'warn' ? 'warn' : 'info');
        const prefix = `[DIAG][${level.toUpperCase()}] ${title}`;

        console.groupCollapsed(prefix);
        console[method](payload.message || title);
        if (payload.file) console.info('Archivo:', payload.file);
        if (payload.line) console.info('Línea:', payload.line);
        if (payload.column) console.info('Columna:', payload.column);
        if (payload.status) console.info('HTTP:', payload.status);
        if (payload.request_id) console.info('Request ID:', payload.request_id);
        if (payload.selector) console.info('Acción UI:', payload.selector, '-', payload.action_text || '');
        if (payload.solution) console.info('Solución:', payload.solution);
        if (payload.exact_fix) console.info('Fix exacto:', payload.exact_fix);
        if (payload.fix_snippet) console.info('Snippet:', payload.fix_snippet);
        if (payload.review_files && payload.review_files.length) {
            console.info('Revisar:', payload.review_files.join(', '));
        }
        if (payload.context) console.debug('Contexto:', payload.context);
        console.groupEnd();
    };

    const addLog = (level, title, payload = {}) => {
        const entry = {
            ts: new Date().toISOString(),
            level,
            title,
            session_id: state.sessionId,
            page: getCurrentView(),
            ...payload
        };

        state.logs.push(entry);
        if (state.logs.length > MAX_LOGS) {
            state.logs = state.logs.slice(-MAX_LOGS);
        }

        persist();
        printConsole(level, title, entry);
        return entry;
    };

    const markActionOutcome = (level, message, extra = {}) => {
        const action = state.lastAction;
        if (!action) return;

        const resolution = inferSolution({ message });

        addLog(level, 'Resultado de acción UI', {
            message,
            selector: action.selector,
            action_text: action.text,
            action_age_ms: Date.now() - action.ts,
            solution: resolution.solution,
            exact_fix: resolution.exactFix,
            fix_snippet: resolution.fixSnippet,
            review_files: Array.from(new Set([
                ...inferReviewFiles({
                message,
                page: action.page,
                source: 'frontend/js/diagnostic-logger.js'
                }),
                ...(resolution.reviewFiles || [])
            ])).slice(0, 8),
            context: extra
        });
    };

    const wrapNotify = () => {
        if (!window.Notify || window.Notify.__diagWrapped) return;

        const original = {
            success: window.Notify.success?.bind(window.Notify),
            warning: window.Notify.warning?.bind(window.Notify),
            error: window.Notify.error?.bind(window.Notify),
            info: window.Notify.info?.bind(window.Notify)
        };

        if (original.success) {
            window.Notify.success = (msg, ...args) => {
                markActionOutcome('info', msg, { source: 'Notify.success' });
                return original.success(msg, ...args);
            };
        }

        if (original.warning) {
            window.Notify.warning = (msg, ...args) => {
                markActionOutcome('warn', msg, { source: 'Notify.warning' });
                return original.warning(msg, ...args);
            };
        }

        if (original.error) {
            window.Notify.error = (msg, ...args) => {
                markActionOutcome('error', msg, { source: 'Notify.error' });
                return original.error(msg, ...args);
            };
        }

        if (original.info) {
            window.Notify.info = (msg, ...args) => {
                markActionOutcome('info', msg, { source: 'Notify.info' });
                return original.info(msg, ...args);
            };
        }

        window.Notify.__diagWrapped = true;
    };

    const initialize = () => {
        if (state.initialized) return;

        const persisted = safeJsonParse(sessionStorage.getItem(STORAGE_KEY), []);
        if (Array.isArray(persisted)) {
            state.logs = persisted.slice(-MAX_LOGS);
        }

        document.addEventListener('click', (event) => {
            const context = getButtonContext(event.target);
            if (!context) return;

            state.lastAction = context;
            addLog('info', 'Acción UI detectada', {
                message: 'Click de usuario',
                selector: context.selector,
                action_text: context.text,
                context
            });
        }, true);

        window.addEventListener('error', (event) => {
            addLog('error', 'Error JavaScript', {
                message: event.message || 'Error no controlado',
                file: event.filename || 'unknown',
                line: event.lineno || null,
                column: event.colno || null,
                solution: inferSolution({ message: event.message || '' }).solution,
                exact_fix: inferSolution({ message: event.message || '' }).exactFix,
                fix_snippet: inferSolution({ message: event.message || '' }).fixSnippet,
                review_files: Array.from(new Set([
                    ...inferReviewFiles({
                    message: event.message || '',
                    page: getCurrentView(),
                    source: event.filename || 'frontend/js'
                    }),
                    ...(inferSolution({ message: event.message || '' }).reviewFiles || [])
                ])).slice(0, 8)
            });
        });

        window.addEventListener('unhandledrejection', (event) => {
            const reason = event.reason;
            const message = reason?.message || String(reason || 'Unhandled rejection');
            const resolution = inferSolution({ message });
            addLog('error', 'Promesa no manejada', {
                message,
                solution: resolution.solution,
                exact_fix: resolution.exactFix,
                fix_snippet: resolution.fixSnippet,
                review_files: Array.from(new Set([
                    ...inferReviewFiles({ message, page: getCurrentView(), source: 'frontend/js' }),
                    ...(resolution.reviewFiles || [])
                ])).slice(0, 8)
            });
        });

        wrapNotify();

        addLog('info', 'Sesión iniciada', {
            message: 'Logger de diagnóstico activo',
            session_id: state.sessionId,
            review_files: ['frontend/js/diagnostic-logger.js', 'frontend/js/api.js']
        });

        state.initialized = true;
    };

    const buildRequestMeta = (url, method) => {
        const requestId = `req_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
        const action = state.lastAction;

        return {
            requestId,
            url,
            method,
            view: getCurrentView(),
            action: action?.selector || 'unknown',
            actionText: action?.text || 'N/A'
        };
    };

    const logApiResult = (meta, status, responseData, durationMs) => {
        const isError = status >= 400 || responseData?.success === false;
        const message = responseData?.error || responseData?.message || 'Respuesta API procesada';
        const resolution = inferSolution({ status, message, url: meta.url });

        addLog(isError ? (status >= 500 ? 'error' : 'warn') : 'info', 'Resultado de llamada API', {
            message,
            status,
            request_id: meta.requestId,
            selector: meta.action,
            action_text: meta.actionText,
            solution: resolution.solution,
            exact_fix: resolution.exactFix,
            fix_snippet: resolution.fixSnippet,
            review_files: Array.from(new Set([
                ...inferReviewFiles({
                status,
                url: meta.url,
                message,
                page: meta.view,
                source: 'frontend/js/api.js'
                }),
                ...(resolution.reviewFiles || [])
            ])).slice(0, 8),
            context: {
                method: meta.method,
                url: meta.url,
                duration_ms: durationMs
            }
        });
    };

    const logApiNetworkError = (meta, error) => {
        const message = error?.message || 'Error de red';
        const resolution = inferSolution({ message, url: meta?.url });

        addLog('error', 'Fallo de red en API', {
            message,
            request_id: meta?.requestId,
            selector: meta?.action,
            action_text: meta?.actionText,
            solution: resolution.solution,
            exact_fix: resolution.exactFix,
            fix_snippet: resolution.fixSnippet,
            review_files: Array.from(new Set([
                ...inferReviewFiles({
                message,
                url: meta?.url,
                page: meta?.view,
                source: 'frontend/js/api.js'
                }),
                ...(resolution.reviewFiles || [])
            ])).slice(0, 8),
            context: {
                method: meta?.method,
                url: meta?.url
            }
        });
    };

    const logAuth = (event, context = {}) => {
        addLog('info', 'Evento de autenticación', {
            message: event,
            review_files: ['frontend/js/auth.js', 'backend/api/controllers/usuarios.php'],
            context
        });
    };

    initialize();

    return {
        log: addLog,
        markActionOutcome,
        buildRequestMeta,
        logApiResult,
        logApiNetworkError,
        logAuth,
        getLogs: () => [...state.logs],
        getSessionId: () => state.sessionId
    };
})();

window.DiagnosticLogger = DiagnosticLogger;
