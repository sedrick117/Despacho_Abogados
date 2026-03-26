<?php

class DiagnosticLogger
{
    private static string $source = 'unknown';
    private const RULES = [
        [
            'pattern' => '/undefined function\s+json_encod\s*\(/i',
            'solution' => 'Función escrita con typo en PHP.',
            'exact_fix' => 'Reemplazar json_encod(...) por json_encode(...).',
            'fix_snippet' => 'echo json_encode($payload);',
            'review_files' => ['backend/api/controllers/usuarios.php']
        ],
        [
            'pattern' => '/cannot destructure property.+routesx/i',
            'solution' => 'Referencia de constante/objeto incorrecta en frontend.',
            'exact_fix' => 'Usar CONFIG.ROUTES en lugar de CONFIG.ROUTESX.',
            'fix_snippet' => 'const { LOGIN } = CONFIG.ROUTES;',
            'review_files' => ['frontend/js/login.js', 'frontend/js/config.js']
        ],
        [
            'pattern' => '/undefined function\s+/i',
            'solution' => 'Llamada a función no existente o sin include/require.',
            'exact_fix' => 'Corregir nombre de función o agregar require_once del archivo que la define.',
            'fix_snippet' => 'require_once __DIR__ . \'/ruta/archivo.php\';',
            'review_files' => ['backend/api/controllers', 'backend/api/models']
        ],
        [
            'pattern' => '/undefined (index|array key)/i',
            'solution' => 'Acceso a índice inexistente en arreglo superglobal.',
            'exact_fix' => 'Validar existencia con isset() o usar operador null coalescing.',
            'fix_snippet' => '$email = $_POST[\'email\'] ?? null;',
            'review_files' => ['backend/api/controllers']
        ],
        [
            'pattern' => '/call to a member function.+on null/i',
            'solution' => 'Se invocó método sobre variable nula.',
            'exact_fix' => 'Validar que el objeto exista antes de usarlo o corregir el flujo de inicialización.',
            'fix_snippet' => 'if ($obj === null) { throw new Exception(\'Objeto no inicializado\'); }',
            'review_files' => ['backend/api/controllers', 'backend/api/models']
        ],
        [
            'pattern' => '/sql|mysql|query/i',
            'solution' => 'Fallo en consulta o conexión SQL.',
            'exact_fix' => 'Revisar SQL exacto, tipos de parámetros bind_param y existencia de columnas/tablas.',
            'fix_snippet' => 'if (!$stmt) { throw new Exception($conexion->error); }',
            'review_files' => ['backend/api/models', 'backend/database/despacho.sql']
        ],
        [
            'pattern' => '/facturacion response.+datos de facturaci[oó]n no encontrados/i',
            'solution' => 'No existe registro de datos de facturación para el usuario autenticado.',
            'exact_fix' => 'Registrar datos fiscales del usuario antes de consultar facturación (POST action=registrar_cliente_facturacion).',
            'fix_snippet' => 'POST /backend/api/controllers/facturacion.php?action=registrar_cliente_facturacion',
            'review_files' => ['backend/api/controllers/facturacion.php', 'frontend/js/receipt.js']
        ],
        [
            'pattern' => '/facturacion response.+venta no encontrada/i',
            'solution' => 'La venta indicada no existe en la tabla ventas.',
            'exact_fix' => 'Enviar un venta_id válido existente y perteneciente al usuario autenticado.',
            'fix_snippet' => 'SELECT id_venta FROM ventas WHERE id_venta = ?;',
            'review_files' => ['backend/api/controllers/facturacion.php', 'backend/api/controllers/ventas.php']
        ],
        [
            'pattern' => '/facturacion response.+cliente de facturaci[oó]n no encontrado/i',
            'solution' => 'El cliente_facturacion_id no corresponde al usuario autenticado.',
            'exact_fix' => 'Usar cliente_facturacion_id del mismo id_usuario autenticado.',
            'fix_snippet' => 'SELECT * FROM clientes_facturacion WHERE id_facturacion = ? AND id_usuario = ?;',
            'review_files' => ['backend/api/controllers/facturacion.php']
        ],
        [
            'pattern' => '/controller no encontrado|resource=no_existe|not found/i',
            'solution' => 'El recurso solicitado no existe en el router/controlador.',
            'exact_fix' => 'Corregir el parámetro resource/action para apuntar a un controlador existente en backend/api/controllers.',
            'fix_snippet' => 'GET /backend/api/index.php?resource=usuarios',
            'review_files' => ['backend/api/index.php', 'backend/api/controllers']
        ]
    ];

