# Quickstart: Verificación de `006-fase-planificacion`

```bash
# 1. Crear índices MongoDB y datos de demostración
php artisan mongodb:ensure-indexes
php artisan db:seed --class=PortfolioDemoSeeder

# 2. Calidad estática y análisis de tipos
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=512M

# 3. Suite TDD con cobertura >= 80 % en Services y Policies
php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-clover build/logs/clover.xml --log-junit build/logs/junit.xml
php scripts/check-coverage.php 80

# 4. Compilar assets Vite
npm run build
```

Flujo funcional manual:
1. Iniciar sesión como gerente asignado al proyecto en fase `Planificación` (`PRJ-002`).
2. Abrir `/proyectos/{project}/planificacion`.
3. Guardar enfoque (`predictivo`/`agil`/`hibrido`) + ítems EDT/Backlog (`PLA-ENFOQUE` pasa a completo).
4. Guardar actividades con hitos en Gantt y partidas presupuestarias; registrar RACI, comunicaciones y calidad.
5. Registrar al menos un riesgo en `/proyectos/{project}/planificacion/riesgos` (`PLA-RACI-RIESGOS` pasa a completo).
6. Aprobar y congelar las líneas base (`v1` creada, `PLA-CRONOGRAMA-COSTOS` completo) y verificar que intentar editar alcance/cronograma/presupuesto posteriormente queda bloqueado.
