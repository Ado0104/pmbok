# Research: Base Técnica y Pipeline de Calidad (`001-base-y-ci`)

## 1. Integración de MongoDB con Laravel (`mongodb/laravel-mongodb`)

- **Decisión:** Usar PHP 8.4 con la extensión PECL `mongodb` y el paquete oficial `mongodb/laravel-mongodb` (`^5.0`) sobre Laravel 12.
- **Justificación:** Es el conector oficial mantenido por MongoDB para Eloquent, soporta conexiones `mongodb` nativas, ping directo al cliente (`DB::connection('mongodb')->getMongoClient()->selectDatabase(...)->command(['ping' => 1])`) y permite modelar colecciones embebidas y referenciadas sin capa ORM externa.
- **Alternativa descartada:** Usar `ext-mongodb` crudo sin `laravel-mongodb`; descartada porque rompería la integración estándar de Eloquent, sesiones/autenticación y Policies en las specs `002`–`010`.

## 2. Verificación de cobertura mínima (≥ 80 %) y análisis estático

- **Decisión:** Configurar PHPUnit con driver `pcov` para generar `build/logs/clover.xml` y `build/logs/junit.xml`, más un script de verificación en CI que valide ≥ 80 % de cobertura sobre `app/Services` y `app/Policies`, complementado con Laravel Pint (`pint.json`) y Larastan (`phpstan.neon.dist` nivel 5).
- **Justificación:** `pcov` es más rápido y ligero que Xdebug en CI y genera cobertura exacta por línea. Verificar el umbral tanto en el script de CI como en SonarQube garantiza bloqueo doble ante regresiones.

## 3. SonarQube / Quality Gate y comentario automático en Pull Request

- **Decisión:** Soportar ejecución contra SonarQube (local en `docker-compose.yml` o instancia remota vía `SONAR_HOST_URL` + `SONAR_TOKEN`) o SonarCloud, utilizando `sonar-project.properties` y `sonarsource/sonarqube-quality-gate-action` con bloqueo del pipeline. El comentario del PR usa `actions/github-script` con un marcador HTML oculto (`<!-- pmbok-ci-summary -->`) para actualizar el comentario existente en lugar de duplicarlo.
- **Justificación:** Evita saturar el hilo del PR tras múltiples commits y permite auditar pruebas, porcentaje de cobertura y estado/enlace del Quality Gate en un único lugar. En caso de ausencia de `SONAR_TOKEN` (por ejemplo, forks externos sin secretos), el paso informa estado `omitido/pendiente` sin simular un aprobado.

## 4. Accesibilidad WCAG 2.2 AA en la vista base

- **Decisión:** Definir desde el layout maestro `resources/views/layouts/app.blade.php` el atributo `lang="es"`, enlace "Saltar al contenido principal", regiones semánticas (`header`, `main`, `footer`), contraste mínimo 4.5:1 (`slate-900` sobre `white`/`slate-50`, badges con texto de alto contraste) y anillos de foco `:focus-visible` claros.
- **Justificación:** Garantiza que todas las vistas posteriores hereden cumplimiento WCAG 2.2 AA por defecto (Principio VI).
