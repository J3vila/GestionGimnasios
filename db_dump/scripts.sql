-- ==========================================================================
--  Gestión de Gimnasios - Script de base de datos (MySQL)
--  Tablas, llaves primarias/foráneas, procedimientos almacenados y datos
--  iniciales (seeders). Se ejecuta automáticamente la primera vez que se
--  levanta el contenedor "db" (docker-entrypoint-initdb.d).
-- ==========================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- Tablas del Sistema
-- --------------------------------------------------------------------------
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN DEFAULT 1,
    tkRef VARCHAR(255),
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE entrenadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL, -- Vinculado para login
    especialidad_id INT NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    certificacion VARCHAR(50) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (especialidad_id) REFERENCES especialidades(id)
);

CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    nombre_completo VARCHAR(150) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Catálogo de planes de membresía
CREATE TABLE planes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    duracion_dias INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    descripcion VARCHAR(255),
    activo BOOLEAN DEFAULT 1
);

-- Módulo principal: membresías de los clientes
CREATE TABLE membresias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    plan_id INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    estado ENUM('Activa', 'Vencida', 'Cancelada') DEFAULT 'Activa',
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (plan_id) REFERENCES planes(id)
);

-- Sesiones de entrenamiento (cliente con entrenador)
CREATE TABLE sesiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    entrenador_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado ENUM('Programada', 'Completada', 'Cancelada') DEFAULT 'Programada',
    objetivo TEXT,
    -- 1 solo cuando la sesión está Programada; NULL en otro caso (UNIQUE admite varios NULL),
    -- así un horario cancelado o completado puede volver a reservarse
    slot_activo TINYINT GENERATED ALWAYS AS (IF(estado = 'Programada', 1, NULL)) STORED,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (entrenador_id) REFERENCES entrenadores(id),
    -- evita dos sesiones programadas del mismo entrenador a la misma hora (incluso con peticiones simultáneas)
    UNIQUE KEY uq_sesion_entrenador_horario (entrenador_id, fecha_hora, slot_activo),
    -- evita dos sesiones programadas del mismo cliente a la misma hora
    UNIQUE KEY uq_sesion_cliente_horario (cliente_id, fecha_hora, slot_activo)
);

-- --------------------------------------------------------------------------
-- Procedimientos almacenados
-- --------------------------------------------------------------------------
DELIMITER //

-- Reservar sesión con validación de horario
CREATE PROCEDURE sp_crear_sesion(
    IN p_cliente_id INT,
    IN p_entrenador_id INT,
    IN p_fecha_hora DATETIME,
    IN p_objetivo TEXT,
    OUT p_resultado VARCHAR(100)
)
BEGIN
    DECLARE v_existe INT;

    -- Verificar que el entrenador no tenga otra sesión en esa hora exacta
    SELECT COUNT(*) INTO v_existe
    FROM sesiones
    WHERE entrenador_id = p_entrenador_id
      AND fecha_hora = p_fecha_hora
      AND estado = 'Programada';

    IF v_existe > 0 THEN
        SET p_resultado = 'Error: El entrenador ya tiene una sesión en ese horario.';
    ELSE
        -- Verificar que el cliente no tenga otra sesión en esa hora exacta
        SELECT COUNT(*) INTO v_existe
        FROM sesiones
        WHERE cliente_id = p_cliente_id
          AND fecha_hora = p_fecha_hora
          AND estado = 'Programada';

        IF v_existe > 0 THEN
            SET p_resultado = 'Error: El cliente ya tiene una sesión en ese horario.';
        ELSE
            INSERT INTO sesiones (cliente_id, entrenador_id, fecha_hora, objetivo)
            VALUES (p_cliente_id, p_entrenador_id, p_fecha_hora, p_objetivo);
            SET p_resultado = 'Sesión reservada exitosamente.';
        END IF;
    END IF;
END //

