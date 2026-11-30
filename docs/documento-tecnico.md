# Documento Técnico — Gestión de Gimnasios

**Curso:** IF0009 Desarrollo de Software IV · Universidad de Costa Rica, Sede del Caribe · II ciclo 2026
**Proyecto:** Plataforma Empresarial Distribuida y Móvil (contenerizada)
**Integrantes:** Jose Hernández Avendaño, Emanuel Zambrano Campos y Joseph Evíla Solis

---

## 1. Introducción

Gestión de Gimnasios es una solución multicapa y distribuida para la administración de un gimnasio. Ofrece:

- Una **plataforma web administrativa** (SPA en Angular) con login, dashboard de métricas, gestión de usuarios (clientes, entrenadores y administrativos), el módulo principal de **membresías**, y los módulos complementarios de **sesiones de entrenamiento**, **planes** y **reportes**.
- Una **aplicación móvil** Android (Capacitor) que consume la misma API, donde el cliente consulta sus sesiones y membresías y el entrenador gestiona sus sesiones.
- Un **back-end de API REST** dividido en dos servicios: Negocio (controladores, servicios, validaciones, JWT y roles) y Datos (repositorios con el ORM Eloquent).
- **Contenedores Docker** orquestados con Docker Compose.

El proyecto toma como base la arquitectura, librerías y patrones del proyecto CitasMedicas desarrollado en clase (rama `prep` del repositorio del curso). El módulo Médicos de CitasMedicas es el patrón de referencia de todos los módulos.

## 1.1 Integrantes del equipo

| Nombre | Carné |
|---|---|
| Jose Hernández Avendaño | CC4F893 |
| Emanuel Zambrano Campos | C4L139 |
| Joseph Evila Solís | C4E985 |

## 2. Arquitectura

### 2.1 Capas

| Capa | Responsabilidad | Tecnología |
|---|---|---|
| Presentación | Interfaz de usuario web y móvil, routing, guards por rol, interceptores JWT y de refresco, Signal Forms | Angular 22 standalone, Angular Material, Tailwind, Capacitor 8, Nginx |
| Negocio (API pública) | **Controladores** que reciben las peticiones, **validadores** (Respect/Validation), **reglas de negocio**, autenticación JWT con token de refresco, autorización por rol (`RoleMiddleware`), **servicio** `DataService` (Guzzle) hacia Datos | PHP 8.5, Slim 4, PHP-DI, firebase/php-jwt, jimtools/jwt-auth |
| Datos (repositorios / ORM) | Acceso a la base de datos con modelos **Eloquent**, transacciones y procedimientos almacenados | PHP 8.5, Slim 4, illuminate/database |
| Base de datos | Persistencia, integridad referencial, procedimientos almacenados | MySQL 9.7 |

Correspondencia con lo pedido en el enunciado (Controllers / Services / Repositories-ORM):

- **Controllers:** `Business/src/controllers/*.php` (y sus pares en `Data/src/controllers`).
- **Services / Capa de Negocio:** `Business/src/Validators/*`, `Business/src/Middleware/RoleMiddleware.php`, `Business/src/Services/DataService.php` y las reglas de cada controlador de Negocio.
- **Repositories / ORM:** `Data/src/Models/*` (Eloquent) y los controladores de Datos, que son los únicos que consultan MySQL.

### 2.2 Diagrama de componentes

```mermaid
flowchart LR
  subgraph Cliente
    W[Navegador<br/>SPA Angular]
    M[App Android<br/>Capacitor]
  end
  subgraph web_presentacion [Contenedor web_presentacion]
    N[Nginx<br/>sirve la SPA<br/>proxy /api]
  end
  subgraph web_negocio [Contenedor web_negocio :9090]
    JWT[JwtAuthentication]
    RM[RoleMiddleware]
    CB[Controladores de Negocio]
    VAL[Validadores<br/>Respect/Validation]
    DS[DataService<br/>Guzzle]
  end
  subgraph web_datos [Contenedor web_datos :8080]
    CD[Controladores de Datos]
    EL[Modelos Eloquent]
  end
  DB[(MySQL<br/>base_datos :3307)]

  W -->|HTTP /api| N --> JWT
  M -->|HTTP + JWT| JWT
  JWT --> RM --> CB --> VAL
  CB --> DS -->|HTTP REST interno| CD --> EL --> DB
  CD -->|CALL procedimientos| DB
```

