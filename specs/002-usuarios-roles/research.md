# Research: Usuarios, Roles, Aislamiento y Auditoría (`002-usuarios-roles`)

## 1. Autenticación y usuarios en `mongodb/laravel-mongodb`

- **Decisión:** Extender `MongoDB\Laravel\Auth\User` en `App\Models\User` y usar el driver estándar `eloquent` en `config/auth.php`.
- **Justificación:** `MongoDB\Laravel\Auth\User` combina `Illuminate\Foundation\Auth\User` con `MongoDB\Laravel\Eloquent\DocumentModel` y `$keyType = 'string'`, garantizando compatibilidad nativa con `Auth::attempt()`, `Auth::login()`, sesiones Laravel y Policies/Gates.

## 2. Recuperación de contraseña con MongoDB 7

- **Decisión:** Implementar la emisión, verificación de expiración (60 minutos) y consumo de tokens mediante un modelo Eloquent MongoDB (`App\Models\PasswordResetToken`) dentro de `AuthService` usando `Hash::make()` / `Hash::check()`, evitando depender del `DatabaseTokenRepository` SQL estándar.
- **Justificación:** El `DatabaseTokenRepository` nativo de Laravel asume columnas y formatos de fecha SQL (`Carbon::parse()` sobre strings) que pueden colisionar con `MongoDB\BSON\UTCDateTime` en el Query Builder crudo. Al usar el modelo Eloquent `PasswordResetToken` con casts `datetime` de `laravel-mongodb` y `Notification`/log o `Mail::raw`, el flujo queda 100 % nativo, tipado y comprobable con tests contra MongoDB 7.

## 3. Aislamiento entre gerentes y modo lectura del Superadmin

- **Decisión:** Centralizar la autorización en `App\Policies\ProjectPolicy` (`viewAny`, `view`, `update`, `delete`) + scope `forUser(User $user)` en `App\Models\Project`.
- **Justificación:** El alcance en el modelo filtra listados según rol (`Superadmin` ve todos; `Administrador` solo donde `manager_id === (string) $user->getKey()`), mientras que `ProjectPolicy` protege el acceso directo por ID devolviendo `403 Forbidden` si un gerente intenta acceder o modificar un proyecto ajeno.

## 4. Protección frente a desactivación en caliente

- **Decisión:** Agregar el middleware `EnsureUserIsActive` en rutas autenticadas para cerrar sesión automáticamente e invalidar la sesión si `is_active === false`.
- **Justificación:** Garantiza que, si el `Superadmin` desactiva a un gerente que ya tenía sesión iniciada, este pierda acceso inmediatamente en la siguiente petición.
