# Quickstart: CMI Básico (`005-cmi-basico`)

```bash
npm install
npm run build
php artisan mongodb:ensure-indexes
php artisan db:seed --class=PortfolioDemoSeeder
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml
php scripts/check-coverage.php 80
```
