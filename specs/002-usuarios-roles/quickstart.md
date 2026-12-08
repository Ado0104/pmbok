# Quickstart: Usuarios, Roles, Aislamiento y Auditoría (`002-usuarios-roles`)

## 1. Requisitos

- MongoDB 7 escuchando en `127.0.0.1:27017` (local o Docker).
- PHP 8.4 con `mongodb` y `pcov`, y dependencias instaladas (`composer install`).

## 2. Crear índices y datos iniciales

```bash
php artisan mongodb:ensure-indexes
php artisan db:seed --class=UserSeeder
```

## 3. Ejecutar pruebas de Spec 002

```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml
php scripts/check-coverage.php 80
```
