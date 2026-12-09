# Quickstart: Entrega Final y Demo (`012-ux-accesibilidad-entrega`)

```bash
php artisan mongodb:ensure-indexes
php artisan db:seed --class=PortfolioDemoSeeder
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml --log-junit build/logs/junit.xml
php scripts/check-coverage.php 80
npm run build
```
