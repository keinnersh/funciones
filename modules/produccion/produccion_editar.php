<?php
require_once '../../includes/conexion.php';

// Obtener ID de la producción
$id = $_GET['id'] ?? null;

if (!$id) {
    die("ID de producción no especificado.");
}

// Obtener datos actuales
$sql = "SELECT * FROM produccion WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    die("Registro no encontrado.");
}

$produccion = $result->fetch_assoc();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia_prima_id = $_POST['materia_prima_id'];
    $cantidad_usada_kg = $_POST['cantidad_usada_kg'];

    $update_sql = "UPDATE produccion SET materia_prima_id = '$materia_prima_id',
                  cantidad_usada_kg = '$cantidad_usada_kg'
                  WHERE id = $id";

    if ($conn->query($update_sql) === TRUE) {
        header("Location: index.php");
        exit;
    } else {
        echo "Error al actualizar: " . $conn->error;
    }
}

// Obtener lista de materias primas
$materias = $conn->query("SELECT id, nombre FROM inventario WHERE tipo_producto = 'materia_prima'");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producción</title>
    <link rel="stylesheet" href="../../assets/css/produccion_editar.css">
</head>
<body>

<h2>Editar Producción</h2>

<form method="POST">
    <label>Materia Prima:</label>
    <select name="materia_prima_id" required>
        <?php while ($m = $materias->fetch_assoc()): ?>
            <option value="<?= $m['id'] ?>" <?= $m['id'] == $produccion['materia_prima_id'] ? 'selected' : '' ?>>
                <?= $m['nombre'] ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Cantidad Usada (kg):</label>
    <input type="number" name="cantidad_usada_kg" step="0.01" value="<?= $produccion['cantidad_usada_kg'] ?>" required>

    <button type="submit">Guardar Cambios</button>
    <a href="index.php">Cancelar</a>
</form>

</body>
</html>
