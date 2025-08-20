-- ==============================
--  Base de datos y uso
-- ==============================
CREATE DATABASE IF NOT EXISTS eventmatch
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE eventmatch;

-- ==============================
-- 1) tipo_cliente
-- ==============================
-- Catálogo tipo_cliente: el NOMBRE es la PK
CREATE TABLE IF NOT EXISTS tipo_cliente (
  nombre_cliente VARCHAR(255) PRIMARY KEY
) ENGINE=InnoDB;

INSERT IGNORE INTO tipo_cliente (nombre_cliente) VALUES
  ('Canal Distribuidor'),
  ('Prensa'),
  ('Fabricante');
-- ==============================
-- 2) roles
-- ==============================
CREATE TABLE IF NOT EXISTS roles (
  id_rol INT AUTO_INCREMENT PRIMARY KEY,
  rol    VARCHAR(50) NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO roles (rol) VALUES
  ('Admin'),('Cartera'),('Ejecutivos'),('Ingreso'),('Boletas');

-- ==============================
-- 3) marcas
-- ==============================
CREATE TABLE marcas (
  marca VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB;
INSERT IGNORE INTO marcas (marca) VALUES
  ('Marca 1'), ('Marca 2'), ('Marca 3'), ('Marca 4');

-- ==============================
-- 4) Deporte
-- ==============================
CREATE TABLE IF NOT EXISTS Deporte (
  id_deporte  INT AUTO_INCREMENT PRIMARY KEY,
  nom_deporte VARCHAR(100) NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO Deporte (nom_deporte) VALUES
  ('Fútbol'),('Bolos'),('Billar'),('Tenis'),
  ('Squash'),('Golf'),('Atletismo');


CREATE TABLE tipo_documento (
  nombre_documento VARCHAR(50) PRIMARY KEY
) ENGINE=InnoDB;

INSERT IGNORE INTO tipo_documento (nombre_documento) VALUES
  ('Cédula de ciudadanía'),
  ('Cédula de extranjería'),
  ('Pasaporte'),
  ('Tarjeta de identidad');


-- Clientes: FK por nombre
CREATE TABLE IF NOT EXISTS clientes (
  nit                       VARCHAR(50)   NOT NULL PRIMARY KEY,
  nombre_empresa            VARCHAR(255)  NOT NULL,
  departamento              VARCHAR(100)  NULL,
  ciudad                    VARCHAR(100)  NULL,
  direccion                 VARCHAR(255)  NULL,
  metodo_pago               VARCHAR(100)  NULL,
  monto_decontado_acumulado DECIMAL(60,2) NOT NULL DEFAULT 0.00,
  monto_credito_acumulado   DECIMAL(60,2) NOT NULL DEFAULT 0.00,
  tipo_cliente              VARCHAR(255)  NULL,
  CONSTRAINT fk_clientes_tipo
    FOREIGN KEY (tipo_cliente) REFERENCES tipo_cliente(nombre_cliente)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==============================
-- 6) detalle_visitante
-- ==============================
CREATE TABLE detalle_visitante (
  id_detalle        INT AUTO_INCREMENT PRIMARY KEY,
  tipo_documento    VARCHAR(50)  NULL,
  nombre_completo   VARCHAR(255) NOT NULL,
  cargo             VARCHAR(255) NOT NULL,
  cedula            VARCHAR(50)  NOT NULL UNIQUE,
  ciudad            VARCHAR(100) NOT NULL,
  nit               VARCHAR(50)  NOT NULL,
  deporte           VARCHAR(100) NOT NULL,
  como_llegara      VARCHAR(255)  NULL,
  tipo_usuario      VARCHAR(50)   NULL,
  canal_autorizado  BOOLEAN       NULL,
  talla_camiseta    VARCHAR(10)   NULL,
  correo            VARCHAR(255)   NOT NULL,
  celular           VARCHAR(50)   NOT NULL,
  origen            ENUM('precargado','nuevo') NOT NULL DEFAULT 'precargado',
  CONSTRAINT fk_dv_tipo_doc FOREIGN KEY (tipo_documento)
    REFERENCES tipo_documento(nombre_documento)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_dv_cliente FOREIGN KEY (nit)
    REFERENCES clientes(nit) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================
-- 7) registro_asistencia
-- ==============================
CREATE TABLE IF NOT EXISTS registro_asistencia (
  id_registro      INT AUTO_INCREMENT PRIMARY KEY,
  id_detalle       INT   NULL,
  fecha_asistencia TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  asistencia       BOOLEAN   NOT NULL,
  FOREIGN KEY (id_detalle) REFERENCES detalle_visitante(id_detalle) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================
-- 8) Detalle_registro
-- ==============================
CREATE TABLE IF NOT EXISTS Detalle_registro (
  id_detalle_registro INT AUTO_INCREMENT PRIMARY KEY,
  id_deporte          INT    NOT NULL,
  id_registro         INT    NOT NULL,
  novedad             TEXT   NULL,
  FOREIGN KEY (id_deporte)  REFERENCES Deporte(id_deporte)           ON DELETE CASCADE,
  FOREIGN KEY (id_registro) REFERENCES registro_asistencia(id_registro) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================
-- 9) visita_stand_marca
-- ==============================
CREATE TABLE visita_stand_marca (
  id_visita    INT AUTO_INCREMENT PRIMARY KEY,
  id_registro  INT NOT NULL,
  marca        VARCHAR(100) NOT NULL,         -- <- cambia id_marca INT por marca VARCHAR
  fecha_visita TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_registro) REFERENCES registro_asistencia(id_registro) ON DELETE CASCADE,
  FOREIGN KEY (marca)      REFERENCES marcas(marca)                      ON DELETE CASCADE
) ENGINE=InnoDB;
-- ==============================
-- 10) Usuarios
-- ==============================
CREATE TABLE IF NOT EXISTS Usuarios (
  id_user       INT AUTO_INCREMENT PRIMARY KEY,
  user          VARCHAR(100) NOT NULL,
  pws           VARCHAR(255) NOT NULL,
  rol           INT            NULL,
  nombreperfil  VARCHAR(100)   NULL,
  FOREIGN KEY (rol) REFERENCES roles(id_rol) ON DELETE SET NULL
) ENGINE=InnoDB;
ALTER TABLE Usuarios
  ADD COLUMN correo VARCHAR(255) NULL AFTER user;
-- ==============================
-- 11) unidad
-- ==============================
CREATE TABLE unidad (
  nombre VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB;

INSERT IGNORE INTO unidad (nombre) VALUES
  ('Consumo'),('Impresora');

-- ==============================
-- 12) submarca
-- ==============================
CREATE TABLE submarca (
  nombre  VARCHAR(100) PRIMARY KEY,
  marca   VARCHAR(100) NOT NULL,
  unidad  VARCHAR(100) NOT NULL,
  CONSTRAINT fk_submarca_marca  FOREIGN KEY (marca)  REFERENCES marcas(marca) ON DELETE CASCADE,
  CONSTRAINT fk_submarca_unidad FOREIGN KEY (unidad) REFERENCES unidad(nombre) ON DELETE CASCADE
) ENGINE=InnoDB;


INSERT INTO submarca (nombre, marca, unidad) VALUES
 ('Submarca 1 - Consumo','Marca 1','Consumo'),
 ('Submarca 2 - Consumo','Marca 2','Consumo'),
 ('Submarca 3 - Impresora','Marca 3','Impresora'),
 ('Submarca 4 - Consumo','Marca 4','Consumo'),
 ('Submarca 5 - Impresora','Marca 1','Impresora');

