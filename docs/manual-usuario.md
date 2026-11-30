# Manual de Usuario — Gestión de Gimnasios

Guía ilustrada para usar la plataforma web y la aplicación móvil. La aplicación tiene tres roles: **Administrador**, **Entrenador** y **Cliente**. Cada uno ve solo las opciones que le corresponden.

**Dirección web:** <http://localhost:4200> (con los contenedores levantados con `docker-compose up -d`).
**App móvil:** compilar e instalar el APK desde Android Studio (`Presentation/android`, ver sección *App móvil*) o instalar el APK generado (`app-debug.apk` / `GestionGimnasio.apk`) en el teléfono Android o emulador.

---

## 1. Acceso al sistema

1. Abra la aplicación. Si no hay una sesión abierta se muestra el formulario **Login**.
2. Escriba su **Usuario** y **Contraseña** y presione **Iniciar Sesión**.
3. Si los datos son incorrectos aparece el mensaje *Usuario o contraseña incorrecto*.

![Login](img/login.png)

- La sesión se renueva sola mientras usted esté trabajando y se cierra automáticamente al vencer el token.
- El **menú lateral** (botón ☰) muestra las opciones de su rol. En el teléfono se abre sobre la pantalla.
- El **menú de usuario** (icono de persona, arriba a la derecha) tiene **Cerrar Sesión** y **Cambiar contraseña**.

## 2. Cambiar contraseña (todos los roles)

Menú de usuario → **Cambiar contraseña**. Escriba la contraseña actual, la nueva y la confirmación. La nueva debe tener entre 8 y 64 caracteres, con mayúscula, minúscula, número y uno de los símbolos `# $ @ *`, y debe ser distinta de la actual.

![Cambiar contraseña](img/admin-changePassw.png)

---

## 3. Administrador

### 3.1 Inicio — Dashboard de métricas

Muestra los indicadores del gimnasio: clientes, entrenadores, membresías activas, membresías que vencen en los próximos 7 días, sesiones de hoy e ingresos del mes. Cada tarjeta lleva al módulo correspondiente. Abajo están los gráficos de ingresos por mes y de sesiones por estado.

![Dashboard](img/admin-home.png)

### 3.2 Catálogos (Clientes, Entrenadores, Planes, Administrativos)

Todos los catálogos funcionan igual:

| Acción | Cómo |
|---|---|
| Agregar | Botón azul **+** en el encabezado de la tabla; complete el formulario y presione **Guardar**. |
| Ver detalle | Botón azul **i**. |
| Editar | Botón amarillo de lápiz. |
| Eliminar | Botón rojo de basurero; se pide confirmación. No se puede eliminar un registro con historial (por ejemplo, un cliente con membresías o un entrenador con sesiones). |
| Resetear contraseña | Botón verde de llave: asigna una contraseña temporal al usuario (cierra su sesión abierta). |
| Filtrar | Botón **Filtrar** o panel *Filtrar - Click para abrir*; la tabla se actualiza al escribir. |
| Paginar | Paginador al pie de la tabla (5, 10 o 20 registros por página). |
| Imprimir | Botón **Imprimir**: genera un PDF con los registros de la tabla. |

![Clientes](img/admin-cliente.png)
![Entrenadores](img/admin-entrenador.png)

- **Entrenadores:** la especialidad se elige de una lista. Al crear un entrenador se crea también su usuario de acceso.
- **Planes:** nombre, duración en días, precio y descripción. Un plan con membresías no se elimina, pero se puede **desactivar** para que no se ofrezca en membresías nuevas.
- **Administrativos:** un administrativo no puede eliminarse a sí mismo.

![Planes](img/admin-plan.png)
![Administrativos](img/admin-admin.png)

### 3.3 Membresías (módulo principal)

1. **Registrar:** botón **+**, elija el cliente y el plan de las listas y la fecha de inicio. El sistema muestra la fecha de vencimiento y el monto antes de guardar.
2. **Modificar:** solo las membresías **Activas** (cambiar plan o fecha de inicio; se recalculan el vencimiento y el monto).
3. **Cancelar:** botón naranja; solo membresías **Activas**.
4. **Eliminar:** solo membresías **Canceladas**.
5. Un cliente no puede tener dos membresías activas al mismo tiempo. Las membresías pasan solas a **Vencida** al llegar su fecha de fin.
6. Filtros: cliente, plan, estado y rango de fechas de inicio.