### 2.3 Contenedores (Docker Compose)

`docker-compose.yml` define cuatro contenedores independientes, que se levantan con `docker-compose up -d`:

| Servicio | Imagen / Dockerfile | Detalle |
|---|---|---|
| `db` | `mysql:9.7` | Contraseña por Docker secret (`db_password.txt`); `healthcheck` con `mysqladmin ping`; ejecuta `db_dump/scripts.sql` al iniciar por primera vez; datos persistidos en `./mysql`. |
| `webdatos` | `Data/Dockerfile` (php:8.5-apache) | Extensiones `pdo_mysql`/`mysqli`, Composer, `DocumentRoot` en `public/`, lee el secret `db_password` vía `DB_PASSWORD_FILE` y espera a que `db` esté saludable. |
| `webnegocio` | `Business/Dockerfile` (php:8.5-apache) | Composer con PHPUnit; copia `public/`, `src/`, `tests/`, `phpunit.xml` y `docs/openapi.yaml` para servir Swagger UI en `/api/docs`. |
| `webpresentacion` | `Presentation/Dockerfile` | Build multietapa: Node 24 + pnpm compila Angular; Nginx sirve la SPA y reenvía `/api/*` a `webnegocio`. |

Para la publicación en la nube, la carpeta `despliegue/sobrescribir/` contiene los archivos que se sobrescriben sobre el proyecto para produccion: Dockerfiles y entrypoints de cada capa, `docker-compose.prod.yml`, `render.yaml`, `Caddyfile` y `.env.prod.example` (plantilla de variables de entorno).

## 3. Modelo Entidad-Relación

```mermaid
erDiagram
  roles ||--o{ usuarios : "rol_id"
  usuarios ||--o| clientes : "usuario_id"
  usuarios ||--o| entrenadores : "usuario_id"
  usuarios ||--o| administradores : "usuario_id"
  especialidades ||--o{ entrenadores : "especialidad_id"
  clientes ||--o{ membresias : "cliente_id"
  planes ||--o{ membresias : "plan_id"
  clientes ||--o{ sesiones : "cliente_id"
  entrenadores ||--o{ sesiones : "entrenador_id"

  roles { int id PK; varchar nombre UK }
  usuarios { int id PK; varchar username UK; varchar password "hash"; int rol_id FK; boolean activo; varchar tkRef }
  clientes { int id PK; int usuario_id FK; varchar cedula UK; varchar nombre_completo; date fecha_nacimiento; varchar telefono }
  especialidades { int id PK; varchar nombre }
  entrenadores { int id PK; int usuario_id FK; int especialidad_id FK; varchar nombre_completo; varchar certificacion UK; varchar telefono }
  administradores { int id PK; int usuario_id FK; varchar nombre_completo }
  planes { int id PK; varchar nombre UK; int duracion_dias; decimal precio; varchar descripcion; boolean activo }
  membresias { int id PK; int cliente_id FK; int plan_id FK; date fecha_inicio; date fecha_fin; decimal monto; enum estado }
  sesiones { int id PK; int cliente_id FK; int entrenador_id FK; datetime fecha_hora; enum estado; text objetivo; tinyint slot_activo "generada" }
```

**Integridad:** todas las relaciones tienen llave foránea. `usuarios` borra en cascada su cliente, entrenador o administrativo. En `sesiones`, la columna generada `slot_activo` y los índices únicos `uq_sesion_entrenador_horario` y `uq_sesion_cliente_horario` impiden dos sesiones **Programadas** del mismo entrenador o del mismo cliente a la misma hora, incluso con peticiones simultáneas.

