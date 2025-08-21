-- INVENTARIO: Kardex de movimientos
CREATE TABLE IF NOT EXISTS inventario_movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_inventario INT NOT NULL,
  fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  origen ENUM('ingreso_mp','produccion','venta','ajuste') NOT NULL,
  referencia_id INT NULL,
  delta_kg DECIMAL(10,2) NOT NULL,
  nota VARCHAR(200) NULL,
  FOREIGN KEY (id_inventario) REFERENCES inventario(id) ON DELETE CASCADE
);

-- Evitar duplicados por (tipo, nombre, presentacion)
ALTER TABLE inventario
  ADD UNIQUE KEY uniq_tipo_nombre_presentacion (tipo_producto, nombre, presentacion);

-- Ventas detalle: permitir trabajar por id de inventario
ALTER TABLE ventas_detalle
  ADD COLUMN IF NOT EXISTS id_inventario INT NULL AFTER id_venta;

ALTER TABLE ventas_detalle
  ADD CONSTRAINT IF NOT EXISTS fk_vd_inventario FOREIGN KEY (id_inventario) REFERENCES inventario(id) ON DELETE SET NULL;

-- Opcional: descripción en servicios si tu formulario la usa
ALTER TABLE servicios
  ADD COLUMN IF NOT EXISTS descripcion TEXT NULL AFTER nombre;
