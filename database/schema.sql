-- Estructura de base de datos - Sistema ISC Alcaldia de Ibague
-- Compatible con MySQL 5.7+ / 8.0+ y MariaDB 10.4+
-- Nota: La quinta columna usa `confianza` para coincidir con el codigo PHP actual.
-- Si decides alinearla estrictamente a DAFP (`usabilidad`), cambiala aqui y en los archivos PHP.

CREATE TABLE IF NOT EXISTS encuestas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tramite VARCHAR(100) NOT NULL,
    oportunidad TINYINT UNSIGNED NOT NULL,
    claridad TINYINT UNSIGNED NOT NULL,
    accesibilidad TINYINT UNSIGNED NOT NULL,
    efectividad TINYINT UNSIGNED NOT NULL,
    confianza TINYINT UNSIGNED NOT NULL,
    isc DECIMAL(4,2) NOT NULL,
    comentario VARCHAR(500) DEFAULT '',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_fecha_registro (fecha_registro),
    INDEX idx_tramite (tramite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verifica que la columna `password_hash` coincida con tu archivo dashboard/login.php
CREATE TABLE IF NOT EXISTS administradores (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;