<?php
/**
 * JwtHandler.php - Manejo de JWT para autenticación
 */

class JwtHandler {
    private $secret_key = 'your-secret-key-change-this'; // CAMBIAR EN PRODUCCIÓN
    private $algorithm = 'HS256';
    private $expires_in = 86400; // 24 horas (value por defecto, puede extenderse en constructor)

    public function __construct() {
        // algunos recursos (carrito) necesitan tokens más largos; 7 días por defecto
        $this->expires_in = 604800; // 7*24*3600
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
        return $header_encoded . '.' . $payload_encoded . '.' . $signature_encoded;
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
        $headers = getallheaders();

        if (!isset($headers['Authorization'])) {
            return null;
        }

        $auth_header = $headers['Authorization'];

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
}
?>
