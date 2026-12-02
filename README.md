# Gestión de Gimnasios

Proyecto Final de **IF0009 Desarrollo de Software IV** (UCR, Sede del Caribe, II ciclo 2026).


Plataforma empresarial distribuida y móvil para administrar un gimnasio: clientes, entrenadores, planes y membresías, sesiones de entrenamiento, reportes y usuarios por rol. Está construida en capas, cada una en su propio contenedor Docker, siguiendo la arquitectura del proyecto CitasMedicas trabajado en clase.

| Capa | Tecnología | Contenedor | Puerto |
|---|---|---|---|
| Base de datos | MySQL 9.7 | `base_datos` | 3307 |
| API de Datos (repositorios / ORM) | PHP 8.5, Slim 4, Eloquent | `web_datos` | interno (sin puerto publicado) |
| API de Negocio (servicios, validación, JWT, roles) | PHP 8.5, Slim 4, Respect/Validation, Guzzle, firebase/php-jwt | `web_negocio` | 9090 |
| Front-end web (SPA) | Angular 22, Angular Material, Signal Forms, Tailwind, servido por Nginx | `web_presentacion` | 4200 |
| App móvil | La misma SPA empaquetada con Capacitor 8 (Android) | — | — |

## Integrantes del equipo

| Nombre | Carné |
|---|---|
| Jose Hernández Avendaño | C4F893 |
| Emanuel Zambrano Campos | C4L139 |
| Joseph Evila Solís | C4E985 |

## Entregables

- Video del proyecto: <https://gestion-gimnasios-video.web.app>
- Plataforma web publicada: <https://gestion-gimnasios-ucr.web.app>
- Descarga de la app móvil: <https://gestion-gimnasios-ucr.web.app/descargar>
- Documento técnico: [`docs/documento-tecnico.pdf`](docs/documento-tecnico.pdf)
- Presentación: [`docs/presentacion.pdf`](docs/presentacion.pdf)
- Manual de usuario: [`docs/manual-usuario.md`](docs/manual-usuario.md)

## Requisitos

- Docker Desktop (con WSL 2 en Windows).
- Para la app Android: Android Studio / Android SDK 36 y Java 21.

## Instalación y ejecución con Docker

```bash
git clone <url-del-repositorio> GestionGimnasios
cd GestionGimnasios
docker-compose up -d          # o: docker compose up -d
```

La primera vez se construyen las imágenes y MySQL ejecuta `db_dump/scripts.sql` (tablas, llaves, procedimientos almacenados y datos iniciales). Cuando los cuatro contenedores estén arriba (`docker compose ps`):

- Plataforma web: <http://localhost:4200>
- API de Negocio: <http://localhost:9090/api>
- Documentación interactiva (Swagger UI): <http://localhost:9090/api/docs> (también en <http://localhost:4200/api/docs>)
- API de Datos: solo accesible para Negocio dentro de la red de Docker (sin puerto publicado).

> Para reinicializar la base de datos desde cero: `docker compose down`, borrar la carpeta `mysql/` y volver a ejecutar `docker compose up -d`.

### Usuarios de prueba

| Rol | Usuario | Contraseña |
|---|---|---|
| Administrador | `admin` | `Admin123#` |
| Entrenador | `entrenador1` / `entrenador2` | `Entrena123#` |
| Cliente | `cliente01` / `cliente02` / `cliente03` | `Cliente123#` |

### Pruebas unitarias (PHPUnit)

```bash
docker exec web_negocio vendor/bin/phpunit --testdox
```

### App móvil (Android)

Incluye **Mi Carné Digital** con integración de hardware nativo mediante **Capacitor 8**: cámara/galería (`@capacitor/camera`) y almacenamiento local persistente (`@capacitor/preferences`).

1. En `Presentation/src/environments/environment.android.ts` poner la IP de la PC en la red Wi-Fi (el teléfono y la PC deben estar en la misma red). En el emulador de Android Studio se usa `http://10.0.2.2:9090/api`.
2. Compilar y sincronizar los plugins de Capacitor: `pnpm run build:android` (dentro de `Presentation/`).
3. Abrir `Presentation/android` en Android Studio (`pnpm run android`) o compilar el APK con `.\android\gradlew.bat -p android assembleDebug` (genera `Presentation/android/app/build/outputs/apk/debug/app-debug.apk`).

## Documentación

- `docs/openapi.yaml`: especificación OpenAPI 3 (Swagger) de la API, servida de forma interactiva en `/api/docs` (y descargable en `/api/docs/openapi.yaml` para importar en Postman).
- `docs/manual-usuario.md`: guía de uso por rol.
- `docs/documento-tecnico.pdf`: arquitectura, modelo de datos, API e instalación.
- `docs/presentacion.pdf`: diapositivas de la exposición.

## Estructura

```
GestionGimnasios/
├── Business/        API de Negocio (controllers, Services, Validators, Middleware, tests)
├── Data/            API de Datos (controllers, Models Eloquent)
├── Presentation/    Angular (web) + Capacitor (android) + Dockerfile Nginx
├── db_dump/         scripts.sql (tablas, PK/FK, procedimientos, seeders)
├── docs/            Especificación OpenAPI y manual de usuario
├── docker-compose.yml
└── db_password.txt  Contraseña de MySQL (Docker secret, solo desarrollo)
```
