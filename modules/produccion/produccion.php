<?php
require_once '../../includes/conexion.php';

// Helper para escapar HTML
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ===============================
// Cargar productos procesados existentes (para el selector)
// ===============================
$prods_stmt = $conn->prepare("
    SELECT id, nombre, presentacion
    FROM inventario
    WHERE tipo_producto='procesado'
    ORDER BY nombre ASC, COALESCE(presentacion,'') ASC
");
$prods_stmt->execute();
$prods_res = $prods_stmt->get_result();
$productos_existentes = [];
while ($r = $prods_res->fetch_assoc()) {
    $pres = ($r['presentacion'] === null || $r['presentacion'] === '') ? 'Sin presentación' : $r['presentacion'];
    $productos_existentes[] = [
        'id'    => (int)$r['id'],
        'label' => $r['nombre'].' — '.$pres
    ];
}

// ===============================
// Procesar formulario
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia_prima_id = intval($_POST['materia_prima_id'] ?? 0);
    $cantidad_usada   = (float)($_POST['cantidad_usada'] ?? 0);
    $desperdicio      = (float)($_POST['desperdicio'] ?? 0);
    $productos        = $_POST['productos'] ?? [];

    if ($materia_prima_id <= 0) {
        die("<p style='color:red;'>Error: Debes seleccionar una materia prima.</p>");
    }
    if ($cantidad_usada <= 0) {
        die("<p style='color:red;'>Error: La cantidad usada debe ser mayor a 0.</p>");
    }

    // 1) Validar stock disponible (parametrizado)
    $stmt = $conn->prepare("SELECT cantidad_kg FROM inventario WHERE id = ?");
    $stmt->bind_param("i", $materia_prima_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        die("<p style='color:red;'>Error: Materia prima no encontrada.</p>");
    }
    $stock = (float)$res->fetch_assoc()['cantidad_kg'];
    if ($cantidad_usada > $stock) {
        die("<p style='color:red;'>Error: No hay suficiente stock para usar ".h($cantidad_usada)." kg (stock actual: ".h($stock)." kg).</p>");
    }

    // Iniciar transacción por consistencia
    $conn->begin_transaction();
    try {
        // 2) Registrar encabezado de producción
        $stmt = $conn->prepare("INSERT INTO produccion (materia_prima_id, cantidad_usada_kg) VALUES (?, ?)");
        $stmt->bind_param("id", $materia_prima_id, $cantidad_usada);
        $stmt->execute();
        $produccion_id = $stmt->insert_id;

        // 3) Descontar materia prima del inventario (parametrizado)
        $stmt = $conn->prepare("UPDATE inventario SET cantidad_kg = cantidad_kg - ? WHERE id = ?");
        $stmt->bind_param("di", $cantidad_usada, $materia_prima_id);
        $stmt->execute();

        // 4) Guardar desperdicio si existe
        if ($desperdicio > 0) {
            $stmt = $conn->prepare("
                INSERT INTO desperdicios (producto, cantidad_kg)
                VALUES ((SELECT nombre FROM inventario WHERE id = ?), ?)
            ");
            $stmt->bind_param("id", $materia_prima_id, $desperdicio);
            $stmt->execute();
        }

        // 5) Sumar productos procesados EXISTENTES (NO crear)
        if (!is_array($productos)) $productos = [];
        foreach ($productos as $p) {
            $producto_id = isset($p['id']) ? (int)$p['id'] : 0;
            $cantidad_kg = (float)($p['cantidad_kg'] ?? 0);

            if ($producto_id <= 0 || $cantidad_kg <= 0) {
                throw new Exception("Selecciona un producto procesado válido y una cantidad > 0.");
            }

            // Traer nombre/presentación del inventario para el detalle (consistente)
            $stmt = $conn->prepare("SELECT nombre, presentacion FROM inventario WHERE id=? AND tipo_producto='procesado' LIMIT 1");
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $prod = $stmt->get_result()->fetch_assoc();
            if (!$prod) {
                throw new Exception("El producto procesado seleccionado no existe.");
            }
            $nombre = $prod['nombre'];
            $presentacion = $prod['presentacion'];

            // 5.1) Guardar detalle de producción
            $stmt = $conn->prepare("
                INSERT INTO produccion_detalle (id_produccion, producto_generado, tipo_producto, presentacion, cantidad_kg)
                VALUES (?, ?, 'procesado', ?, ?)
            ");
            $stmt->bind_param("issd", $produccion_id, $nombre, $presentacion, $cantidad_kg);
            $stmt->execute();

            // 5.2) Sumar stock al producto existente
            $stmt = $conn->prepare("UPDATE inventario SET cantidad_kg = cantidad_kg + ? WHERE id = ?");
            $stmt->bind_param("di", $cantidad_kg, $producto_id);
            $stmt->execute();
        }

        $conn->commit();
        echo "<p style='color:green;'>✅ Producción registrada correctamente.</p>";

    } catch (Throwable $e) {
        $conn->rollback();
        echo "<p style='color:red;'>❌ Error al registrar la producción: ".h($e->getMessage())."</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Producción</title>
    <link rel="stylesheet" href="../../assets/css/produccion.css">

    <!-- jQuery y Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>
<h2>Registro de Producción</h2>

<form method="POST">
    <label>Materia Prima:</label>
    <select name="materia_prima_id" id="materiaPrimaSelect" required>
        <option value="">Seleccione...</option>
        <?php
        // Traemos también la presentación y mostramos etiqueta clara: Nombre — Presentación (stock)
        $sql = "
            SELECT id, nombre, presentacion, cantidad_kg
            FROM inventario
            WHERE tipo_producto='materia_prima' AND cantidad_kg > 0
            ORDER BY nombre ASC,
                     CASE WHEN presentacion IS NULL OR presentacion='' THEN 0 ELSE 1 END,
                     presentacion ASC
        ";
        $materias = $conn->query($sql);
        while ($m = $materias->fetch_assoc()) {
            $pres = ($m['presentacion'] === null || $m['presentacion'] === '') ? 'Sin presentación' : $m['presentacion'];
            $etiqueta = sprintf('%s — %s (%0.2f kg disponibles)', $m['nombre'], $pres, (float)$m['cantidad_kg']);
            echo '<option value="'.(int)$m['id'].'">'.h($etiqueta).'</option>';
        }
        ?>
    </select>

    <label>Cantidad usada (kg):</label>
    <input type="number" step="0.01" name="cantidad_usada" required>

    <label>Desperdicio (kg):</label>
    <input type="number" step="0.01" name="desperdicio" value="0">

    <h3>Productos procesados (existentes)</h3>
    <div id="productos-container">
        <div class="producto-item">
            <select class="select-procesado" name="productos[0][id]" style="width:100%;" required>
                <option value="">Buscar producto procesado...</option>
                <?php foreach ($productos_existentes as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= h($p['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" step="0.01" name="productos[0][cantidad_kg]" placeholder="Cantidad (kg)" required>
        </div>
    </div>
    <button type="button" id="add-producto">+ Agregar producto</button>
    <br><br>
    <button type="submit">Guardar Producción</button>
</form>

<script>
$(document).ready(function() {
    // Select2 en Materia Prima
    $('#materiaPrimaSelect').select2({
        placeholder: "Buscar materia prima...",
        allowClear: true
    });

    // Inicializar Select2 en los select de productos procesados
    function initSelect2(scope) {
        scope.find('.select-procesado').select2({
            placeholder: "Buscar producto procesado...",
            allowClear: true
        });
    }
    initSelect2($(document));

    // Agregar más filas de productos existentes
    let index = 1;
    $("#add-producto").click(function() {
        const opciones = `<?php foreach ($productos_existentes as $p){ echo '<option value="'.(int)$p['id'].'">'.h($p['label']).'</option>'; } ?>`;
        const html = `
        <div class="producto-item" style="margin-top:10px;">
            <select class="select-procesado" name="productos[${index}][id]" style="width:100%;" required>
                <option value="">Buscar producto procesado...</option>
                ${opciones}
            </select>
            <input type="number" step="0.01" name="productos[${index}][cantidad_kg]" placeholder="Cantidad (kg)" required>
        </div>`;
        $("#productos-container").append(html);
        initSelect2($("#productos-container .producto-item").last());
        index++;
    });
});
</script>
</body>
</html>
