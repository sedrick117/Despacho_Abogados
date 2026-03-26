-- Migración: soporte de sesiones JWT persistidas
-- Ejecutar en phpMyAdmin sobre la base de datos `Despacho`

CREATE TABLE IF NOT EXISTS auth_sessions (
  id_session INT(11) NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_session),
  UNIQUE KEY uq_auth_sessions_token_hash (token_hash),
  KEY idx_auth_sessions_usuario_expires (id_usuario, expires_at),
  KEY idx_auth_sessions_expires (expires_at),
  CONSTRAINT fk_auth_sessions_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_token_blacklist (
  id_blacklist INT(11) NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  reason ENUM('logout','password_change','admin_revoke','expired') NOT NULL DEFAULT 'logout',
  revoked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id_blacklist),
  UNIQUE KEY uq_auth_blacklist_token_hash (token_hash),
  KEY idx_auth_blacklist_usuario (id_usuario),
  KEY idx_auth_blacklist_expires (expires_at),
  CONSTRAINT fk_auth_blacklist_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_login_attempts (
  id_attempt INT(11) NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_attempt),
  KEY idx_auth_attempts_usuario_fecha (id_usuario, created_at),
  KEY idx_auth_attempts_email_fecha (email, created_at),
  CONSTRAINT fk_auth_attempts_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
