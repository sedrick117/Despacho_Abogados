<?php
require_once __DIR__ . '/../config/JwtHandler.php';

class AuthMiddleware {
    public static function requireAuth() {
        $jwt = new JwtHandler();
        $token = $jwt->getTokenFromHeader();

        if (!$token) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Token no proporcionado']);
            exit;
        }

        $token_result = $jwt->verifyToken($token);
        if (!$token_result['valid']) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => $token_result['error'] ?? 'Token inválido o expirado',
                'revoked' => (bool)($token_result['revoked'] ?? false),
                'expired' => (bool)($token_result['expired'] ?? false)
            ]);
            exit;
        }

        return [
            'payload' => $token_result['payload'],
            'token' => $token
        ];
    }

    public static function requireAuthUserId() {
        $auth = self::requireAuth();
        return intval($auth['payload']['id_usuario'] ?? 0);
    }
}
