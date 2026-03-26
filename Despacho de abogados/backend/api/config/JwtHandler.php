<?php
/**
 * JwtHandler.php - Manejo de JWT para autenticación
 */

class JwtHandler {
    private $secret_key = 'your-secret-key-change-this';
    private $algorithm = 'HS256';
    private $expires_in = 86400;
    private $use_persistence = false;
    private $db = null;

    public function __construct() {
        if (!defined('JWT_SECRET_KEY')) {
            require_once __DIR__ . '/global.php';
        }

        $this->secret_key = defined('JWT_SECRET_KEY') ? JWT_SECRET_KEY : $this->secret_key;
        $this->algorithm = defined('JWT_ALGORITHM') ? JWT_ALGORITHM : $this->algorithm;
        $this->expires_in = defined('JWT_EXPIRES_IN') ? JWT_EXPIRES_IN : 604800;
        $this->use_persistence = defined('ENABLE_JWT_PERSISTENCE') ? ENABLE_JWT_PERSISTENCE : false;

        if ($this->use_persistence) {
            if (!isset($GLOBALS['conn']) || !($GLOBALS['conn'] instanceof mysqli)) {
                require_once __DIR__ . '/conexion.php';
            }
            $this->db = isset($GLOBALS['conn']) && ($GLOBALS['conn'] instanceof mysqli) ? $GLOBALS['conn'] : null;
        }
    }

    /**
     * Generar JWT Token
     */
    public function generateToken($payload) {
        // Header
        $header = [
            'typ' => 'JWT',
            'alg' => $this->algorithm
        ];

        // Payload con timestamps
        $payload['iat'] = time(); // emitido en
        $payload['exp'] = time() + $this->expires_in; // expira en

        // Codificar header y payload en base64
        $header_encoded = $this->base64UrlEncode(json_encode($header));
        $payload_encoded = $this->base64UrlEncode(json_encode($payload));

        // Crear firma
        $signature = hash_hmac(
            'sha256',
            $header_encoded . '.' . $payload_encoded,
            $this->secret_key,
            true
        );
        $signature_encoded = $this->base64UrlEncode($signature);

        // Retornar JWT completo
        $token = $header_encoded . '.' . $payload_encoded . '.' . $signature_encoded;

        if ($this->use_persistence && $this->db && isset($payload['id_usuario'])) {
            $this->storeSession(
                intval($payload['id_usuario']),
                $token,
                intval($payload['exp']),
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            );
        }

        return $token;
    }