CREATE TABLE user_marca (
  id_usermarca INT AUTO_INCREMENT PRIMARY KEY,
  id_user      INT NOT NULL,
  submarca     VARCHAR(100) NOT NULL,
  activo       TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_um_user     FOREIGN KEY (id_user)  REFERENCES Usuarios(id_user)   ON DELETE CASCADE,
  CONSTRAINT fk_um_submarca FOREIGN KEY (submarca) REFERENCES submarca(nombre)   ON DELETE CASCADE,
  UNIQUE KEY ux_user_submarca (id_user, submarca)
) ENGINE=InnoDB;

-- ==============================

-- 14) Orden_compra
CREATE TABLE IF NOT EXISTS Orden_compra (
  id_oc           INT AUTO_INCREMENT PRIMARY KEY,
  fecha           TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nit             VARCHAR(50) NOT NULL,
  ejecutivo       VARCHAR(100) NOT NULL,
  Valor_total_oc  DECIMAL(20,2) NOT NULL,
  Valor_total_iva DECIMAL(20,2) NOT NULL,
  comprador       VARCHAR(100) NOT NULL,
  observacion      VARCHAR(500)  NULL,
  Moneda          ENUM('USD','COP') NOT NULL DEFAULT 'COP',
  TRM             DECIMAL(12,6) NULL,
  FOREIGN KEY (nit) REFERENCES clientes(nit) ON DELETE CASCADE
) ENGINE=InnoDB;   -- <-- este era el typo

-- ==============================
-- 15) producto
CREATE TABLE producto (
  sku             VARCHAR(50) PRIMARY KEY,
  nombre          VARCHAR(255) NOT NULL,
  valor_unitario  DECIMAL(10,2) NULL,
  cantidad        INT UNSIGNED NOT NULL DEFAULT 0,
  submarca        VARCHAR(100) NULL,
  CONSTRAINT fk_producto_submarca FOREIGN KEY (submarca) REFERENCES submarca(nombre) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==============================
-- 16) estandarizacion
-- ==============================
CREATE TABLE IF NOT EXISTS estandarizacion (
  nombre       VARCHAR(50) PRIMARY KEY,
  valor        DECIMAL(10,2) NULL,
  fecha_visita TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 17) detalle_oc
CREATE TABLE IF NOT EXISTS detalle_oc (
  detalle_oc_id   INT AUTO_INCREMENT PRIMARY KEY,
  id_oc           INT NOT NULL,
  sku             VARCHAR(50) NOT NULL,
  cantidad        INT UNSIGNED NOT NULL DEFAULT 1,  -- NUEVO: cantidad pedida
  Total_producto  DECIMAL(20,2) NOT NULL,
  iva             DECIMAL(5,2)  NULL,
  FOREIGN KEY (id_oc) REFERENCES Orden_compra(id_oc) ON DELETE CASCADE,
  FOREIGN KEY (sku)   REFERENCES producto(sku)       ON DELETE CASCADE
) ENGINE=InnoDB;
-- ==============================
-- 18) pago_orden_compra
CREATE TABLE IF NOT EXISTS pago_orden_compra (
  id_pago     INT AUTO_INCREMENT PRIMARY KEY,
  id_oc       INT NOT NULL,
  tipo_pago   ENUM('contado','credito') NOT NULL,
  monto       DECIMAL(60,2) NOT NULL,
  fecha_pago  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_oc) REFERENCES Orden_compra(id_oc) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================
-- 19) aprobacion_orden_compra
-- ==============================
CREATE TABLE IF NOT EXISTS aprobacion_orden_compra (
  id_aprobacion    INT AUTO_INCREMENT PRIMARY KEY,
  id_oc            INT             NOT NULL,
  estado           ENUM('pendiente','aprobado','rechazado','en estudio') NOT NULL DEFAULT 'pendiente',
  aprobado_por     VARCHAR(255)    NULL,
  fecha_aprobacion TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_oc) REFERENCES Orden_compra(id_oc) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================
-- 20) observacion_aprobacion_oc
-- ==============================
CREATE TABLE IF NOT EXISTS observacion_aprobacion_oc (
  id_observacion    INT AUTO_INCREMENT PRIMARY KEY,
  id_oc             INT NOT NULL,
  origen            ENUM('ventas','cartera') NOT NULL,
  usuario           VARCHAR(255) NOT NULL,
  comentario        TEXT NOT NULL,
  fecha_observacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_obs_oc FOREIGN KEY (id_oc) REFERENCES orden_compra(id_oc) ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==============================
-- 21) boletas
-- ==============================
CREATE TABLE IF NOT EXISTS boletas (
  id_boleta            INT AUTO_INCREMENT PRIMARY KEY,
  id_oc                INT           NOT NULL,
  consecutivo          INT           NOT NULL,
  numero_reimpresiones INT           NULL,
  fecha_emision        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_oc) REFERENCES Orden_compra(id_oc) ON DELETE CASCADE
) ENGINE=InnoDB;


-- ==============================
-- 22) Tabla de auditoría
-- ==============================
CREATE TABLE IF NOT EXISTS audit_log (
  id_audit     INT AUTO_INCREMENT PRIMARY KEY,
  tabla        VARCHAR(100)       NOT NULL,
  accion       ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  id_registro  VARCHAR(100)       NULL,
  usuario      VARCHAR(100)       NULL,
  fecha        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  datos_ant    JSON               NULL,
  datos_new    JSON               NULL
) ENGINE=InnoDB;