    public static function boot(string $source): void
    {
        self::$source = $source;

        set_exception_handler(function (Throwable $exception): void {
            self::logException($exception, self::$source, [
                'review_files' => [self::$source, basename((string)$exception->getFile())]
            ]);

            if (!headers_sent()) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error' => 'Error interno del servidor',
                    'request_id' => self::requestId()
                ]);
            }
        });

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            $resolution = self::buildResolution($message, 500);

            self::log('error', self::$source, 'PHP runtime warning/error', [
                'severity' => $severity,
                'error_message' => $message,
                'error_file' => $file,
                'error_line' => $line,
                'suggested_solution' => $resolution['suggested_solution'],
                'exact_fix' => $resolution['exact_fix'],
                'fix_snippet' => $resolution['fix_snippet'],
                'review_files' => [basename($file), self::$source]
            ]);

            return false;
        });

        register_shutdown_function(function (): void {
            $lastError = error_get_last();
            $status = http_response_code();

            if ($lastError !== null && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $resolution = self::buildResolution((string)$lastError['message'], 500);

                self::log('fatal', self::$source, 'Fatal shutdown error', [
                    'error_type' => $lastError['type'],
                    'error_message' => $lastError['message'],
                    'error_file' => $lastError['file'],
                    'error_line' => $lastError['line'],
                    'status_code' => 500,
                    'suggested_solution' => $resolution['suggested_solution'],
                    'exact_fix' => $resolution['exact_fix'],
                    'fix_snippet' => $resolution['fix_snippet'],
                    'review_files' => [basename($lastError['file']), self::$source]
                ]);
                return;
            }

            if ($status >= 300) {
                $resolution = self::buildResolution('HTTP status ' . $status, $status);

                self::log(self::levelFromStatus($status), self::$source, 'HTTP response with notable status', [
                    'status_code' => $status,
                    'status_class' => self::statusClass($status),
                    'suggested_solution' => $resolution['suggested_solution'],
                    'exact_fix' => $resolution['exact_fix'],
                    'fix_snippet' => $resolution['fix_snippet'],
                    'review_files' => [self::$source]
                ]);
            }
        });
    }

    public static function logRequestStart(array $extra = []): void
    {
        self::log('info', self::$source, 'Request started', array_merge([
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'query' => $_GET,
            'ui_action' => $_SERVER['HTTP_X_DIAG_ACTION'] ?? null,
            'ui_view' => $_SERVER['HTTP_X_DIAG_VIEW'] ?? null
        ], $extra));
    }

    public static function logAuthEvent(string $event, array $context = []): void
    {
        self::log('info', 'auth', $event, $context);
    }

    public static function logException(Throwable $exception, string $source = 'backend', array $context = []): void
    {
        $resolution = self::buildResolution($exception->getMessage(), 500);

        self::log('error', $source, $exception->getMessage(), array_merge([
            'exception_class' => get_class($exception),
            'error_file' => $exception->getFile(),
            'error_line' => $exception->getLine(),
            'trace' => self::sanitizeTrace($exception->getTraceAsString()),
            'suggested_solution' => $resolution['suggested_solution'],
            'exact_fix' => $resolution['exact_fix'],
            'fix_snippet' => $resolution['fix_snippet'],
            'review_files' => array_values(array_unique(array_merge(
                [basename((string)$exception->getFile()), $source],
                $resolution['review_files']
            )))
        ], $context));
    }

    public static function logHttpResult(int $statusCode, string $message, array $context = []): void
    {
        $level = self::levelFromStatus($statusCode);
        $messageForRules = trim($message . ' ' . (string)($context['payload_error'] ?? ''));
        $resolution = self::buildResolution($messageForRules, $statusCode);

        self::log($level, self::$source, $message, array_merge([
            'status_code' => $statusCode,
            'status_class' => self::statusClass($statusCode),
            'suggested_solution' => $resolution['suggested_solution'],
            'exact_fix' => $resolution['exact_fix'],
            'fix_snippet' => $resolution['fix_snippet'],
            'review_files' => array_values(array_unique(array_merge([self::$source], $resolution['review_files'])))
        ], $context));
    }

    public static function log(string $level, string $source, string $message, array $context = []): void
    {
        $payload = [
            'timestamp' => date('c'),
            'level' => $level,
            'source' => $source,
            'message' => $message,
            'request_id' => self::requestId(),
            'method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'uri' => $_SERVER['REQUEST_URI'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'context' => self::sanitizeContext($context)
        ];

        self::writeLine('diagnostics', $payload);
    }

    public static function requestId(): string
    {
        if (!empty($_SERVER['REQUEST_ID'])) {
            return (string)$_SERVER['REQUEST_ID'];
        }

        $headerId = $_SERVER['HTTP_X_REQUEST_ID'] ?? null;
        if (!empty($headerId)) {
            $_SERVER['REQUEST_ID'] = (string)$headerId;
            return (string)$headerId;
        }

        $generated = 'req_' . bin2hex(random_bytes(6)) . '_' . time();
        $_SERVER['REQUEST_ID'] = $generated;
        return $generated;
    }

    private static function writeLine(string $channel, array $payload): void
    {
        $dir = self::logsDirectory();
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $jsonlName = sprintf('%s-%s.jsonl', $channel, date('Y-m-d'));
        $logName = sprintf('%s-%s.log', $channel, date('Y-m-d'));
        $jsonlPath = $dir . DIRECTORY_SEPARATOR . $jsonlName;
        $logPath = $dir . DIRECTORY_SEPARATOR . $logName;

        @file_put_contents($jsonlPath, json_encode($payload, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
        @file_put_contents($logPath, self::formatReadableEntry($payload), FILE_APPEND | LOCK_EX);
    }

    private static function formatReadableEntry(array $payload): string
    {
        $context = $payload['context'] ?? [];
        $statusCode = $context['status_code'] ?? 'N/A';
        $statusClass = $context['status_class'] ?? 'N/A';
        $solution = $context['suggested_solution'] ?? 'N/A';
        $exactFix = $context['exact_fix'] ?? 'N/A';
        $fixSnippet = $context['fix_snippet'] ?? '';
        $reviewFiles = isset($context['review_files']) && is_array($context['review_files'])
            ? implode(', ', $context['review_files'])
            : 'N/A';
        $errorFile = $context['error_file'] ?? 'N/A';
        $errorLine = $context['error_line'] ?? 'N/A';

        return "[{$payload['timestamp']}] " . strtoupper((string)$payload['level']) . " {$payload['source']}\n"
            . "Request ID: {$payload['request_id']}\n"
            . "Método: " . ($payload['method'] ?? 'N/A') . "\n"
            . "URI: " . ($payload['uri'] ?? 'N/A') . "\n"
            . "Status: {$statusCode} ({$statusClass})\n"
            . "Mensaje: " . ($payload['message'] ?? 'N/A') . "\n"
            . "Archivo: {$errorFile}\n"
            . "Línea: {$errorLine}\n"
            . "Sugerencia: {$solution}\n"
            . "Fix exacto: {$exactFix}\n"
            . ($fixSnippet !== '' ? "Snippet: {$fixSnippet}\n" : '')
            . "Revisar: {$reviewFiles}\n"
            . str_repeat('-', 84) . "\n";
    }

    private static function logsDirectory(): string
    {
        $root = dirname(__DIR__, 3);
        $customDir = getenv('DIAG_LOG_DIR');

        if (is_string($customDir) && trim($customDir) !== '') {
            return trim($customDir);
        }

        $hiddenPath = $root . DIRECTORY_SEPARATOR . '.tools' . DIRECTORY_SEPARATOR . '.runtime' . DIRECTORY_SEPARATOR . '.logs';
        $legacyPath = $root . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'logs';

        if (is_dir($hiddenPath) || !is_dir($legacyPath)) {
            return $hiddenPath;
        }

        return $legacyPath;
    }

    private static function sanitizeContext(array $context): array
    {
        $redactedKeys = ['password', 'token', 'authorization', 'jwt', 'secret'];
        foreach ($context as $key => $value) {
            $keyLower = strtolower((string)$key);
            foreach ($redactedKeys as $redacted) {
                if (str_contains($keyLower, $redacted)) {
                    $context[$key] = '[REDACTED]';
                }
            }

            if (is_string($value) && strlen($value) > 2000) {
                $context[$key] = substr($value, 0, 2000) . '...';
            }
        }

        return $context;
    }

    private static function sanitizeTrace(string $trace): string
    {
        return substr($trace, 0, 3000);
    }

    private static function buildHint(string $message, int $statusCode): string
    {
        $lower = strtolower($message);

        if (str_contains($lower, 'undefined function json_encod')) {
            return 'Corregir typo: reemplazar json_encod(...) por json_encode(...) en el controlador reportado.';
        }

        if (str_contains($lower, 'undefined function')) {
            return 'La función llamada no existe o no está importada; revisar nombre exacto y require/include del archivo.';
        }

        if (str_contains($lower, 'undefined index') || str_contains($lower, 'undefined array key')) {
            return 'Validar existencia de índices en $_GET/$_POST/$_SERVER antes de accederlos.';
        }

        if (str_contains($lower, 'call to a member function') && str_contains($lower, 'on null')) {
            return 'El objeto es null; validar inicialización y resultado de consultas antes de invocar métodos.';
        }

        if ($statusCode >= 300 && $statusCode < 400) {
            return 'Status de redirección detectado; validar Location/header de redirección y flujo esperado del endpoint.';
        }

        if ($statusCode === 404 || str_contains($lower, 'not found') || str_contains($lower, 'no encontrado')) {
            return 'Revisar la ruta solicitada, nombre del controlador y parámetros requeridos.';
        }

        if ($statusCode === 401 || str_contains($lower, 'token') || str_contains($lower, 'sesión')) {
            return 'Verificar autenticación JWT, expiración de sesión y encabezado Authorization.';
        }

        if ($statusCode === 400 || str_contains($lower, 'requerido') || str_contains($lower, 'inválido')) {
            return 'Validar campos obligatorios y formato de entrada antes de enviar la solicitud.';
        }

        if ($statusCode >= 500 || str_contains($lower, 'sql') || str_contains($lower, 'mysql') || str_contains($lower, 'query')) {
            return 'Revisar consulta SQL, conexión a base de datos y manejo de excepciones en el modelo/controlador.';
        }

        return 'Revisar el controlador, validaciones previas y archivos relacionados con este flujo.';
    }

    private static function buildResolution(string $message, int $statusCode): array
    {
        foreach (self::RULES as $rule) {
            if (preg_match($rule['pattern'], $message)) {
                return [
                    'suggested_solution' => $rule['solution'],
                    'exact_fix' => $rule['exact_fix'],
                    'fix_snippet' => $rule['fix_snippet'],
                    'review_files' => $rule['review_files']
                ];
            }
        }

        return [
            'suggested_solution' => self::buildHint($message, $statusCode),
            'exact_fix' => self::buildFallbackExactFix($message, $statusCode),
            'fix_snippet' => self::buildFallbackSnippet($message, $statusCode),
            'review_files' => [self::$source]
        ];
    }

    private static function buildFallbackExactFix(string $message, int $statusCode): string
    {
        $lower = strtolower($message);

        if ($statusCode >= 300 && $statusCode < 400) {
            return 'Validar header Location y destino final; confirmar que la redirección esperada no entra en bucle.';
        }

        if ($statusCode === 404 || str_contains($lower, 'not found') || str_contains($lower, 'no encontrado')) {
            return 'Corregir ruta/acción solicitada y verificar que el archivo controlador exista en backend/api/controllers.';
        }

        if ($statusCode === 401) {
            return 'Renovar autenticación y enviar Authorization: Bearer <token> válido en la solicitud.';
        }

        if ($statusCode === 403) {
            return 'Ajustar autorización: el recurso debe pertenecer al usuario autenticado o al rol permitido.';
        }

        if ($statusCode === 400) {
            return 'Corregir payload/parámetros requeridos y respetar tipos/formatos esperados por el controlador.';
        }

        if ($statusCode >= 500 || str_contains($lower, 'sql') || str_contains($lower, 'mysql') || str_contains($lower, 'query')) {
            return 'Corregir la causa en servidor: validar SQL, bind_param, includes requeridos y manejo de excepciones.';
        }

        if (str_contains($lower, 'undefined function')) {
            return 'Corregir nombre de función e incluir el archivo origen con require_once antes de invocarla.';
        }

        return 'Revisar el mensaje exacto y aplicar corrección puntual en el controlador indicado por source/error_file.';
    }

    private static function buildFallbackSnippet(string $message, int $statusCode): string
    {
        $lower = strtolower($message);

        if ($statusCode === 404) {
            return 'GET /backend/api/index.php?resource=usuarios';
        }

        if ($statusCode === 401) {
            return 'Authorization: Bearer <jwt>'; 
        }

        if ($statusCode === 400) {
            return '$required = $data[\'campo\'] ?? null;';
        }

        if ($statusCode >= 500 || str_contains($lower, 'sql') || str_contains($lower, 'mysql') || str_contains($lower, 'query')) {
            return 'if (!$stmt) { throw new Exception($conexion->error); }';
        }

        return '';
    }

    private static function statusClass(int $statusCode): string
    {
        if ($statusCode >= 300 && $statusCode < 400) {
            return '3xx';
        }
        if ($statusCode >= 400 && $statusCode < 500) {
            return '4xx';
        }
        if ($statusCode >= 500 && $statusCode < 600) {
            return '5xx';
        }
        return 'other';
    }

    private static function levelFromStatus(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'error';
        }
        if ($statusCode >= 400) {
            return 'warn';
        }
        if ($statusCode >= 300) {
            return 'info';
        }
        return 'info';
    }
}