![Nueva membresía](img/flujo-membresia-dialogo.png)
![Membresías](img/admin-membresia.png)

### 3.4 Sesiones de entrenamiento

- **Reservar** (botón **+**): cliente, entrenador, fecha y hora (no en el pasado) y objetivo opcional (máximo 500 caracteres). El sistema no permite que un entrenador o un cliente tengan dos sesiones programadas a la misma hora.
- **Reprogramar** (lápiz), **Completar** (visto verde, solo después de la hora de la sesión), **Cancelar** (naranja) y **Eliminar** (solo canceladas).
- Filtros por estado, cliente, entrenador y rango de fechas.

![Sesiones](img/admin-sesion.png)

### 3.5 Reportes

Módulo **Reportes**, con cuatro pestañas. Cada una tiene filtros, gráfico, tabla y el botón **Exportar PDF**, que descarga el reporte con su gráfico:

1. **Ingresos mensuales:** elija el año y presione **Consultar**.
2. **Membresías por plan**, 3. **Sesiones por entrenador** y 4. **Sesiones por estado:** elija el rango de fechas **Desde / Hasta** y presione **Consultar**.

![Reportes](img/admin-reportes.png)
![Reporte por entrenador](img/admin-reportes-entrenador.png)

Ejemplo de PDF exportado: `docs/img/ejemplo-reporte-entrenadores.pdf`.

---

## 4. Entrenador

- **Inicio:** próximas sesiones programadas.
- **Sesiones:** ve únicamente sus sesiones. Cuando la hora de una sesión ya pasó, aparece el botón verde para **marcarla como Completada**.
- **Clientes:** consulta el catálogo de clientes (sin editar).

![Inicio entrenador](img/entrenador1-home.png)
![Sesiones del entrenador](img/entrenador1-sesion.png)

---

## 5. Cliente (web y app móvil)

- **Inicio:** sus próximas sesiones.
- **Sesiones:** ve sus sesiones y puede **cancelar** las programadas con el botón naranja, con al menos **24 horas de anticipación**. Antes de cancelar se pide confirmación y la tabla se actualiza sin recargar.
- **Membresías:** consulta sus membresías, el plan, la fecha de vencimiento y el estado.

![Sesiones del cliente](img/cliente01-sesion.png)
![Membresías del cliente](img/cliente01-membresia.png)

### App móvil y Carné Digital (Cámara + Almacenamiento local)

La app Android ofrece las mismas pantallas adaptadas al tamaño del teléfono. Además, en la pantalla **Inicio** todos los roles cuentan con la tarjeta **Mi Carné Digital**:

1. Presione **Tomar foto** para abrir la cámara del dispositivo (o **Galería** para elegir una foto existente).
2. La fotografía y los datos del carné (nombre, rol y código `GYM-...`) se guardan en el **almacenamiento local nativo** del dispositivo (`@capacitor/preferences`), por lo que siguen disponibles al cerrar y volver a abrir la aplicación.
3. Si desea remover la fotografía guardada localmente, presione **Quitar** y confirme.
4. La sesión JWT también permanece guardada en el dispositivo para no iniciar sesión en cada apertura.

Para generar o instalar el APK desde el repositorio:

```bash
cd Presentation
pnpm run build:android
pnpm run android        # abre Android Studio para ejecutar en emulador o generar Build > Build APK(s)
```

| Mis sesiones | Después de cancelar |
|---|---|
| ![Móvil](img/movil-cliente-sesiones-v2.png) | ![Móvil cancelada](img/movil-cliente-despues.png) |

---

## 6. Mensajes frecuentes

| Mensaje | Significado |
|---|---|
| *403 - Acceso denegado* | Su rol no tiene permiso para esa pantalla. |
| *No se puede reservar una sesión en el pasado* | Elija una fecha y hora futuras. |
| *El entrenador / cliente ya tiene una sesión en ese horario* | Elija otro horario. |
| *Solo puede cancelar con al menos 24 horas de anticipación* | La sesión está muy próxima; contacte a la recepción. |
| *El cliente ya tiene una membresía activa en esas fechas* | Espere a que venza o cancele la actual. |
| *No se pudo conectar con el servidor* | Revise la conexión o que los contenedores estén levantados. |