-- SP para obtener las sesiones de un cliente
CREATE PROCEDURE sp_obtener_sesiones_cliente(
    IN p_cliente_id INT
)
BEGIN
    SELECT s.id, s.fecha_hora, s.estado, s.objetivo, s.entrenador_id,
           e.nombre_completo AS entrenador, esp.nombre AS especialidad
    FROM sesiones s
    INNER JOIN entrenadores e ON s.entrenador_id = e.id
    INNER JOIN especialidades esp ON e.especialidad_id = esp.id
    WHERE s.cliente_id = p_cliente_id
    ORDER BY s.fecha_hora DESC;
END //

-- SP para obtener las sesiones de un entrenador
CREATE PROCEDURE sp_obtener_sesiones_entrenador(
    IN p_entrenador_id INT
)
BEGIN
    SELECT s.id, s.fecha_hora, s.estado, s.objetivo, s.cliente_id,
           c.nombre_completo AS cliente
    FROM sesiones s
    INNER JOIN clientes c ON s.cliente_id = c.id
    WHERE s.entrenador_id = p_entrenador_id
    ORDER BY s.fecha_hora DESC;
END //

-- Registrar membresía: calcula la fecha de fin y el monto según el plan
CREATE PROCEDURE sp_registrar_membresia(
    IN p_cliente_id INT,
    IN p_plan_id INT,
    IN p_fecha_inicio DATE,
    OUT p_resultado VARCHAR(100)
)
BEGIN
    DECLARE v_duracion INT;
    DECLARE v_precio DECIMAL(10,2);
    DECLARE v_activa INT;

    SELECT duracion_dias, precio INTO v_duracion, v_precio
    FROM planes
    WHERE id = p_plan_id AND activo = 1;

    IF v_duracion IS NULL THEN
        SET p_resultado = 'Error: El plan no existe o no está activo.';
    ELSE
        -- Un cliente no puede tener dos membresías activas que se traslapen
        SELECT COUNT(*) INTO v_activa
        FROM membresias
        WHERE cliente_id = p_cliente_id
          AND estado = 'Activa'
          AND fecha_fin >= p_fecha_inicio;

        IF v_activa > 0 THEN
            SET p_resultado = 'Error: El cliente ya tiene una membresía activa en esas fechas.';
        ELSE
            INSERT INTO membresias (cliente_id, plan_id, fecha_inicio, fecha_fin, monto)
            VALUES (p_cliente_id, p_plan_id, p_fecha_inicio,
                    DATE_ADD(p_fecha_inicio, INTERVAL v_duracion DAY), v_precio);
            SET p_resultado = 'Membresía registrada exitosamente.';
        END IF;
    END IF;
END //

-- SP para obtener las membresías de un cliente
CREATE PROCEDURE sp_obtener_membresias_cliente(
    IN p_cliente_id INT
)
BEGIN
    SELECT m.id, m.plan_id, p.nombre AS plan, m.fecha_inicio, m.fecha_fin, m.monto, m.estado
    FROM membresias m
    INNER JOIN planes p ON m.plan_id = p.id
    WHERE m.cliente_id = p_cliente_id
    ORDER BY m.fecha_inicio DESC;
END //

-- Marca como Vencidas las membresías activas cuya fecha de fin ya pasó
CREATE PROCEDURE sp_actualizar_membresias_vencidas()
BEGIN
    UPDATE membresias
    SET estado = 'Vencida'
    WHERE estado = 'Activa' AND fecha_fin < CURDATE();
END //

-- --------------------------------------------------------------------------
-- Procedimientos de reportes y dashboard
-- --------------------------------------------------------------------------

