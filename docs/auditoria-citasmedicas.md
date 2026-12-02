# Auditoría: qué se tomó de CitasMedicas

Referencia: repositorio del curso `luiswest/CitasMedicas`, rama `prep` (última versión), más los materiales del profesor en el mismo repositorio: el **examen del 27/11** (rama `despliegue`) y la **guía de despliegue** (`despliegue/Guia-Despliegue-CitasMedicas.html`).

## 1. Verificación objetiva (comparación de archivos contra la rama `prep`)

| Archivo | Resultado |
|---|---|
| `Presentation/package.json` | Igual al del profesor **más 2 plugins oficiales de Capacitor** (`@capacitor/camera`, `@capacitor/preferences`) para el uso de hardware del celular que exige el enunciado |
| `Business/composer.json`, `composer.lock`, `Data/composer.json` | **Idénticos** (ninguna librería nueva en el back) |
| `Business/phpunit.xml`, `public/index.php`, `.htaccess` | Idénticos |
| `Data/src/app/conexion.php`, `config.php`, `eloquent.php`, `Models/User.php`, `controllers/Auth.php` | Idénticos |
| `auth.service.ts`, `token.service.ts`, `auth-guard.ts`, `jwt-interceptor.ts`, `refresh-interceptor.ts`, `login.ts`, `frm-login.ts`, `dialogo-general.ts`, `angular.json`, `material-theme.scss` | Idénticos |
| `Business/src/Services/DataService.php` | +1 método `patch()` (copia exacta del `put()` del profesor) |
| `Business/src/controllers/Auth.php` y `Tokens.php` | Cierre de sesión protegido: solo el dueño del token puede cerrar su sesión (corrección de seguridad) |

## 2. Stack (igual a CitasMedicas)

| Pieza | En CitasMedicas | En Gestión de Gimnasios |
|---|---|---|
| Base de datos | MySQL 9.7 en contenedor, secret `db_password`, `db_dump` como script inicial | Igual |
| Capa de Datos | PHP 8.5 + Apache, Slim 4, PHP-DI, Eloquent, PDO | Igual |
| Capa de Negocio | Slim 4, Guzzle (`DataService`), Respect/Validation, firebase/php-jwt, jimtools/jwt-auth, PHPUnit 12 | Igual |
| Front-end | Angular 22 standalone, Angular Material, Tailwind, Signal Forms, `httpResource`, jsPDF + autotable | Igual |
| Móvil | Capacitor 8 Android (`environment.android.ts`, `androidScheme: 'http'`) | Igual |
| Orquestación | Docker Compose | Igual (se activó el contenedor web que el profesor dejó comentado) |

## 3. Patrones reutilizados (módulo Médicos como referencia)

| Patrón de CitasMedicas | Dónde se aplicó |
|---|---|
| `routes.php` con grupos y `read/filter/create/update/delete` | Entrenadores, Clientes, Administrativos, Planes, Membresías, Sesiones |
| `filter/{offset}/{limit}` con `pagination {offset, limit, total}` y límite 1–100 | Todos los listados |
| Método `json()` y respuestas `{data}`, `{error}`, `{errors}` con 409/422/404/502 | Todas las capas |
| Transacción usuario + registro con `password_hash` (Medico/Paciente) | Entrenador, Cliente, Administrador |
| Error MySQL 1062 → 409 (duplicado) | Usuarios, certificación, cédula, plan |
| `CALL sp_crear_cita(..., @resultado)` | `sp_crear_sesion`, `sp_registrar_membresia` |
| `slot_activo` + índice único (migración del profesor 26/11) | Tabla `sesiones` |
| Validadores con `reglas()` + `validate()` de Respect/Validation | 7 validadores |
| Pruebas PHPUnit con `setUp`, `DataProvider` y caso válido base | 90 pruebas (validadores y servicios de negocio) |
| `medico-service.ts` con `httpResource` + `filtrar()/paginar()/guardar()` | 6 servicios |
| `medico-component` (tabla Material, panel filtro, paginador, Imprimir) | 6 componentes |
| `frm-medico` (diálogo + Signal Forms + `matchesPattern`) | 8 formularios |
| `authGuard` con `data.roles` y menú por rol en `app.ts` | Rutas y menú del gimnasio |
| `PrintService` (jsPDF + autotable) | Imprimir catálogos y 4 reportes |
| `BreakpointObserver` para móvil (`app.ts`) | Tablas de Sesiones y Membresías en el celular |

## 4. Tomado de los otros materiales del profesor

| Material | Qué se tomó |
|---|---|
| Examen 27/11 | `RoleMiddleware`; endpoints `cancel`, `estado`, `delete`, `filter`, `mis-...`; reglas RN-01 a RN-08; cancelación con horas configurables en `.env`; CRUD de Administrativos y Pacientes; cambiar/resetear contraseña en `/usuarios`; listas en lugar de escribir ids; confirmación antes de cancelar/eliminar |
| Guía de despliegue | `Presentation/Dockerfile` + Nginx con proxy `/api`; `COPY --from=composer:2`; no publicar el puerto de Datos; `APP_DEBUG` para no mostrar trazas; archivos de nube (Render, Oracle) |

## 5. Lo que exige el enunciado y no existía en CitasMedicas (implementado con lo mínimo y sin librerías nuevas)

| Requisito del enunciado | Cómo se resolvió |
|---|---|
| Temática de gimnasio | Clientes = Pacientes, Entrenadores = Médicos, Sesiones = Citas; **Planes y Membresías** (módulo principal) con el mismo patrón de Médicos |
| Dashboard de métricas | Procedimiento almacenado + tarjetas de Angular Material |
| 4 reportes con gráficos/exportación | Procedimientos almacenados + `PrintService` (jsPDF ya existente); gráficos dibujados con jsPDF y con HTML/Tailwind |
| Swagger/OpenAPI | `docs/openapi.yaml` + página Swagger UI en `/api/docs` (cargada desde CDN, sin librerías PHP nuevas) |
| Hardware del móvil | Carné digital con cámara/galería y almacenamiento local del teléfono (plugins oficiales de Capacitor, el mismo framework móvil del curso) |

## 6. Ajustes menores (sin librerías nuevas)

`BaseController` (agrupa el `json()`/proxy que el profesor repetía en cada controlador), `DialogoService` (el profesor dejó el comentario *"this.alertar(...) hacer así"*), textos del paginador en español (`MatPaginatorIntl`, de la misma Angular Material), zona horaria de Costa Rica, página 404 con mensaje, y contraste de botones para accesibilidad.
