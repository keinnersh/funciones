<?php
require_once '../../includes/conexion.php';

// Filtros
$filtro_fecha = $_GET['fecha'] ?? '';
$filtro_mes = $_GET['mes'] ?? '';
$filtro_anio = $_GET['anio'] ?? '';
$filtro_materia = $_GET['materia_prima'] ?? '';

// Consulta base
$sql = "SELECT p.id, p.fecha, p.hora, i.nombre AS materia_prima, p.cantidad_usada_kg,
        (SELECT SUM(d.cantidad_kg) FROM produccion_detalle d WHERE d.id_produccion = p.id) AS total_procesado,
        (SELECT SUM(d.desperdicio_kg) FROM produccion_detalle d WHERE d.id_produccion = p.id) AS total_desperdicio
        FROM produccion p
        LEFT JOIN inventario i ON p.materia_prima_id = i.id
        WHERE 1=1";

// Aplicar filtros
if (!empty($filtro_fecha)) {
    $sql .= " AND p.fecha = '$filtro_fecha'";
}
if (!empty($filtro_mes)) {
    $sql .= " AND MONTH(p.fecha) = '$filtro_mes'";
}
if (!empty($filtro_anio)) {
    $sql .= " AND YEAR(p.fecha) = '$filtro_anio'";
}
if (!empty($filtro_materia)) {
    $sql .= " AND i.nombre LIKE '%$filtro_materia%'";
}

$sql .= " ORDER BY p.fecha DESC, p.hora DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Producción</title>
    <link rel="stylesheet" href="../../assets/css/produccion_listado.css">
</head>
<body>

<h2>Listado de Producción</h2>

<!-- Filtros -->
<form method="GET" style="margin-bottom:20px;">
    <label>Fecha:</label>
    <input type="date" name="fecha" value="<?= htmlspecialchars($filtro_fecha) ?>">

    <label>Mes:</label>
    <input type="number" name="mes" min="1" max="12" value="<?= htmlspecialchars($filtro_mes) ?>">

    <label>Año:</label>
    <input type="number" name="anio" min="2000" max="2100" value="<?= htmlspecialchars($filtro_anio) ?>">

    <label>Materia prima:</label>
    <input type="text" name="materia_prima" value="<?= htmlspecialchars($filtro_materia) ?>">

    <button type="submit">Filtrar</button>
    <a href="index.php">Limpiar</a>
</form>

<!-- Botón para nueva producción -->
<a href="produccion.php" style="display:inline-block;margin-bottom:10px;padding:6px 10px;background:green;color:white;text-decoration:none;">Registrar Nueva Producción</a>

<!-- Tabla -->
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Materia Prima</th>
            <th>Cant. Usada (kg)</th>
            <th>Total Procesado (kg)</th>
            <th>Desperdicio (kg)</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['fecha'] ?></td>
                    <td><?= $row['hora'] ?></td>
                    <td><?= $row['materia_prima'] ?></td>
                    <td><?= $row['cantidad_usada_kg'] ?></td>
                    <td><?= $row['total_procesado'] ?? 0 ?></td>
                    <td><?= $row['total_desperdicio'] ?? 0 ?></td>
                    <td>
                        <a href="produccion_editar.php?id=<?= $row['id'] ?>">Editar</a> |
                        <a href="eliminar.php?id=<?= $row['id'] ?>" onclick="return confirm('¿Seguro que quieres eliminar este registro?');">Eliminar</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7">No hay registros de producción.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