**Procedimientos almacenados:** `sp_crear_sesion`, `sp_obtener_sesiones_cliente`, `sp_obtener_sesiones_entrenador`, `sp_registrar_membresia` (calcula la fecha de fin y el monto según el plan), `sp_obtener_membresias_cliente`, `sp_actualizar_membresias_vencidas`, `sp_dashboard_metricas` y los cuatro de reportes (`sp_reporte_ingresos_mensuales`, `sp_reporte_membresias_por_plan`, `sp_reporte_sesiones_por_entrenador`, `sp_reporte_sesiones_por_estado`).

**Seeders:** roles, especialidades, planes, un administrador, dos entrenadores, tres clientes, membresías y sesiones en distintos estados (contraseñas guardadas con `password_hash`).

## 4. Seguridad

- **Autenticación JWT** (HS256): `POST /api/auth/login` devuelve un token de acceso (con `sub`, `username` y `rol_id`) y un token de refresco firmado con otra llave (`KEY_REF`) y guardado en la BD. El front renueva la sesión automáticamente con `refresh-interceptor` cuando faltan 5 minutos para vencer y cierra la sesión al expirar. `DELETE /api/auth/loggout/{id}` verifica la firma del token Bearer y que su `sub` coincida con `{id}` (evitando cierres de sesión no autorizados).
- **Hash de contraseñas:** `password_hash` / `password_verify` (bcrypt). Nunca se devuelve la contraseña ni su hash.
- **Autorización por rol en el backend:** `RoleMiddleware` decodifica el token, rechaza con **403** los roles no permitidos en cada ruta y entrega `usuario_id` y `rol_id` al controlador, que además verifica la **pertenencia** (un cliente solo ve y cancela sus sesiones; un entrenador solo ve y completa las suyas; un administrativo no puede eliminarse a sí mismo).
- **Autorización en el frontend:** `authGuard` verifica `data.roles` de cada ruta (403), y el menú lateral y los botones solo se muestran a los roles autorizados.
- **Validaciones** en cliente (Signal Forms) y servidor (Respect/Validation en Negocio + validaciones en Datos).
- **CORS** limitado a los orígenes de la SPA y de la WebView de Capacitor.

### Matriz de permisos

| Módulo | Administrador | Entrenador | Cliente |
|---|---|---|---|
| Dashboard de métricas y reportes | Sí | — | — |
| Entrenadores, administrativos, planes | CRUD | — | — |
| Clientes | CRUD + resetear contraseña | Consultar | — |
| Membresías | CRUD, cancelar | — | Ver las suyas |
| Sesiones | Crear, reprogramar, completar, cancelar, eliminar | Ver las suyas y marcarlas Completadas | Ver las suyas y cancelarlas (24 h antes) |
| Cambiar contraseña propia | Sí | Sí | Sí |

## 5. Diseño de la API

La especificación completa está en **`docs/openapi.yaml`** (OpenAPI 3) y se sirve integrada con **Swagger UI** desde la capa de Negocio en `GET /api/docs` (y el archivo YAML en `GET /api/docs/openapi.yaml`, accesible tanto en `http://localhost:9090/api/docs` como vía Nginx en `http://localhost:4200/api/docs`). Resumen:

| Recurso | Endpoints |
|---|---|
| Documentación (Swagger) | `GET /docs`, `GET /docs/openapi.yaml` |
| Autenticación | `POST /auth/login`, `PATCH /auth/refresh-session/{id}`, `DELETE /auth/loggout/{id}` |
| Usuarios | `GET /usuarios/perfil`, `PATCH /usuarios/password`, `PATCH /usuarios/reset-password/{id}` |
| Entrenadores, Clientes, Administrativos, Planes | `GET [/{id}]`, `GET /filter/{offset}/{limit}`, `POST`, `PUT /{id}`, `DELETE /{id}` |
| Membresías | `GET /filter/{offset}/{limit}`, `GET /mis-membresias`, `GET /cliente/{id}`, `GET/PUT/DELETE /{id}`, `POST`, `PATCH /cancel/{id}` |
| Sesiones | `GET /filter/{offset}/{limit}`, `GET /mis-sesiones`, `GET /cliente/{id}`, `GET /entrenador/{id}`, `GET/PUT/DELETE /{id}`, `POST`, `PATCH /cancel/{id}`, `PATCH /estado/{id}` |
| Reportes | `GET /reportes/dashboard`, `/ingresos/{anio}`, `/membresias-plan`, `/sesiones-entrenador`, `/sesiones-estado` |