-- ===========================
-- NOTIFICACIONES (in-app)
-- ===========================
CREATE TABLE IF NOT EXISTS notification (
  id_notification INT AUTO_INCREMENT PRIMARY KEY,
  type        VARCHAR(50)   NOT NULL,        -- p.ej. 'oc_nueva','oc_aprobada','observacion'
  title       VARCHAR(255)  NOT NULL,
  body        TEXT          NULL,
  url         VARCHAR(255)  NULL,            -- ruta para abrir el detalle en UI (opcional)
  entity      VARCHAR(50)   NULL,            -- 'orden_compra', 'observacion', etc.
  entity_id   VARCHAR(100)  NULL,            -- id relacionado, p.ej. id_oc
  created_by  INT           NULL,            -- FK Usuarios (si lo conoces)
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES Usuarios(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification_user (
  id_notification INT NOT NULL,
  id_user         INT NOT NULL,
  is_read         TINYINT(1) NOT NULL DEFAULT 0,
  read_at         TIMESTAMP NULL,
  PRIMARY KEY (id_notification, id_user),
  FOREIGN KEY (id_notification) REFERENCES notification(id_notification) ON DELETE CASCADE,
  FOREIGN KEY (id_user)        REFERENCES Usuarios(id_user)            ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX ix_notif_user_unread ON notification_user (id_user, is_read, id_notification);

DELIMITER $$

/* ============================
   OC NUEVA -> Notificar a Cartera
   ============================ */
DROP TRIGGER IF EXISTS trg_notif_oc_ai $$
CREATE TRIGGER trg_notif_oc_ai
AFTER INSERT ON Orden_compra
FOR EACH ROW
BEGIN
  DECLARE v_notif_id INT;

  INSERT INTO notification (type, title, body, url, entity, entity_id, created_by)
  VALUES (
    'oc_nueva',
    CONCAT('Nueva OC #', NEW.id_oc),
    CONCAT('NIT: ', NEW.nit, ' • Total: ', NEW.Valor_total_oc, ' ', NEW.Moneda),
    CONCAT('/ordenes?oc=', NEW.id_oc),
    'orden_compra', NEW.id_oc, NULL
  );
  SET v_notif_id = LAST_INSERT_ID();

  /* Empujar a todos los usuarios con rol = Cartera */
  INSERT INTO notification_user (id_notification, id_user)
  SELECT v_notif_id, u.id_user
  FROM Usuarios u
  WHERE u.rol = (SELECT id_rol FROM roles WHERE rol='Cartera' LIMIT 1);
END $$


/* ==========================================================
   APROBACIONES -> Notificar SOLO al creador (por nombreperfil)
   - Al INSERT si viene ya en aprobado/rechazado/en estudio
   ========================================================== */
DROP TRIGGER IF EXISTS trg_notif_aprob_ai $$
CREATE TRIGGER trg_notif_aprob_ai
AFTER INSERT ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  DECLARE v_creator INT DEFAULT NULL;
  DECLARE v_notif_id INT;

  IF NEW.estado IN ('aprobado','rechazado','en estudio') THEN
    /* Resolver creador: ejecutivo (texto) -> Usuarios.nombreperfil */
    SELECT u.id_user
      INTO v_creator
      FROM Orden_compra oc
      JOIN Usuarios u ON u.nombreperfil = oc.ejecutivo
     WHERE oc.id_oc = NEW.id_oc
     LIMIT 1;

    INSERT INTO notification (type, title, body, url, entity, entity_id, created_by)
    VALUES (
      'oc_estado',
      CONCAT('OC #', NEW.id_oc, ' ', UPPER(NEW.estado)),
      CONCAT('Aprobado por: ', COALESCE(NEW.aprobado_por,'N/D')),
      CONCAT('/ordenes?oc=', NEW.id_oc),
      'orden_compra', NEW.id_oc, NULL
    );
    SET v_notif_id = LAST_INSERT_ID();

    IF v_creator IS NOT NULL THEN
      INSERT INTO notification_user (id_notification, id_user)
      VALUES (v_notif_id, v_creator);
    END IF;
  END IF;
END $$


/* ==========================================================
   APROBACIONES -> Notificar SOLO al creador (por nombreperfil)
   - Al UPDATE si cambia a aprobado/rechazado/en estudio
   ========================================================== */
DROP TRIGGER IF EXISTS trg_notif_aprob_au $$
CREATE TRIGGER trg_notif_aprob_au
AFTER UPDATE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  DECLARE v_creator INT DEFAULT NULL;
  DECLARE v_notif_id INT;

  IF NEW.estado IN ('aprobado','rechazado','en estudio')
     AND NEW.estado <> OLD.estado THEN

    SELECT u.id_user
      INTO v_creator
      FROM Orden_compra oc
      JOIN Usuarios u ON u.nombreperfil = oc.ejecutivo
     WHERE oc.id_oc = NEW.id_oc
     LIMIT 1;

    INSERT INTO notification (type, title, body, url, entity, entity_id, created_by)
    VALUES (
      'oc_estado',
      CONCAT('OC #', NEW.id_oc, ' ', UPPER(NEW.estado)),
      CONCAT('Aprobado por: ', COALESCE(NEW.aprobado_por,'N/D')),
      CONCAT('/ordenes?oc=', NEW.id_oc),
      'orden_compra', NEW.id_oc, NULL
    );
    SET v_notif_id = LAST_INSERT_ID();

    IF v_creator IS NOT NULL THEN
      INSERT INTO notification_user (id_notification, id_user)
      VALUES (v_notif_id, v_creator);
    END IF;
  END IF;
END $$


/* ==========================================================
   Candado: si ya quedó 'aprobado', NO permitir cambiar estado
   (se mantiene tu regla de negocio)
   ========================================================== */
DROP TRIGGER IF EXISTS trg_lock_aprobado_au $$
CREATE TRIGGER trg_lock_aprobado_au
BEFORE UPDATE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  IF OLD.estado = 'aprobado' AND NEW.estado <> OLD.estado THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se puede modificar una aprobación con estado APROBADO.';
  END IF;
END $$

DELIMITER ;
DELIMITER $$

/* Al insertar una aprobación directamente en 'rechazado' → devolver inventario */
DROP TRIGGER IF EXISTS trg_inv_aprob_ai $$
CREATE TRIGGER trg_inv_aprob_ai
AFTER INSERT ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  IF NEW.estado = 'rechazado' THEN
    /* Evitar doble reposición si ya existía otra fila 'rechazado' para la misma OC */
    IF (SELECT COUNT(*) FROM aprobacion_orden_compra
         WHERE id_oc = NEW.id_oc AND estado = 'rechazado' AND id_aprobacion <> NEW.id_aprobacion) = 0 THEN
      UPDATE producto p
      JOIN detalle_oc d ON d.sku = p.sku
      SET p.cantidad = p.cantidad + d.cantidad
      WHERE d.id_oc = NEW.id_oc;
    END IF;
  END IF;
END $$

/* Al cambiar de cualquier estado a 'rechazado' → devolver inventario */
DROP TRIGGER IF EXISTS trg_inv_aprob_au $$
CREATE TRIGGER trg_inv_aprob_au
AFTER UPDATE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  IF NEW.estado = 'rechazado' AND OLD.estado <> 'rechazado' THEN
    UPDATE producto p
    JOIN detalle_oc d ON d.sku = p.sku
    SET p.cantidad = p.cantidad + d.cantidad
    WHERE d.id_oc = NEW.id_oc;
  END IF;
END $$

DELIMITER ;

--TRIGGER AUDITORIAS LOGS

-- /* ========== tipo_cliente ========== */
DELIMITER $$

DROP TRIGGER IF EXISTS trg_tipo_cliente_ai $$
CREATE TRIGGER trg_tipo_cliente_ai
AFTER INSERT ON tipo_cliente
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('tipo_cliente','INSERT',NEW.nombre_cliente,USER(),NOW(),
    JSON_OBJECT('nombre_cliente',NEW.nombre_cliente));
END $$

DROP TRIGGER IF EXISTS trg_tipo_cliente_au $$
CREATE TRIGGER trg_tipo_cliente_au
AFTER UPDATE ON tipo_cliente
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('tipo_cliente','UPDATE',OLD.nombre_cliente,USER(),NOW(),
    JSON_OBJECT('nombre_cliente',OLD.nombre_cliente),
    JSON_OBJECT('nombre_cliente',NEW.nombre_cliente));
END $$

DROP TRIGGER IF EXISTS trg_tipo_cliente_ad $$
CREATE TRIGGER trg_tipo_cliente_ad
AFTER DELETE ON tipo_cliente
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('tipo_cliente','DELETE',OLD.nombre_cliente,USER(),NOW(),
    JSON_OBJECT('nombre_cliente',OLD.nombre_cliente));
END $$

/* ========== roles ========== */
DROP TRIGGER IF EXISTS trg_roles_ai $$
CREATE TRIGGER trg_roles_ai
AFTER INSERT ON roles
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('roles','INSERT',NEW.id_rol,USER(),NOW(),
    JSON_OBJECT('id_rol',NEW.id_rol,'rol',NEW.rol));
END $$

DROP TRIGGER IF EXISTS trg_roles_au $$
CREATE TRIGGER trg_roles_au
AFTER UPDATE ON roles
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('roles','UPDATE',OLD.id_rol,USER(),NOW(),
    JSON_OBJECT('id_rol',OLD.id_rol,'rol',OLD.rol),
    JSON_OBJECT('id_rol',NEW.id_rol,'rol',NEW.rol));
END $$

DROP TRIGGER IF EXISTS trg_roles_ad $$
CREATE TRIGGER trg_roles_ad
AFTER DELETE ON roles
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('roles','DELETE',OLD.id_rol,USER(),NOW(),
    JSON_OBJECT('id_rol',OLD.id_rol,'rol',OLD.rol));
END $$

/* ========== marcas (PK: marca) ========== */
DROP TRIGGER IF EXISTS trg_marcas_ai $$
CREATE TRIGGER trg_marcas_ai
AFTER INSERT ON marcas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('marcas','INSERT',NEW.marca,USER(),NOW(),
    JSON_OBJECT('marca',NEW.marca));
END $$

DROP TRIGGER IF EXISTS trg_marcas_au $$
CREATE TRIGGER trg_marcas_au
AFTER UPDATE ON marcas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('marcas','UPDATE',OLD.marca,USER(),NOW(),
    JSON_OBJECT('marca',OLD.marca),
    JSON_OBJECT('marca',NEW.marca));
END $$

DROP TRIGGER IF EXISTS trg_marcas_ad $$
CREATE TRIGGER trg_marcas_ad
AFTER DELETE ON marcas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('marcas','DELETE',OLD.marca,USER(),NOW(),
    JSON_OBJECT('marca',OLD.marca));
END $$

/* ========== Deporte ========== */
DROP TRIGGER IF EXISTS trg_Deporte_ai $$
CREATE TRIGGER trg_Deporte_ai
AFTER INSERT ON Deporte
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('Deporte','INSERT',NEW.id_deporte,USER(),NOW(),
    JSON_OBJECT('id_deporte',NEW.id_deporte,'nom_deporte',NEW.nom_deporte));
END $$

DROP TRIGGER IF EXISTS trg_Deporte_au $$
CREATE TRIGGER trg_Deporte_au
AFTER UPDATE ON Deporte
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('Deporte','UPDATE',OLD.id_deporte,USER(),NOW(),
    JSON_OBJECT('id_deporte',OLD.id_deporte,'nom_deporte',OLD.nom_deporte),
    JSON_OBJECT('id_deporte',NEW.id_deporte,'nom_deporte',NEW.nom_deporte));
END $$

DROP TRIGGER IF EXISTS trg_Deporte_ad $$
CREATE TRIGGER trg_Deporte_ad
AFTER DELETE ON Deporte
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('Deporte','DELETE',OLD.id_deporte,USER(),NOW(),
    JSON_OBJECT('id_deporte',OLD.id_deporte,'nom_deporte',OLD.nom_deporte));
END $$
DELIMITER $$

/* ========== tipo_documento (PK: nombre_documento) ========== */
DROP TRIGGER IF EXISTS trg_tipo_documento_ai $$
CREATE TRIGGER trg_tipo_documento_ai
AFTER INSERT ON tipo_documento
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('tipo_documento','INSERT',NEW.nombre_documento,USER(),NOW(),
    JSON_OBJECT('nombre_documento',NEW.nombre_documento));
END $$

DROP TRIGGER IF EXISTS trg_tipo_documento_au $$
CREATE TRIGGER trg_tipo_documento_au
AFTER UPDATE ON tipo_documento
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('tipo_documento','UPDATE',OLD.nombre_documento,USER(),NOW(),
    JSON_OBJECT('nombre_documento',OLD.nombre_documento),
    JSON_OBJECT('nombre_documento',NEW.nombre_documento));
END $$

DROP TRIGGER IF EXISTS trg_tipo_documento_ad $$
CREATE TRIGGER trg_tipo_documento_ad
AFTER DELETE ON tipo_documento
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('tipo_documento','DELETE',OLD.nombre_documento,USER(),NOW(),
    JSON_OBJECT('nombre_documento',OLD.nombre_documento));
END $$

/* ========== clientes ========== */
DROP TRIGGER IF EXISTS trg_clientes_ai $$
CREATE TRIGGER trg_clientes_ai
AFTER INSERT ON clientes
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('clientes','INSERT',NEW.nit,USER(),NOW(),
    JSON_OBJECT(
      'nit',NEW.nit,'nombre_empresa',NEW.nombre_empresa,'departamento',NEW.departamento,
      'ciudad',NEW.ciudad,'direccion',NEW.direccion,'metodo_pago',NEW.metodo_pago,
      'monto_decontado_acumulado',NEW.monto_decontado_acumulado,
      'monto_credito_acumulado',NEW.monto_credito_acumulado,
      'tipo_cliente',NEW.tipo_cliente
    ));
END $$

DROP TRIGGER IF EXISTS trg_clientes_au $$
CREATE TRIGGER trg_clientes_au
AFTER UPDATE ON clientes
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('clientes','UPDATE',OLD.nit,USER(),NOW(),
    JSON_OBJECT(
      'nit',OLD.nit,'nombre_empresa',OLD.nombre_empresa,'departamento',OLD.departamento,
      'ciudad',OLD.ciudad,'direccion',OLD.direccion,'metodo_pago',OLD.metodo_pago,
      'monto_decontado_acumulado',OLD.monto_decontado_acumulado,
      'monto_credito_acumulado',OLD.monto_credito_acumulado,
      'tipo_cliente',OLD.tipo_cliente
    ),
    JSON_OBJECT(
      'nit',NEW.nit,'nombre_empresa',NEW.nombre_empresa,'departamento',NEW.departamento,
      'ciudad',NEW.ciudad,'direccion',NEW.direccion,'metodo_pago',NEW.metodo_pago,
      'monto_decontado_acumulado',NEW.monto_decontado_acumulado,
      'monto_credito_acumulado',NEW.monto_credito_acumulado,
      'tipo_cliente',NEW.tipo_cliente
    ));
END $$

DROP TRIGGER IF EXISTS trg_clientes_ad $$
CREATE TRIGGER trg_clientes_ad
AFTER DELETE ON clientes
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('clientes','DELETE',OLD.nit,USER(),NOW(),
    JSON_OBJECT(
      'nit',OLD.nit,'nombre_empresa',OLD.nombre_empresa,'departamento',OLD.departamento,
      'ciudad',OLD.ciudad,'direccion',OLD.direccion,'metodo_pago',OLD.metodo_pago,
      'monto_decontado_acumulado',OLD.monto_decontado_acumulado,
      'monto_credito_acumulado',OLD.monto_credito_acumulado,
      'tipo_cliente',OLD.tipo_cliente
    ));
END $$

DELIMITER $$

/* ========== detalle_visitante ========== */
DROP TRIGGER IF EXISTS trg_detalle_visitante_ai $$
CREATE TRIGGER trg_detalle_visitante_ai
AFTER INSERT ON detalle_visitante
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('detalle_visitante','INSERT',NEW.id_detalle,USER(),NOW(),
    JSON_OBJECT(
      'id_detalle',NEW.id_detalle,'tipo_documento',NEW.tipo_documento,
      'nombre_completo',NEW.nombre_completo,'cargo',NEW.cargo,'cedula',NEW.cedula,
      'ciudad',NEW.ciudad,'nit',NEW.nit,'deporte',NEW.deporte,'como_llegara',NEW.como_llegara,
      'tipo_usuario',NEW.tipo_usuario,'canal_autorizado',NEW.canal_autorizado,
      'talla_camiseta',NEW.talla_camiseta,'correo',NEW.correo,'celular',NEW.celular,'origen',NEW.origen
    ));
END $$

DROP TRIGGER IF EXISTS trg_detalle_visitante_au $$
CREATE TRIGGER trg_detalle_visitante_au
AFTER UPDATE ON detalle_visitante
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('detalle_visitante','UPDATE',OLD.id_detalle,USER(),NOW(),
    JSON_OBJECT(
      'id_detalle',OLD.id_detalle,'tipo_documento',OLD.tipo_documento,
      'nombre_completo',OLD.nombre_completo,'cargo',OLD.cargo,'cedula',OLD.cedula,
      'ciudad',OLD.ciudad,'nit',OLD.nit,'deporte',OLD.deporte,'como_llegara',OLD.como_llegara,
      'tipo_usuario',OLD.tipo_usuario,'canal_autorizado',OLD.canal_autorizado,
      'talla_camiseta',OLD.talla_camiseta,'correo',OLD.correo,'celular',OLD.celular,'origen',OLD.origen
    ),
    JSON_OBJECT(
      'id_detalle',NEW.id_detalle,'tipo_documento',NEW.tipo_documento,
      'nombre_completo',NEW.nombre_completo,'cargo',NEW.cargo,'cedula',NEW.cedula,
      'ciudad',NEW.ciudad,'nit',NEW.nit,'deporte',NEW.deporte,'como_llegara',NEW.como_llegara,
      'tipo_usuario',NEW.tipo_usuario,'canal_autorizado',NEW.canal_autorizado,
      'talla_camiseta',NEW.talla_camiseta,'correo',NEW.correo,'celular',NEW.celular,'origen',NEW.origen
    ));
END $$

DROP TRIGGER IF EXISTS trg_detalle_visitante_ad $$
CREATE TRIGGER trg_detalle_visitante_ad
AFTER DELETE ON detalle_visitante
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('detalle_visitante','DELETE',OLD.id_detalle,USER(),NOW(),
    JSON_OBJECT(
      'id_detalle',OLD.id_detalle,'tipo_documento',OLD.tipo_documento,
      'nombre_completo',OLD.nombre_completo,'cargo',OLD.cargo,'cedula',OLD.cedula,
      'ciudad',OLD.ciudad,'nit',OLD.nit,'deporte',OLD.deporte,'como_llegara',OLD.como_llegara,
      'tipo_usuario',OLD.tipo_usuario,'canal_autorizado',OLD.canal_autorizado,
      'talla_camiseta',OLD.talla_camiseta,'correo',OLD.correo,'celular',OLD.celular,'origen',OLD.origen
    ));
END $$



/* ========== registro_asistencia ========== */
DROP TRIGGER IF EXISTS trg_registro_asistencia_ai $$
CREATE TRIGGER trg_registro_asistencia_ai
AFTER INSERT ON registro_asistencia
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('registro_asistencia','INSERT',NEW.id_registro,USER(),NOW(),
    JSON_OBJECT('id_registro',NEW.id_registro,'id_detalle',NEW.id_detalle,'fecha_asistencia',NEW.fecha_asistencia,'asistencia',NEW.asistencia));
END $$

DROP TRIGGER IF EXISTS trg_registro_asistencia_au $$
CREATE TRIGGER trg_registro_asistencia_au
AFTER UPDATE ON registro_asistencia
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('registro_asistencia','UPDATE',OLD.id_registro,USER(),NOW(),
    JSON_OBJECT('id_registro',OLD.id_registro,'id_detalle',OLD.id_detalle,'fecha_asistencia',OLD.fecha_asistencia,'asistencia',OLD.asistencia),
    JSON_OBJECT('id_registro',NEW.id_registro,'id_detalle',NEW.id_detalle,'fecha_asistencia',NEW.fecha_asistencia,'asistencia',NEW.asistencia));
END $$

DROP TRIGGER IF EXISTS trg_registro_asistencia_ad $$
CREATE TRIGGER trg_registro_asistencia_ad
AFTER DELETE ON registro_asistencia
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('registro_asistencia','DELETE',OLD.id_registro,USER(),NOW(),
    JSON_OBJECT('id_registro',OLD.id_registro,'id_detalle',OLD.id_detalle,'fecha_asistencia',OLD.fecha_asistencia,'asistencia',OLD.asistencia));
END $$

/* ========== Detalle_registro ========== */
DROP TRIGGER IF EXISTS trg_Detalle_registro_ai $$
CREATE TRIGGER trg_Detalle_registro_ai
AFTER INSERT ON Detalle_registro
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('Detalle_registro','INSERT',NEW.id_detalle_registro,USER(),NOW(),
    JSON_OBJECT('id_detalle_registro',NEW.id_detalle_registro,'id_deporte',NEW.id_deporte,'id_registro',NEW.id_registro,'novedad',NEW.novedad));
END $$

DROP TRIGGER IF EXISTS trg_Detalle_registro_au $$
CREATE TRIGGER trg_Detalle_registro_au
AFTER UPDATE ON Detalle_registro
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('Detalle_registro','UPDATE',OLD.id_detalle_registro,USER(),NOW(),
    JSON_OBJECT('id_detalle_registro',OLD.id_detalle_registro,'id_deporte',OLD.id_deporte,'id_registro',OLD.id_registro,'novedad',OLD.novedad),
    JSON_OBJECT('id_detalle_registro',NEW.id_detalle_registro,'id_deporte',NEW.id_deporte,'id_registro',NEW.id_registro,'novedad',NEW.novedad));
END $$

DROP TRIGGER IF EXISTS trg_Detalle_registro_ad $$
CREATE TRIGGER trg_Detalle_registro_ad
AFTER DELETE ON Detalle_registro
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('Detalle_registro','DELETE',OLD.id_detalle_registro,USER(),NOW(),
    JSON_OBJECT('id_detalle_registro',OLD.id_detalle_registro,'id_deporte',OLD.id_deporte,'id_registro',OLD.id_registro,'novedad',OLD.novedad));
END $$

/* ========== visita_stand_marca (marca VARCHAR) ========== */
DROP TRIGGER IF EXISTS trg_visita_stand_marca_ai $$
CREATE TRIGGER trg_visita_stand_marca_ai
AFTER INSERT ON visita_stand_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('visita_stand_marca','INSERT',NEW.id_visita,USER(),NOW(),
    JSON_OBJECT('id_visita',NEW.id_visita,'id_registro',NEW.id_registro,'marca',NEW.marca,'fecha_visita',NEW.fecha_visita));
END $$

DROP TRIGGER IF EXISTS trg_visita_stand_marca_au $$
CREATE TRIGGER trg_visita_stand_marca_au
AFTER UPDATE ON visita_stand_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('visita_stand_marca','UPDATE',OLD.id_visita,USER(),NOW(),
    JSON_OBJECT('id_visita',OLD.id_visita,'id_registro',OLD.id_registro,'marca',OLD.marca,'fecha_visita',OLD.fecha_visita),
    JSON_OBJECT('id_visita',NEW.id_visita,'id_registro',NEW.id_registro,'marca',NEW.marca,'fecha_visita',NEW.fecha_visita));
END $$

DROP TRIGGER IF EXISTS trg_visita_stand_marca_ad $$
CREATE TRIGGER trg_visita_stand_marca_ad
AFTER DELETE ON visita_stand_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('visita_stand_marca','DELETE',OLD.id_visita,USER(),NOW(),
    JSON_OBJECT('id_visita',OLD.id_visita,'id_registro',OLD.id_registro,'marca',OLD.marca,'fecha_visita',OLD.fecha_visita));
END $$

/* ========== Usuarios ========== */
DROP TRIGGER IF EXISTS trg_Usuarios_ai $$
CREATE TRIGGER trg_Usuarios_ai
AFTER INSERT ON Usuarios
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('Usuarios','INSERT',NEW.id_user,USER(),NOW(),
    JSON_OBJECT('id_user',NEW.id_user,'user',NEW.user,'correo',NEW.correo,'pws',NEW.pws,'rol',NEW.rol,'nombreperfil',NEW.nombreperfil));
END $$

DROP TRIGGER IF EXISTS trg_Usuarios_au $$
CREATE TRIGGER trg_Usuarios_au
AFTER UPDATE ON Usuarios
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('Usuarios','UPDATE',OLD.id_user,USER(),NOW(),
    JSON_OBJECT('id_user',OLD.id_user,'user',OLD.user,'correo',OLD.correo,'pws',OLD.pws,'rol',OLD.rol,'nombreperfil',OLD.nombreperfil),
    JSON_OBJECT('id_user',NEW.id_user,'user',NEW.user,'correo',NEW.correo,'pws',NEW.pws,'rol',NEW.rol,'nombreperfil',NEW.nombreperfil));
END $$

DROP TRIGGER IF EXISTS trg_Usuarios_ad $$
CREATE TRIGGER trg_Usuarios_ad
AFTER DELETE ON Usuarios
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('Usuarios','DELETE',OLD.id_user,USER(),NOW(),
    JSON_OBJECT('id_user',OLD.id_user,'user',OLD.user,'correo',OLD.correo,'pws',OLD.pws,'rol',OLD.rol,'nombreperfil',OLD.nombreperfil));
END $$

/* ========== unidad (PK: nombre) ========== */
DROP TRIGGER IF EXISTS trg_unidad_ai $$
CREATE TRIGGER trg_unidad_ai
AFTER INSERT ON unidad
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('unidad','INSERT',NEW.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',NEW.nombre));
END $$

DROP TRIGGER IF EXISTS trg_unidad_au $$
CREATE TRIGGER trg_unidad_au
AFTER UPDATE ON unidad
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('unidad','UPDATE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre),
    JSON_OBJECT('nombre',NEW.nombre));
END $$

DROP TRIGGER IF EXISTS trg_unidad_ad $$
CREATE TRIGGER trg_unidad_ad
AFTER DELETE ON unidad
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('unidad','DELETE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre));
END $$

/* ========== submarca (PK: nombre) ========== */
DROP TRIGGER IF EXISTS trg_submarca_ai $$
CREATE TRIGGER trg_submarca_ai
AFTER INSERT ON submarca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('submarca','INSERT',NEW.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',NEW.nombre,'marca',NEW.marca,'unidad',NEW.unidad));
END $$

DROP TRIGGER IF EXISTS trg_submarca_au $$
CREATE TRIGGER trg_submarca_au
AFTER UPDATE ON submarca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('submarca','UPDATE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre,'marca',OLD.marca,'unidad',OLD.unidad),
    JSON_OBJECT('nombre',NEW.nombre,'marca',NEW.marca,'unidad',NEW.unidad));
END $$

DROP TRIGGER IF EXISTS trg_submarca_ad $$
CREATE TRIGGER trg_submarca_ad
AFTER DELETE ON submarca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('submarca','DELETE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre,'marca',OLD.marca,'unidad',OLD.unidad));
END $$

/* ========== user_marca (submarca VARCHAR) ========== */
DROP TRIGGER IF EXISTS trg_user_marca_ai $$
CREATE TRIGGER trg_user_marca_ai
AFTER INSERT ON user_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('user_marca','INSERT',NEW.id_usermarca,USER(),NOW(),
    JSON_OBJECT('id_usermarca',NEW.id_usermarca,'id_user',NEW.id_user,'submarca',NEW.submarca,'activo',NEW.activo));
END $$

DROP TRIGGER IF EXISTS trg_user_marca_au $$
CREATE TRIGGER trg_user_marca_au
AFTER UPDATE ON user_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('user_marca','UPDATE',OLD.id_usermarca,USER(),NOW(),
    JSON_OBJECT('id_usermarca',OLD.id_usermarca,'id_user',OLD.id_user,'submarca',OLD.submarca,'activo',OLD.activo),
    JSON_OBJECT('id_usermarca',NEW.id_usermarca,'id_user',NEW.id_user,'submarca',NEW.submarca,'activo',NEW.activo));
END $$

DROP TRIGGER IF EXISTS trg_user_marca_ad $$
CREATE TRIGGER trg_user_marca_ad
AFTER DELETE ON user_marca
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('user_marca','DELETE',OLD.id_usermarca,USER(),NOW(),
    JSON_OBJECT('id_usermarca',OLD.id_usermarca,'id_user',OLD.id_user,'submarca',OLD.submarca,'activo',OLD.activo));
END $$

/* ========== Orden_compra (sin metodo_pago) ========== */
DROP TRIGGER IF EXISTS trg_Orden_compra_ai $$
CREATE TRIGGER trg_Orden_compra_ai
AFTER INSERT ON Orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('Orden_compra','INSERT',NEW.id_oc,USER(),NOW(),
    JSON_OBJECT('id_oc',NEW.id_oc,'fecha',NEW.fecha,'nit',NEW.nit,'ejecutivo',NEW.ejecutivo,
                'Valor_total_oc',NEW.Valor_total_oc,'Valor_total_iva',NEW.Valor_total_iva,
                'comprador',NEW.comprador,'Moneda',NEW.Moneda,'TRM',NEW.TRM));
END $$

DROP TRIGGER IF EXISTS trg_Orden_compra_au $$
CREATE TRIGGER trg_Orden_compra_au
AFTER UPDATE ON Orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('Orden_compra','UPDATE',OLD.id_oc,USER(),NOW(),
    JSON_OBJECT('id_oc',OLD.id_oc,'fecha',OLD.fecha,'nit',OLD.nit,'ejecutivo',OLD.ejecutivo,
                'Valor_total_oc',OLD.Valor_total_oc,'Valor_total_iva',OLD.Valor_total_iva,
                'comprador',OLD.comprador,'Moneda',OLD.Moneda,'TRM',OLD.TRM),
    JSON_OBJECT('id_oc',NEW.id_oc,'fecha',NEW.fecha,'nit',NEW.nit,'ejecutivo',NEW.ejecutivo,
                'Valor_total_oc',NEW.Valor_total_oc,'Valor_total_iva',NEW.Valor_total_iva,
                'comprador',NEW.comprador,'Moneda',NEW.Moneda,'TRM',NEW.TRM));
END $$

DROP TRIGGER IF EXISTS trg_Orden_compra_ad $$
CREATE TRIGGER trg_Orden_compra_ad
AFTER DELETE ON Orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('Orden_compra','DELETE',OLD.id_oc,USER(),NOW(),
    JSON_OBJECT('id_oc',OLD.id_oc,'fecha',OLD.fecha,'nit',OLD.nit,'ejecutivo',OLD.ejecutivo,
                'Valor_total_oc',OLD.Valor_total_oc,'Valor_total_iva',OLD.Valor_total_iva,
                'comprador',OLD.comprador,'Moneda',OLD.Moneda,'TRM',OLD.TRM));
END $$

/* ========== producto (con cantidad y submarca VARCHAR) ========== */
DROP TRIGGER IF EXISTS trg_producto_ai $$
CREATE TRIGGER trg_producto_ai
AFTER INSERT ON producto
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('producto','INSERT',NEW.sku,USER(),NOW(),
    JSON_OBJECT('sku',NEW.sku,'nombre',NEW.nombre,'valor_unitario',NEW.valor_unitario,'cantidad',NEW.cantidad,'submarca',NEW.submarca));
END $$

DROP TRIGGER IF EXISTS trg_producto_au $$
CREATE TRIGGER trg_producto_au
AFTER UPDATE ON producto
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('producto','UPDATE',OLD.sku,USER(),NOW(),
    JSON_OBJECT('sku',OLD.sku,'nombre',OLD.nombre,'valor_unitario',OLD.valor_unitario,'cantidad',OLD.cantidad,'submarca',OLD.submarca),
    JSON_OBJECT('sku',NEW.sku,'nombre',NEW.nombre,'valor_unitario',NEW.valor_unitario,'cantidad',NEW.cantidad,'submarca',NEW.submarca));
END $$

DROP TRIGGER IF EXISTS trg_producto_ad $$
CREATE TRIGGER trg_producto_ad
AFTER DELETE ON producto
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('producto','DELETE',OLD.sku,USER(),NOW(),
    JSON_OBJECT('sku',OLD.sku,'nombre',OLD.nombre,'valor_unitario',OLD.valor_unitario,'cantidad',OLD.cantidad,'submarca',OLD.submarca));
END $$

/* ========== estandarizacion ========== */
DROP TRIGGER IF EXISTS trg_estandarizacion_ai $$
CREATE TRIGGER trg_estandarizacion_ai
AFTER INSERT ON estandarizacion
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('estandarizacion','INSERT',NEW.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',NEW.nombre,'valor',NEW.valor,'fecha_visita',NEW.fecha_visita));
END $$

DROP TRIGGER IF EXISTS trg_estandarizacion_au $$
CREATE TRIGGER trg_estandarizacion_au
AFTER UPDATE ON estandarizacion
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('estandarizacion','UPDATE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre,'valor',OLD.valor,'fecha_visita',OLD.fecha_visita),
    JSON_OBJECT('nombre',NEW.nombre,'valor',NEW.valor,'fecha_visita',NEW.fecha_visita));
END $$

DROP TRIGGER IF EXISTS trg_estandarizacion_ad $$
CREATE TRIGGER trg_estandarizacion_ad
AFTER DELETE ON estandarizacion
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('estandarizacion','DELETE',OLD.nombre,USER(),NOW(),
    JSON_OBJECT('nombre',OLD.nombre,'valor',OLD.valor,'fecha_visita',OLD.fecha_visita));
END $$

/* ========== detalle_oc (con cantidad) ========== */
DROP TRIGGER IF EXISTS trg_detalle_oc_ai $$
CREATE TRIGGER trg_detalle_oc_ai
AFTER INSERT ON detalle_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('detalle_oc','INSERT',NEW.detalle_oc_id,USER(),NOW(),
    JSON_OBJECT('detalle_oc_id',NEW.detalle_oc_id,'id_oc',NEW.id_oc,'sku',NEW.sku,'cantidad',NEW.cantidad,'Total_producto',NEW.Total_producto,'iva',NEW.iva));
END $$

DROP TRIGGER IF EXISTS trg_detalle_oc_au $$
CREATE TRIGGER trg_detalle_oc_au
AFTER UPDATE ON detalle_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('detalle_oc','UPDATE',OLD.detalle_oc_id,USER(),NOW(),
    JSON_OBJECT('detalle_oc_id',OLD.detalle_oc_id,'id_oc',OLD.id_oc,'sku',OLD.sku,'cantidad',OLD.cantidad,'Total_producto',OLD.Total_producto,'iva',OLD.iva),
    JSON_OBJECT('detalle_oc_id',NEW.detalle_oc_id,'id_oc',NEW.id_oc,'sku',NEW.sku,'cantidad',NEW.cantidad,'Total_producto',NEW.Total_producto,'iva',NEW.iva));
END $$

DROP TRIGGER IF EXISTS trg_detalle_oc_ad $$
CREATE TRIGGER trg_detalle_oc_ad
AFTER DELETE ON detalle_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('detalle_oc','DELETE',OLD.detalle_oc_id,USER(),NOW(),
    JSON_OBJECT('detalle_oc_id',OLD.detalle_oc_id,'id_oc',OLD.id_oc,'sku',OLD.sku,'cantidad',OLD.cantidad,'Total_producto',OLD.Total_producto,'iva',OLD.iva));
END $$

/* ========== pago_orden_compra ========== */
DROP TRIGGER IF EXISTS trg_pago_orden_compra_ai $$
CREATE TRIGGER trg_pago_orden_compra_ai
AFTER INSERT ON pago_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('pago_orden_compra','INSERT',NEW.id_pago,USER(),NOW(),
    JSON_OBJECT('id_pago',NEW.id_pago,'id_oc',NEW.id_oc,'tipo_pago',NEW.tipo_pago,'monto',NEW.monto,'fecha_pago',NEW.fecha_pago));
END $$

DROP TRIGGER IF EXISTS trg_pago_orden_compra_au $$
CREATE TRIGGER trg_pago_orden_compra_au
AFTER UPDATE ON pago_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('pago_orden_compra','UPDATE',OLD.id_pago,USER(),NOW(),
    JSON_OBJECT('id_pago',OLD.id_pago,'id_oc',OLD.id_oc,'tipo_pago',OLD.tipo_pago,'monto',OLD.monto,'fecha_pago',OLD.fecha_pago),
    JSON_OBJECT('id_pago',NEW.id_pago,'id_oc',NEW.id_oc,'tipo_pago',NEW.tipo_pago,'monto',NEW.monto,'fecha_pago',NEW.fecha_pago));
END $$

DROP TRIGGER IF EXISTS trg_pago_orden_compra_ad $$
CREATE TRIGGER trg_pago_orden_compra_ad
AFTER DELETE ON pago_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('pago_orden_compra','DELETE',OLD.id_pago,USER(),NOW(),
    JSON_OBJECT('id_pago',OLD.id_pago,'id_oc',OLD.id_oc,'tipo_pago',OLD.tipo_pago,'monto',OLD.monto,'fecha_pago',OLD.fecha_pago));
END $$

/* ========== aprobacion_orden_compra ========== */
DROP TRIGGER IF EXISTS trg_aprobacion_orden_compra_ai $$
CREATE TRIGGER trg_aprobacion_orden_compra_ai
AFTER INSERT ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('aprobacion_orden_compra','INSERT',NEW.id_aprobacion,USER(),NOW(),
    JSON_OBJECT('id_aprobacion',NEW.id_aprobacion,'id_oc',NEW.id_oc,'estado',NEW.estado,'aprobado_por',NEW.aprobado_por,'fecha_aprobacion',NEW.fecha_aprobacion));
END $$

DROP TRIGGER IF EXISTS trg_aprobacion_orden_compra_au $$
CREATE TRIGGER trg_aprobacion_orden_compra_au
AFTER UPDATE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('aprobacion_orden_compra','UPDATE',OLD.id_aprobacion,USER(),NOW(),
    JSON_OBJECT('id_aprobacion',OLD.id_aprobacion,'id_oc',OLD.id_oc,'estado',OLD.estado,'aprobado_por',OLD.aprobado_por,'fecha_aprobacion',OLD.fecha_aprobacion),
    JSON_OBJECT('id_aprobacion',NEW.id_aprobacion,'id_oc',NEW.id_oc,'estado',NEW.estado,'aprobado_por',NEW.aprobado_por,'fecha_aprobacion',NEW.fecha_aprobacion));
END $$

DROP TRIGGER IF EXISTS trg_aprobacion_orden_compra_ad $$
CREATE TRIGGER trg_aprobacion_orden_compra_ad
AFTER DELETE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('aprobacion_orden_compra','DELETE',OLD.id_aprobacion,USER(),NOW(),
    JSON_OBJECT('id_aprobacion',OLD.id_aprobacion,'id_oc',OLD.id_oc,'estado',OLD.estado,'aprobado_por',OLD.aprobado_por,'fecha_aprobacion',OLD.fecha_aprobacion));
END $$

/* ========== observacion_aprobacion_oc ========== */
DROP TRIGGER IF EXISTS trg_observacion_aprobacion_oc_ai $$
CREATE TRIGGER trg_observacion_aprobacion_oc_ai
AFTER INSERT ON observacion_aprobacion_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('observacion_aprobacion_oc','INSERT',NEW.id_observacion,USER(),NOW(),
    JSON_OBJECT('id_observacion',NEW.id_observacion,'id_oc',NEW.id_oc,'origen',NEW.origen,'usuario',NEW.usuario,'comentario',NEW.comentario,'fecha_observacion',NEW.fecha_observacion));
END $$

DROP TRIGGER IF EXISTS trg_observacion_aprobacion_oc_au $$
CREATE TRIGGER trg_observacion_aprobacion_oc_au
AFTER UPDATE ON observacion_aprobacion_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('observacion_aprobacion_oc','UPDATE',OLD.id_observacion,USER(),NOW(),
    JSON_OBJECT('id_observacion',OLD.id_observacion,'id_oc',OLD.id_oc,'origen',OLD.origen,'usuario',OLD.usuario,'comentario',OLD.comentario,'fecha_observacion',OLD.fecha_observacion),
    JSON_OBJECT('id_observacion',NEW.id_observacion,'id_oc',NEW.id_oc,'origen',NEW.origen,'usuario',NEW.usuario,'comentario',NEW.comentario,'fecha_observacion',NEW.fecha_observacion));
END $$

DROP TRIGGER IF EXISTS trg_observacion_aprobacion_oc_ad $$
CREATE TRIGGER trg_observacion_aprobacion_oc_ad
AFTER DELETE ON observacion_aprobacion_oc
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('observacion_aprobacion_oc','DELETE',OLD.id_observacion,USER(),NOW(),
    JSON_OBJECT('id_observacion',OLD.id_observacion,'id_oc',OLD.id_oc,'origen',OLD.origen,'usuario',OLD.usuario,'comentario',OLD.comentario,'fecha_observacion',OLD.fecha_observacion));
END $$

/* ========== boletas ========== */
DROP TRIGGER IF EXISTS trg_boletas_ai $$
CREATE TRIGGER trg_boletas_ai
AFTER INSERT ON boletas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_new)
  VALUES('boletas','INSERT',NEW.id_boleta,USER(),NOW(),
    JSON_OBJECT('id_boleta',NEW.id_boleta,'id_oc',NEW.id_oc,'consecutivo',NEW.consecutivo,'numero_reimpresiones',NEW.numero_reimpresiones,'fecha_emision',NEW.fecha_emision));
END $$

DROP TRIGGER IF EXISTS trg_boletas_au $$
CREATE TRIGGER trg_boletas_au
AFTER UPDATE ON boletas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant,datos_new)
  VALUES('boletas','UPDATE',OLD.id_boleta,USER(),NOW(),
    JSON_OBJECT('id_boleta',OLD.id_boleta,'id_oc',OLD.id_oc,'consecutivo',OLD.consecutivo,'numero_reimpresiones',OLD.numero_reimpresiones,'fecha_emision',OLD.fecha_emision),
    JSON_OBJECT('id_boleta',NEW.id_boleta,'id_oc',NEW.id_oc,'consecutivo',NEW.consecutivo,'numero_reimpresiones',NEW.numero_reimpresiones,'fecha_emision',NEW.fecha_emision));
END $$

DROP TRIGGER IF EXISTS trg_boletas_ad $$
CREATE TRIGGER trg_boletas_ad
AFTER DELETE ON boletas
FOR EACH ROW
BEGIN
  INSERT INTO audit_log(tabla,accion,id_registro,usuario,fecha,datos_ant)
  VALUES('boletas','DELETE',OLD.id_boleta,USER(),NOW(),
    JSON_OBJECT('id_boleta',OLD.id_boleta,'id_oc',OLD.id_oc,'consecutivo',OLD.consecutivo,'numero_reimpresiones',OLD.numero_reimpresiones,'fecha_emision',OLD.fecha_emision));
END $$

DELIMITER ;

-- TRIGERS ANTERIORES
-- ==============================
--  Login Log
-- ==============================
CREATE TABLE IF NOT EXISTS login_log (
  id_log       INT AUTO_INCREMENT PRIMARY KEY,
  id_user      INT NULL,
  username     VARCHAR(100) NULL,
  accion       ENUM('login_ok','login_fail','logout') NOT NULL,
  ip_address   VARCHAR(45) NULL,
  user_agent   VARCHAR(255) NULL,
  fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  detalle      TEXT NULL,
  FOREIGN KEY (id_user) REFERENCES Usuarios(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;


DELIMITER $$

-- INSERT: acumula cuando se inserta una aprobación en 'aprobado'
DROP TRIGGER IF EXISTS trg_aprob_oc_ai$$
CREATE TRIGGER trg_aprob_oc_ai
AFTER INSERT ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  DECLARE v_prev INT DEFAULT 0;
  DECLARE v_nit VARCHAR(50);
  DECLARE v_contado DECIMAL(20,2) DEFAULT 0;
  DECLARE v_credito DECIMAL(20,2) DEFAULT 0;

  IF LOWER(NEW.estado) = 'aprobado' THEN
    -- evitar doble acumulación si ya había otra aprobación aprobada
    SELECT COUNT(*) INTO v_prev
    FROM aprobacion_orden_compra
    WHERE id_oc = NEW.id_oc AND LOWER(estado)='aprobado'
          AND id_aprobacion <> NEW.id_aprobacion;

    IF v_prev = 0 THEN
      SELECT oc.nit INTO v_nit
      FROM orden_compra oc
      WHERE oc.id_oc = NEW.id_oc
      LIMIT 1;

      SELECT
        COALESCE(SUM(CASE WHEN tipo_pago='contado' THEN monto END),0),
        COALESCE(SUM(CASE WHEN tipo_pago='credito' THEN monto END),0)
      INTO v_contado, v_credito
      FROM pago_orden_compra
      WHERE id_oc = NEW.id_oc;

      IF v_nit IS NOT NULL THEN
        UPDATE clientes
           SET monto_decontado_acumulado = monto_decontado_acumulado + v_contado,
               monto_credito_acumulado   = monto_credito_acumulado   + v_credito
         WHERE nit = v_nit;
      END IF;
    END IF;
  END IF;
END$$

-- UPDATE: acumula cuando cambia a 'aprobado'
DROP TRIGGER IF EXISTS trg_aprob_oc_au$$
CREATE TRIGGER trg_aprob_oc_au
AFTER UPDATE ON aprobacion_orden_compra
FOR EACH ROW
BEGIN
  DECLARE v_nit VARCHAR(50);
  DECLARE v_contado DECIMAL(20,2) DEFAULT 0;
  DECLARE v_credito DECIMAL(20,2) DEFAULT 0;

  IF LOWER(OLD.estado) <> 'aprobado' AND LOWER(NEW.estado) = 'aprobado' THEN
    SELECT oc.nit INTO v_nit
    FROM orden_compra oc
    WHERE oc.id_oc = NEW.id_oc
    LIMIT 1;

    SELECT
      COALESCE(SUM(CASE WHEN tipo_pago='contado' THEN monto END),0),
      COALESCE(SUM(CASE WHEN tipo_pago='credito' THEN monto END),0)
    INTO v_contado, v_credito
    FROM pago_orden_compra
    WHERE id_oc = NEW.id_oc;

    IF v_nit IS NOT NULL THEN
      UPDATE clientes
         SET monto_decontado_acumulado = monto_decontado_acumulado + v_contado,
             monto_credito_acumulado   = monto_credito_acumulado   + v_credito
       WHERE nit = v_nit;
    END IF;
  END IF;
END$$

DELIMITER ;


