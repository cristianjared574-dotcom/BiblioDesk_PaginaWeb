<?php
require __DIR__ . '/_acceso.php';
require __DIR__ . '/_datos_prestamos.php';

$pagina = 'reportes.php';
$titulo = 'Reportes';
$descripcion = 'Consulta préstamos por fecha de entrega y exporta el resultado.';
$str = "SELECT CURDATE() AS HOY, DATE_FORMAT(CURDATE(), '%Y-%m-01') AS INICIO_MES";
$fechas = bd_fila($conexion, $str);
$desde = isset($_GET['desde']) ? bd_texto($_GET, 'desde') : $fechas['INICIO_MES'];
$hasta = isset($_GET['hasta']) ? bd_texto($_GET, 'hasta') : $fechas['HOY'];
$filtros = ['todos' => 'Todos', 'curso' => 'En curso', 'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos'];
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : 'todos';
$error = '';

function bd_fecha_valida(string $fecha): bool {
    $fechaConvertida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    return $fechaConvertida !== false && $fechaConvertida->format('Y-m-d') === $fecha;
}

if (!bd_fecha_valida($desde) || !bd_fecha_valida($hasta) || $desde > $hasta) {
    $error = 'Selecciona un intervalo válido. La fecha inicial debe ser anterior o igual a la final.';
} else {
    $str = $strPrestamos . $condicionesEstado[$estado] . "
        AND p.FECHA_INICIO >= ? AND p.FECHA_INICIO < DATE_ADD(?, INTERVAL 1 DAY)
        ORDER BY p.FECHA_INICIO DESC, p.ID_PRESTAMO DESC";
    $resultado = bd_consulta($conexion, $str, 'ss', $desde, $hasta);

    if (($_GET['accion'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="prestamos-bibliodesk.csv"');
        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, array_values($columnas), ',', '"', '');
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $valores = [];
            foreach (array_keys($columnas) as $campo) {
                $valor = (string) ($campo === 'ESTADO' ? $estadoEtiquetas[$fila[$campo]] : $fila[$campo]);
                // Evita que la hoja de cálculo interprete como fórmula un dato del catálogo.
                $valores[] = preg_match('/^[\s\p{Cc}]*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]|^[\t\r\n]/u', $valor) ? "'" . $valor : $valor;
            }
            fputcsv($salida, $valores, ',', '"', '');
        }
        fclose($salida);
        exit;
    }
}
require __DIR__ . '/_encabezado.php';
?>
<form method="get" class="panel-filtro mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md">
            <label class="form-label" for="desde">Desde *</label>
            <input class="form-control" type="date" id="desde" name="desde" value="<?= bd_e($desde) ?>" required>
        </div>
        <div class="col-md">
            <label class="form-label" for="hasta">Hasta *</label>
            <input class="form-control" type="date" id="hasta" name="hasta" value="<?= bd_e($hasta) ?>" required>
        </div>
        <div class="col-md">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado">
                <?php foreach ($filtros as $valor => $etiqueta): ?>
                    <option value="<?= bd_e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-xl-auto d-flex flex-wrap gap-2">
            <button class="btn btn-guinda" type="submit">Consultar</button>
            <button class="btn btn-crema" type="submit" name="accion" value="csv">Exportar CSV</button>
        </div>
    </div>
</form>
<?php if (isset($resultado)): ?>
    <p><?= mysqli_num_rows($resultado) ?> registros en el periodo seleccionado.</p>
    <?php require __DIR__ . '/_listado_circulacion.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