**Paginación y limitación:** los listados `filter/{offset}/{limit}` aceptan `limit` entre 1 y 100 y devuelven `pagination {offset, limit, total}`.
**Respuestas estandarizadas:** `{data}`, `{message}`, `{error}` o `{errors: {campo: mensaje}}` con los códigos 200, 201, 401, 403, 404, 409, 422 y 502. El manejo de errores es centralizado: `addErrorMiddleware` de Slim configurado para forzar respuestas `application/json` en ambas capas (controlado por `APP_DEBUG`), un manejador JSON para errores de JWT, y la clase `BaseController` que traduce los fallos de comunicación con Datos a 502.

### Reglas de negocio de sesiones

| Regla | Descripción | Código |
|---|---|---|
| RN-01 | No se reserva ni reprograma una sesión en el pasado | 422 |
| RN-02 | Un entrenador no puede tener dos sesiones Programadas a la misma hora | 409 |
| RN-03 | Un cliente no puede tener dos sesiones Programadas a la misma hora | 409 |
| RN-04 | Solo las sesiones Programadas se modifican, cancelan o completan | 409 |
| RN-05 | No se marca Completada antes de su fecha y hora | 409 |
| RN-06 | El objetivo es opcional, máximo 500 caracteres | 422 |
| RN-07 | Solo se eliminan sesiones Canceladas | 409 |
| RN-08 | La fecha y hora se intercambian en formato `Y-m-d H:i:s` | 422 |
| Cancelación | El cliente cancela solo sus sesiones y con `SESIONES_HORAS_MIN_CANCELACION` horas de anticipación (24 por defecto, configurable en `Business/.env`) | 403 / 409 |

### Reglas de membresías

La fecha de fin y el monto se calculan a partir del plan; un cliente no puede tener dos membresías activas traslapadas; las vencidas se marcan automáticamente; solo las activas se modifican o cancelan y solo las canceladas se eliminan.

## 6. Pruebas