    /**
     * Verificar y decodificar JWT Token
     */
    public function verifyToken($token) {
        try {
            // Dividir el token en sus 3 partes
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                return [
                    'valid' => false,
                    'error' => 'Token inválido: formato incorrecto'
                ];
            }

            $header_encoded = $parts[0];
            $payload_encoded = $parts[1];
            $signature_encoded = $parts[2];

            // Verificar firma
            $signature = hash_hmac(
                'sha256',
                $header_encoded . '.' . $payload_encoded,
                $this->secret_key,
                true
            );
            $signature_encoded_check = $this->base64UrlEncode($signature);

            if ($signature_encoded !== $signature_encoded_check) {
                return [
                    'valid' => false,
                    'error' => 'Firma inválida'
                ];
            }

            // Decodificar payload
            $payload = json_decode($this->base64UrlDecode($payload_encoded), true);

            // Verificar expiración
            if ($payload['exp'] < time()) {
                return [
                    'valid' => false,
                    'error' => 'Token expirado',
                    'expired' => true
                ];
            }

            if ($this->use_persistence && $this->db) {
                $token_hash = hash('sha256', $token);

                if ($this->isBlacklisted($token_hash)) {
                    return [
                        'valid' => false,
                        'error' => 'Token revocado',
                        'revoked' => true
                    ];
                }

                if (!$this->existsActiveSession($token_hash)) {
                    return [
                        'valid' => false,
                        'error' => 'Sesión no activa',
                        'revoked' => true
                    ];
                }

                $this->touchSession($token_hash);
            }

            return [
                'valid' => true,
                'payload' => $payload
            ];
        } catch (Exception $e) {
            return [
                'valid' => false,
                'error' => 'Error al verificar token: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener token del header Authorization
     */
    public function getTokenFromHeader() {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $auth_header = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? null);

        if (!$auth_header) {
            return null;
        }

        // El formato es "Bearer <token>"
        if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Codificar base64 URL-safe
     */
    private function base64UrlEncode($data) {
        $b64 = base64_encode($data);
        $b64 = str_replace(['+', '/', '='], ['-', '_', ''], $b64);
        return $b64;
    }

    /**
     * Decodificar base64 URL-safe
     */
    private function base64UrlDecode($data) {
        $b64 = str_replace(['-', '_'], ['+', '/'], $data);
        $b64 .= str_repeat('=', 4 - strlen($b64) % 4);
        return base64_decode($b64);
    }

    /**
     * Establecer la clave secreta (para usar clave específica)
     */
    public function setSecretKey($key) {
        $this->secret_key = $key;
    }

    /**
     * Establecer tiempo de expiración (en segundos)
     */
    public function setExpiresIn($seconds) {
        $this->expires_in = $seconds;
    }

    public function revokeToken($token, $reason = 'logout') {
        $verification = $this->verifyTokenSignature($token);
        if (!$verification['valid']) {
            return false;
        }

        if (!$this->use_persistence || !$this->db) {
            return true;
        }

        $payload = $verification['payload'];
        $id_usuario = intval($payload['id_usuario'] ?? 0);
        if ($id_usuario <= 0) {
            return false;
        }

        $token_hash = hash('sha256', $token);
        $expires_at = date('Y-m-d H:i:s', intval($payload['exp'] ?? time()));

        $stmt = $this->db->prepare(
            "INSERT INTO auth_token_blacklist (id_usuario, token_hash, reason, expires_at) 
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE reason = VALUES(reason), expires_at = VALUES(expires_at)"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("isss", $id_usuario, $token_hash, $reason, $expires_at);
        $ok = $stmt->execute();
        $stmt->close();

        $this->deleteSession($token_hash);
        return $ok;
    }

    private function verifyTokenSignature($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return [
                'valid' => false,
                'error' => 'Token inválido: formato incorrecto'
            ];
        }

        $header_encoded = $parts[0];
        $payload_encoded = $parts[1];
        $signature_encoded = $parts[2];

        $signature = hash_hmac(
            'sha256',
            $header_encoded . '.' . $payload_encoded,
            $this->secret_key,
            true
        );
        $signature_encoded_check = $this->base64UrlEncode($signature);

        if ($signature_encoded !== $signature_encoded_check) {
            return [
                'valid' => false,
                'error' => 'Firma inválida'
            ];
        }

        $payload = json_decode($this->base64UrlDecode($payload_encoded), true);
        if (!is_array($payload)) {
            return [
                'valid' => false,
                'error' => 'Payload inválido'
            ];
        }

        return [
            'valid' => true,
            'payload' => $payload
        ];
    }

    private function storeSession($id_usuario, $token, $exp_unix, $ip_address = null, $user_agent = null) {
        if (!$this->db) {
            return;
        }

        $token_hash = hash('sha256', $token);
        $expires_at = date('Y-m-d H:i:s', $exp_unix);

        $stmt = $this->db->prepare(
            "INSERT INTO auth_sessions (id_usuario, token_hash, expires_at, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
                expires_at = VALUES(expires_at),
                ip_address = VALUES(ip_address),
                user_agent = VALUES(user_agent),
                last_activity = CURRENT_TIMESTAMP"
        );

        if (!$stmt) {
            return;
        }

        $stmt->bind_param("issss", $id_usuario, $token_hash, $expires_at, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
    }

    private function existsActiveSession($token_hash) {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM auth_sessions WHERE token_hash = ? AND expires_at > NOW() LIMIT 1"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    private function isBlacklisted($token_hash) {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM auth_token_blacklist WHERE token_hash = ? LIMIT 1"
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $is_blacklisted = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $is_blacklisted;
    }

    private function touchSession($token_hash) {
        $stmt = $this->db->prepare(
            "UPDATE auth_sessions SET last_activity = CURRENT_TIMESTAMP WHERE token_hash = ? LIMIT 1"
        );

        if (!$stmt) {
            return;
        }

        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $stmt->close();
    }

    private function deleteSession($token_hash) {
        $stmt = $this->db->prepare("DELETE FROM auth_sessions WHERE token_hash = ? LIMIT 1");

        if (!$stmt) {
            return;
        }

        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $stmt->close();
    }
}
?>
