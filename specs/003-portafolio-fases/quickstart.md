# Quickstart: Portafolio de Proyectos y Motor de Fases (`003-portafolio-fases`)

```bash
php artisan mongodb:ensure-indexes
php artisan db:seed --class=PhaseTemplateSeeder
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=PortfolioDemoSeeder
```

Verificación:
```bash
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml
php scripts/check-coverage.php 80
```
