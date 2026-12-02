# 10 escenarios para la exposición

**Antes de empezar:** Docker Desktop abierto → en la carpeta del proyecto `docker-compose up -d` → abrir **http://localhost:4200**.
Usuarios: `admin` / `Admin123#` · `entrenador1` / `Entrena123#` · `cliente01` / `Cliente123#`.
Para volver a los datos de prueba originales: `docker compose down`, borrar la carpeta `mysql` y `docker compose up -d`.

Los escenarios están probados en este orden (del 3 al 5 usan el cliente que se crea en el 3).

---

## 1. Inicio de sesión y permisos por rol
1. Entrar con `cliente01` / `Cliente123#`. El menú solo muestra **Inicio, Sesiones y Membresías**.
2. En la barra de direcciones escribir `localhost:4200/reportes` → aparece **403 - Acceso denegado**.
3. Icono de persona (arriba a la derecha) → **Cerrar Sesión**.
4. Entrar con `admin` / `Admin123#` → el menú muestra las 8 opciones.

## 2. Dashboard de métricas
1. Con `admin`, en **Inicio** se ven 6 indicadores (clientes, entrenadores, membresías activas, por vencer, sesiones de hoy, ingresos del mes) y 2 gráficos.
2. Clic en la tarjeta **Membresías activas** → abre el módulo de membresías.

## 3. Registrar un cliente nuevo
1. Menú → **Clientes** → botón azul **+**.
2. Escribir cédula `12345` → aparece el error *"Cédula de 9 dígitos o DIMEX…"* y **Guardar** queda deshabilitado.
3. Corregir: cédula `704440321`, nombre `Sofía Ramírez Mora`, nacimiento `10/05/2000`, teléfono `8111-2222`, usuario `sofiaramirez`, contraseña `Cliente123#`.
4. **Guardar** → *Datos creados* → aparece en la tabla.

## 4. Vender una membresía
1. Menú → **Membresías** → **+**.
2. Cliente `Sofía Ramírez Mora`, plan `Trimestral`. Abajo se ve **Vence el … · Monto a pagar ₡67 500**.
3. **Guardar** → *Membresía registrada*.
4. Repetir con el plan `Mensual` → el sistema lo rechaza: *"El cliente ya tiene una membresía activa en esas fechas"*.

## 5. Reservar una sesión de entrenamiento
1. Menú → **Sesiones** → **+**.
2. Cliente `Sofía Ramírez Mora`, entrenador `Carlos Andrés Mora Rojas`, una fecha futura a las 9:00, objetivo `Evaluación física inicial` → **Guardar** → *Sesión reservada*.
3. Repetir con otro cliente, **mismo entrenador, misma fecha y hora** → *"El entrenador ya tiene una sesión en ese horario"*.

## 6. El entrenador completa su sesión
1. Cerrar sesión y entrar con `entrenador1` / `Entrena123#`.
2. Menú → **Sesiones**: solo ve **sus** sesiones.
3. En la sesión *Rutina de movilidad* (de ayer) presionar el botón verde **✓** → **Sí** → pasa a **Completada**.
4. Las sesiones futuras no tienen ese botón (no se puede completar antes de la hora).

## 7. El cliente cancela su sesión desde el celular
1. En el celular (app instalada) o en el navegador en vista móvil, entrar con `cliente01` / `Cliente123#`.
2. Menú ☰ → **Sesiones** → botón naranja **Cancelar sesión** → **Sí** → pasa a **Cancelada** sin recargar la página.
3. (Explicar: solo puede cancelar las suyas y con 24 horas de anticipación.)

## 8. Reportes con gráfico y PDF
1. Con `admin`, menú → **Reportes**.
2. Recorrer las 4 pestañas: Ingresos mensuales, Membresías por plan, Sesiones por entrenador, Sesiones por estado.
3. En cualquiera, **Exportar PDF** → se descarga el reporte con su gráfico y su tabla.

## 9. Gestión de entrenadores
1. Menú → **Entrenadores** → **+**: especialidad `Spinning`, nombre `Diego Alonso Brenes`, certificación `CERT-0099`, teléfono `8888-9999`, usuario `diegobrenes`, contraseña `Entrena123#` → **Guardar**.
2. Botón amarillo **Editar** → cambiar el teléfono a `2222-3333` → **Guardar**.
3. **Filtrar** → escribir `Diego` → queda solo él.
4. **Imprimir** → se abre el PDF del catálogo.

## 10. Cambiar contraseña y protección de rutas
1. Entrar con `sofiaramirez` / `Cliente123#`.
2. Icono de persona → **Cambiar contraseña**: actual `Cliente123#`, nueva `Sofia2026#`, confirmar `Sofia2026#` → **Guardar contraseña**.
3. **Cerrar Sesión** y escribir en la barra `localhost:4200/membresia` → lo devuelve al login.
4. Probar la contraseña vieja → *Usuario o contraseña incorrecto*. Entrar con `Sofia2026#` → en **Membresías** ve su plan Trimestral.