- **PHPUnit — Back-end (`Business/tests`):** 11 clases y 90 casos de prueba automatizados sobre la capa de Negocio:
  - `Validators/` (7 clases, 79 casos): Entrenador, Cliente, Administrador, Plan, Membresía, Sesión y Contraseña (con `setUp`, `DataProvider` y caso válido base).
  - `Middleware/RoleMiddlewareTest.php` (4 pruebas): validación de token ausente/inválido (401), rol no permitido (403) y atributos de usuario (200).
  - `Services/TokensTest.php` y `Services/DataServiceTest.php` (4 pruebas): generación/separación de firmas JWT de acceso y refresco, y cliente HTTP Guzzle (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`) con `MockHandler`.
  - `Controllers/DocsTest.php` (3 pruebas): Swagger UI HTML, entrega de `openapi.yaml` y manejo 404.
  - Ejecutar: `docker exec web_negocio vendor/bin/phpunit --testdox`.
- **Vitest — Front-end Angular (`Presentation/src/**/*.spec.ts`):** 13 archivos y 56 pruebas unitarias sobre servicios (`AuthService`, `EntrenadorService`, `TokenService`, `CarneDispositivoService`), `authGuard`, `jwtInterceptor`, `refreshInterceptor` y componentes (`App`, `Home`, `Login`, `FrmLogin`, `AdminComponent`, `CarneDigital`).
  - Ejecutar: `pnpm exec ng test --watch=false` (dentro de `Presentation/`).
- Pruebas de integración manuales de la API por rol mediante Swagger UI (`/api/docs`) y cliente web/móvil (permisos 401/403, reglas 409/422, CRUD completo).

## 7. Reportes

Cuatro reportes interactivos en el módulo **Reportes** (solo Administrador), cada uno con filtros (año o rango de fechas), gráfico de barras, tabla y **exportación a PDF con gráfico** (jsPDF + jspdf-autotable):

1. Ingresos mensuales por membresías.
2. Membresías vendidas por plan.
3. Sesiones por entrenador (programadas, completadas, canceladas).
4. Sesiones por estado.

El dashboard de Inicio muestra además seis indicadores (clientes, entrenadores, membresías activas, membresías por vencer en 7 días, sesiones de hoy e ingresos del mes) y dos gráficos.

## 8. Aplicación móvil

La SPA se empaqueta para Android con **Capacitor 8** (`capacitor.config.ts`, `environment.android.ts`). Comparte los servicios, el guard y los interceptores de la web y consume la misma API de Negocio por HTTP con JWT.

- **Uso de hardware nativo:**
  - **Cámara (`@capacitor/camera`):** desde la tarjeta **Mi Carné Digital** en Inicio (`CarneDigital` + `CarneDispositivoService`), cualquier usuario (Cliente, Entrenador o Administrador) puede tomar una fotografía con la cámara del dispositivo o seleccionarla de la galería para su carné del gimnasio. Se declaran `android.permission.CAMERA` y `android.hardware.camera` en `AndroidManifest.xml`.
  - **Almacenamiento local nativo (`@capacitor/preferences`):** la fotografía del carné y el resumen de identificación del usuario (`nombre`, `rol`, `código` y fecha de sincronización) se guardan de forma persistente en `SharedPreferences` en Android (con respaldo automático en web), manteniendo el carné disponible entre usos de la app, complementando la persistencia de los tokens JWT (`TokenService`).
- **Adaptación móvil:** la interfaz se adapta a pantallas pequeñas con `BreakpointObserver` (menú lateral superpuesto, columnas esenciales en tablas y tarjetas responsivas).
- **Compilación y APK:** desde `Presentation/` se compila y sincroniza con `pnpm run build:android` y se abre en Android Studio con `pnpm run android` (o se genera el APK con `Presentation/android/gradlew assembleDebug`).

---

## 9. Manual de instalación y configuración con Docker

### 9.1 Requisitos previos

- **Docker Desktop** (en Windows, con soporte **WSL 2** habilitado) y Docker Compose v2 (`docker compose` o `docker-compose`).
- **Git** para clonar el repositorio.
- **Puertos locales disponibles:** `4200` (Front-end Web / Nginx), `9090` (API Negocio + Swagger UI), `8080` (API Datos) y `3307` (MySQL).
- *(Solo para compilar/ejecutar la App Móvil)* Node.js 24, `pnpm` 12, **Android Studio** con Android SDK 36 y JDK 21 (incluido en Android Studio JBR).

### 9.2 Descarga y archivos de configuración

```bash
git clone https://github.com/J3vila/GestionGimnasios.git
cd GestionGimnasios
```

Los archivos de configuración para el entorno local ya vienen preparados en el repositorio:

| Archivo | Propósito | Variables clave |
|---|---|---|
| `db_password.txt` | Docker secret con la contraseña de `root` en MySQL (compartido por `db` y `webdatos`). | Contraseña de desarrollo (`12345`). |
| `Data/.env` | Conexión de la capa de Datos a MySQL (respaldo si no hay secret). | `DB_HOST=db`, `DB_USER=root`, `DB_NAME=gimnasio`, `APP_TZ=America/Costa_Rica`. |
| `Business/.env` | Configuración de la capa de Negocio, JWT y reglas de negocio. | `KEY`, `KEY_REF`, `API_DATA=http://webdatos/api`, `JWT_TTL=3600`, `JWT_REF_TTL=604800`, `SESIONES_HORAS_MIN_CANCELACION=24`, `APP_TZ=America/Costa_Rica`. |
| `docker-compose.yml` | Orquesta los 4 contenedores independientes (`db`, `webdatos`, `webnegocio`, `webpresentacion`), el `healthcheck` de MySQL y los volúmenes. | `BUSINESS_URL=http://webnegocio`, `DB_PASSWORD_FILE=/run/secrets/db_password`. |

> **Nota:** si se cambia la contraseña en `db_password.txt` antes del primer arranque, tanto `base_datos` como `web_datos` tomarán automáticamente el nuevo valor a través del secret de Docker.

### 9.3 Instalación y ejecución paso a paso

1. **Construir e iniciar los 4 contenedores en segundo plano:**

   ```bash
   docker-compose up -d
   # (equivalente en Docker Compose v2: docker compose up -d)
   ```

   En el primer arranque Docker construye las imágenes de `Data`, `Business` y `Presentation` (compilación Angular + Nginx) y MySQL ejecuta automáticamente `db_dump/scripts.sql` creando la base de datos `gimnasio`, las 9 tablas, sus llaves foráneas/índices únicos, los 11 procedimientos almacenados y los datos iniciales (seeders).

2. **Verificar que todos los contenedores estén arriba y saludables:**

   ```bash
   docker compose ps
   ```

   Deben aparecer en estado `Up` (`healthy` en `base_datos`): `base_datos`, `web_datos`, `web_negocio` y `web_presentacion`.

3. **Acceder a los servicios:**

   | Servicio | URL |
   |---|---|
   | Plataforma Web Administrativa (Angular + Nginx) | <http://localhost:4200> |
   | Documentación Interactiva API (Swagger UI) | <http://localhost:9090/api/docs> y <http://localhost:4200/api/docs> |
   | Especificación OpenAPI 3 (YAML para Postman) | <http://localhost:9090/api/docs/openapi.yaml> |
   | API REST de Negocio (pública) | <http://localhost:9090/api> |
   | API REST de Datos (interna) | <http://localhost:8080/api> |

### 9.4 Credenciales iniciales (seeders)

| Rol | Usuario | Contraseña |
|---|---|---|
| Administrador | `admin` | `Admin123#` |
| Entrenador | `entrenador1` / `entrenador2` | `Entrena123#` |
| Cliente | `cliente01` / `cliente02` / `cliente03` | `Cliente123#` |

### 9.5 Comandos de verificación, mantenimiento y solución de problemas

- **Ejecutar pruebas unitarias del Back-end (PHPUnit):**
  ```bash
  docker exec web_negocio vendor/bin/phpunit --testdox
  ```
- **Ejecutar pruebas unitarias del Front-end (Vitest):**
  ```bash
  cd Presentation && pnpm exec ng test --watch=false
  ```
- **Ver logs de un contenedor específico:**
  ```bash
  docker compose logs -f webnegocio
  ```
- **Reconstruir contenedores tras cambios en dependencias o código del Front-end:**
  ```bash
  docker compose up -d --build
  ```
- **Detener el entorno:**
  ```bash
  docker compose down
  ```
- **Reinicializar la base de datos desde cero** (si se desea re-ejecutar `db_dump/scripts.sql`):
  ```bash
  docker compose down
  # Borrar la carpeta local ./mysql (en PowerShell: Remove-Item -Recurse -Force mysql)
  docker compose up -d
  ```
- **Error por puertos en uso:** verifique que no haya otro servicio local ocupando los puertos `4200`, `9090`, `8080` o `3307`, o ajuste el puerto izquierdo en `docker-compose.yml`.

### 9.6 Configuración para despliegue en producción

En `despliegue/sobrescribir/` se incluyen los archivos preparados para despliegue en servidor/nube (`docker-compose.prod.yml`, `Caddyfile` con HTTPS automático, redes internas aisladas `red_datos`/`red_negocio`/`red_presentacion`, `render.yaml` y `.env.prod.example`). Para usarlo se copia `.env.prod.example` a `.env.prod`, se definen claves seguras (`JWT_KEY`, `INTERNAL_KEY`, `DOMAIN`) y se levanta con:

```bash
docker compose --env-file .env.prod -f docker-compose.prod.yml up -d --build
```
