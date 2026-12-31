# Liquidación por cambio de itinerario

Actividad 08, caso 02. Aplicación web local en PHP y MySQL para registrar, revisar, confirmar o devolver una propuesta de cambio de itinerario, conservando versiones, detalle, historial y reportes por sede.

Entorno objetivo: Windows 10 u 11, PHP 8.3 o superior, MySQL 8 o MariaDB 10.4 o superior, Composer 2.

## Requisitos en Windows

- PHP 8.3 o superior disponible en PowerShell con `php -v`.
- Extensiones habilitadas en `php.ini`: `pdo_mysql`, `curl`, `mbstring`, `openssl`.
- Composer disponible con `composer --version`.
- MySQL 8 o MariaDB 10.4 o superior en ejecución.
- Puertos `8000`, `8081` y `8082` libres.
- Navegador web actualizado.

Verificación rápida:

```powershell
php -v
php -m | findstr pdo_mysql
php -m | findstr curl
php -m | findstr mbstring
composer --version