DROP TABLE IF EXISTS envio, historial, version_detalle, solicitud_version, solicitud, cotizacion, tramo, boleto, usuario, sede;
DROP PROCEDURE IF EXISTS sp_resumen;

CREATE TABLE sede (
    id INT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cuenta VARCHAR(40) NOT NULL UNIQUE,
    clave_hash VARCHAR(255) NOT NULL,
    rol ENUM('operador','supervisor','auditor') NOT NULL,
    sede_id INT NOT NULL,
    FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;

CREATE TABLE boleto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(10) NOT NULL UNIQUE,
    sede_id INT NOT NULL,
    FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;

CREATE TABLE tramo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boleto_id INT NOT NULL,
    codigo VARCHAR(10) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    UNIQUE (boleto_id, codigo),
    FOREIGN KEY (boleto_id) REFERENCES boleto(id)
) ENGINE=InnoDB;

CREATE TABLE cotizacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tramo_id INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    vence_en DATETIME NOT NULL,
    FOREIGN KEY (tramo_id) REFERENCES tramo(id)
) ENGINE=InnoDB;

CREATE TABLE solicitud (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boleto_id INT NOT NULL,
    autor_id INT NOT NULL,
    estado ENUM('borrador','revision','devuelta','confirmada') NOT NULL,
    version INT NOT NULL,
    FOREIGN KEY (boleto_id) REFERENCES boleto(id),
    FOREIGN KEY (autor_id) REFERENCES usuario(id)
) ENGINE=InnoDB;

CREATE TABLE solicitud_version (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT NOT NULL,
    numero INT NOT NULL,
    estado ENUM('borrador','revision','devuelta','confirmada') NOT NULL,
    cargo DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    creada_en DATETIME NOT NULL,
    UNIQUE (solicitud_id, numero),
    FOREIGN KEY (solicitud_id) REFERENCES solicitud(id)
) ENGINE=InnoDB;

CREATE TABLE version_detalle (
    id INT AUTO_INCREMENT PRIMARY KEY,
    version_id INT NOT NULL,
    tramo_id INT NOT NULL,
    cotizacion_id INT NOT NULL,
    precio_anterior DECIMAL(10,2) NOT NULL,
    precio_nuevo DECIMAL(10,2) NOT NULL,
    diferencia DECIMAL(10,2) NOT NULL,
    UNIQUE (version_id, tramo_id),
    FOREIGN KEY (version_id) REFERENCES solicitud_version(id) ON DELETE RESTRICT,
    FOREIGN KEY (tramo_id) REFERENCES tramo(id),
    FOREIGN KEY (cotizacion_id) REFERENCES cotizacion(id)
) ENGINE=InnoDB;

-- el detalle no se edita ni cambia de versión
CREATE TRIGGER detalle_sin_cambios BEFORE UPDATE ON version_detalle FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'el detalle de una version no se modifica';

CREATE TABLE historial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT NOT NULL,
    version INT NOT NULL,
    accion VARCHAR(20) NOT NULL,
    usuario_id INT NOT NULL,
    motivo VARCHAR(200) NULL,
    fecha DATETIME NOT NULL,
    FOREIGN KEY (solicitud_id) REFERENCES solicitud(id),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id)
) ENGINE=InnoDB;

CREATE TABLE envio (
    usuario_id INT NOT NULL,
    clave VARCHAR(64) NOT NULL,
    solicitud_id INT NOT NULL,
    huella CHAR(64) NOT NULL,
    comprobante TEXT NOT NULL,
    PRIMARY KEY (usuario_id, clave),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id),
    FOREIGN KEY (solicitud_id) REFERENCES solicitud(id)
) ENGINE=InnoDB;

-- una fila por solicitud, aunque tenga varios tramos
CREATE PROCEDURE sp_resumen(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
    SELECT s.id AS solicitud, b.codigo AS boleto, s.estado, s.version,
           v.creada_en AS fecha, COUNT(d.id) AS tramos,
           GROUP_CONCAT(CONCAT(t.codigo, ':', d.diferencia) ORDER BY t.codigo SEPARATOR ' ') AS diferencias,
           v.cargo, v.total
    FROM solicitud s
    JOIN boleto b ON b.id = s.boleto_id
    JOIN solicitud_version v ON v.solicitud_id = s.id AND v.numero = s.version
    JOIN version_detalle d ON d.version_id = v.id
    JOIN tramo t ON t.id = d.tramo_id
    WHERE b.sede_id = p_sede AND v.creada_en >= p_desde AND v.creada_en < p_hasta + INTERVAL 1 DAY
    GROUP BY s.id, b.codigo, s.estado, s.version, v.creada_en, v.cargo, v.total
    ORDER BY s.id;