-- Métricas generales del dashboard
CREATE PROCEDURE sp_dashboard_metricas()
BEGIN
    CALL sp_actualizar_membresias_vencidas();
    SELECT
        (SELECT COUNT(*) FROM clientes) AS total_clientes,
        (SELECT COUNT(*) FROM entrenadores) AS total_entrenadores,
        (SELECT COUNT(*) FROM membresias WHERE estado = 'Activa') AS membresias_activas,
        (SELECT COUNT(*) FROM membresias
            WHERE estado = 'Activa' AND fecha_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS membresias_por_vencer,
        (SELECT COUNT(*) FROM sesiones
            WHERE estado = 'Programada' AND DATE(fecha_hora) = CURDATE()) AS sesiones_hoy,
        (SELECT COALESCE(SUM(monto), 0) FROM membresias
            WHERE estado <> 'Cancelada'
              AND YEAR(fecha_inicio) = YEAR(CURDATE()) AND MONTH(fecha_inicio) = MONTH(CURDATE())) AS ingresos_mes;
END //

-- Reporte 1: ingresos por mes (membresías no canceladas) de un año
CREATE PROCEDURE sp_reporte_ingresos_mensuales(
    IN p_anio INT
)
BEGIN
    SELECT MONTH(fecha_inicio) AS mes, COUNT(*) AS cantidad, SUM(monto) AS total
    FROM membresias
    WHERE estado <> 'Cancelada' AND YEAR(fecha_inicio) = p_anio
    GROUP BY MONTH(fecha_inicio)
    ORDER BY mes;
END //

-- Reporte 2: membresías por plan en un rango de fechas
CREATE PROCEDURE sp_reporte_membresias_por_plan(
    IN p_desde DATE,
    IN p_hasta DATE
)
BEGIN
    SELECT p.nombre AS plan, COUNT(m.id) AS cantidad, COALESCE(SUM(m.monto), 0) AS total
    FROM planes p
    LEFT JOIN membresias m ON m.plan_id = p.id
        AND m.estado <> 'Cancelada'
        AND m.fecha_inicio BETWEEN p_desde AND p_hasta
    GROUP BY p.id, p.nombre
    ORDER BY cantidad DESC;
END //

-- Reporte 3: sesiones por entrenador en un rango de fechas
CREATE PROCEDURE sp_reporte_sesiones_por_entrenador(
    IN p_desde DATE,
    IN p_hasta DATE
)
BEGIN
    SELECT e.nombre_completo AS entrenador,
           SUM(s.estado = 'Programada') AS programadas,
           SUM(s.estado = 'Completada') AS completadas,
           SUM(s.estado = 'Cancelada') AS canceladas,
           COUNT(s.id) AS total
    FROM entrenadores e
    LEFT JOIN sesiones s ON s.entrenador_id = e.id
        AND DATE(s.fecha_hora) BETWEEN p_desde AND p_hasta
    GROUP BY e.id, e.nombre_completo
    ORDER BY total DESC;
END //

-- Reporte 4: sesiones por estado en un rango de fechas
CREATE PROCEDURE sp_reporte_sesiones_por_estado(
    IN p_desde DATE,
    IN p_hasta DATE
)
BEGIN
    SELECT estado, COUNT(*) AS cantidad
    FROM sesiones
    WHERE DATE(fecha_hora) BETWEEN p_desde AND p_hasta
    GROUP BY estado
    ORDER BY cantidad DESC;
END //

DELIMITER ;

-- --------------------------------------------------------------------------
-- Datos iniciales (seeders)
-- --------------------------------------------------------------------------
use gimnasio;

insert into roles (nombre) values ('Administrador');
insert into roles (nombre) values ('Entrenador');
insert into roles (nombre) values ('Cliente');

insert into especialidades (nombre) values ('Musculación');
insert into especialidades (nombre) values ('Entrenamiento Funcional');
insert into especialidades (nombre) values ('Yoga');
insert into especialidades (nombre) values ('Spinning');

insert into planes (nombre, duracion_dias, precio, descripcion) values
    ('Mensual', 30, 25000.00, 'Acceso ilimitado durante 30 días'),
    ('Trimestral', 90, 67500.00, 'Acceso ilimitado durante 90 días'),
    ('Semestral', 180, 120000.00, 'Acceso ilimitado durante 180 días'),
    ('Anual', 365, 220000.00, 'Acceso ilimitado durante 365 días');

-- Usuarios de prueba (contraseñas guardadas con password_hash de PHP):
--   admin      / Admin123#      (Administrador)
--   entrenador1 / Entrena123#   (Entrenador)
--   entrenador2 / Entrena123#   (Entrenador)
--   cliente01  / Cliente123#    (Cliente)
--   cliente02  / Cliente123#    (Cliente)
--   cliente03  / Cliente123#    (Cliente)
insert into usuarios (username, password, rol_id, activo) values
    ('admin',       '$2y$12$OvturKGu4J1IM5EiLz/oDu7.nsW9VDZIN0nSe0AQTTiQd4Kfv0bIS',      1, 1),
    ('entrenador1', '$2y$12$Y4LtUSeNaKoPQRTQ6hAgG.cVslmlJsGFmeCSaAxz0mf84QTgpTYx.', 2, 1),
    ('entrenador2', '$2y$12$Y4LtUSeNaKoPQRTQ6hAgG.cVslmlJsGFmeCSaAxz0mf84QTgpTYx.', 2, 1),
    ('cliente01',   '$2y$12$M3ZTW8D5hqxPgEcnHuPw3.dVCMCLV/Er6wO1ZD/ePzdbqI21RSkuK',    3, 1),
    ('cliente02',   '$2y$12$M3ZTW8D5hqxPgEcnHuPw3.dVCMCLV/Er6wO1ZD/ePzdbqI21RSkuK',    3, 1),
    ('cliente03',   '$2y$12$M3ZTW8D5hqxPgEcnHuPw3.dVCMCLV/Er6wO1ZD/ePzdbqI21RSkuK',    3, 1);

insert into administradores (usuario_id, nombre_completo) values
    (1, 'Administrador General');

insert into entrenadores (usuario_id, especialidad_id, nombre_completo, certificacion, telefono) values
    (2, 1, 'Carlos Andrés Mora Rojas', 'CERT-0001', '8888-1001'),
    (3, 3, 'Laura María Solano Vargas', 'CERT-0002', '8888-1002');

insert into clientes (usuario_id, cedula, nombre_completo, fecha_nacimiento, telefono) values
    (4, '701230456', 'Andrea Fernández Castro', '1998-04-12', '8777-2001'),
    (5, '702340567', 'José Pablo Jiménez Ruiz', '1995-09-30', '8777-2002'),
    (6, '703450678', 'María José Araya Quesada', '2001-01-21', '8777-2003');

-- Membresías en distintos estados y meses (para reportes y dashboard)
insert into membresias (cliente_id, plan_id, fecha_inicio, fecha_fin, monto, estado) values
    (1, 1, DATE_SUB(CURDATE(), INTERVAL 75 DAY), DATE_SUB(CURDATE(), INTERVAL 45 DAY), 25000.00, 'Vencida'),
    (1, 2, DATE_SUB(CURDATE(), INTERVAL 44 DAY), DATE_ADD(CURDATE(), INTERVAL 46 DAY), 67500.00, 'Activa'),
    (2, 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 25000.00, 'Activa'),
    (3, 4, DATE_SUB(CURDATE(), INTERVAL 120 DAY), DATE_ADD(CURDATE(), INTERVAL 245 DAY), 220000.00, 'Activa'),
    (2, 3, DATE_SUB(CURDATE(), INTERVAL 200 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 120000.00, 'Cancelada');

-- Sesiones en distintos estados
insert into sesiones (cliente_id, entrenador_id, fecha_hora, estado, objetivo) values
    (1, 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), ' 08:00:00'), 'Completada', 'Rutina de fuerza tren superior'),
    (2, 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 7 DAY), ' 09:00:00'), 'Completada', 'Evaluación física inicial'),
    (3, 2, CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 17:00:00'), 'Cancelada', 'Yoga para flexibilidad'),
    (2, 1, CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 07:00:00'), 'Programada', 'Rutina de movilidad'),
    (1, 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 5 DAY), ' 18:00:00'), 'Programada', 'Yoga para recuperación'),
    (2, 1, CONCAT(DATE_ADD(CURDATE(), INTERVAL 3 DAY), ' 07:00:00'), 'Programada', 'Hipertrofia tren inferior'),
    (3, 1, CONCAT(DATE_ADD(CURDATE(), INTERVAL 4 DAY), ' 10:00:00'), 'Programada', NULL);
