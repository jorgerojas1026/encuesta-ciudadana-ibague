# Sistema de Encuesta de Satisfaccion Ciudadana (ISC) - Alcaldia de Ibague

Aplicacion web en PHP y MySQL/MariaDB para captura anonima de percepcion ciudadana, tablero administrativo BI, exportacion Excel y alerta diaria por correo.

## Requisitos
- PHP 7.4 o superior (recomendado PHP 8.0+)
- MySQL 5.7+ / 8.0+ o MariaDB 10.4+
- Extension `mysqli` habilitada
- Servidor Apache o Nginx con HTTPS en produccion

## Instalacion local o en VM
1. Clonar el repositorio en la carpeta web del servidor (ejemplo: `/var/www/encuesta-ciudadana`).
2. Copiar `config/conexion.example.php` como `config/conexion.php` y completar credenciales reales.
3. Crear la base de datos e importar `database/schema.sql`.
4. Crear el usuario administrador insertando su hash Bcrypt en la tabla `administradores`. Puedes generar el hash en terminal con:
   `php -r "echo password_hash('TU_CLAVE_SEGURA', PASSWORD_BCRYPT) . PHP_EOL;"`
5. Si usas Nginx, bloquea el acceso HTTP a `.git`, `config/` y `database/` en tu Server Block (en Apache ya se incluyen archivos `.htaccess`).

## Automatizacion de alertas (Cron Job)
Ejecutar todos los dias a las 23:55 desde `crontab -e`:
`55 23 * * * php /var/www/encuesta-ciudadana/dashboard/alerta_diaria.php`

Nota: `dashboard/alerta_diaria.php` solo permite ejecucion por CLI/Cron y requiere servicio de correo (SMTP) configurado en el servidor.