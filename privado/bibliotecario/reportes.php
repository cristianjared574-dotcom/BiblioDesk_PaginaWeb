<?php
require __DIR__ . '/_acceso.php';
require __DIR__ . '/_datos_prestamos.php';

$pagina = 'reportes.php';
$titulo = 'Reportes';
$descripcion = 'Consulta los préstamos entregados y las devoluciones registradas. Exporta los resultados del periodo seleccionado.';
$str = "SELECT CURDATE() AS HOY, DATE_FORMAT(CURDATE(), '%Y-%m-01') AS INICIO_MES";
$fechas = bd_fila($conexion, $str);
$desde = isset($_GET['desde']) ? bd_texto($_GET, 'desde') : $fechas['INICIO_MES'];
$hasta = isset($_GET['hasta']) ? bd_texto($_GET, 'hasta') : $fechas['HOY'];
$filtros = ['todos' => 'Todos', 'curso' => 'En curso', 'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos'];
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : 'todos';
$porDevolucion = bd_texto($_GET, 'fecha') === 'devolucion';
$fechaReporte = $porDevolucion ? 'p.FECHA_DEVOLUCION_REAL' : 'p.FECHA_INICIO';
$error = '';

if (!bd_fecha_valida($desde) || !bd_fecha_valida($hasta) || $desde > $hasta) {
    $error = 'Selecciona un intervalo válido. La fecha inicial debe ser anterior o igual a la final.';
} else {
    $str = $strPrestamos . $condicionesEstado[$estado] . "
        AND $fechaReporte >= ? AND $fechaReporte < DATE_ADD(?, INTERVAL 1 DAY)
        ORDER BY $fechaReporte DESC, p.ID_PRESTAMO DESC";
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
$rutaDetalle = 'prestamo_detalle.php';
require __DIR__ . '/_panel.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - <?= bd_e($titulo) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style><?= $estilosPanel ?></style>
</head>
<body class="panel-bibliotecario">
<div class="layout-panel">
    <aside class="sidebar-bd">
        <a href="inicio.php" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <img class="logo-bibliotecario" src="../../img/logo-bibliodesk.png" width="1126" height="1088" alt="">
            <span>
                <span class="d-block fw-bold fs-4 titulo-serif text-white">BiblioDesk</span>
                <span class="d-block marca-bibliotecario">UN ESPACIO PARA DESCUBRIR</span>
            </span>
        </a>
        <p class="sidebar-subtitulo"><?= bd_e($rol) ?></p>
        <nav aria-label="Navegación de bibliotecario">
            <ul class="list-unstyled mb-0">
                <?php foreach ($enlacesMenu as $ruta => $texto): ?>
                    <li>
                        <a class="sidebar-link<?= $pagina === $ruta ? ' activo' : '' ?>" href="<?= bd_e($ruta) ?>"
                           <?= $pagina === $ruta ? 'aria-current="page"' : '' ?>><?= bd_e($texto) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <a href="../logout.php?<?= bd_e(http_build_query($regresoLogout)) ?>" class="btn-cerrar-bd">Cerrar sesión</a>
    </aside>
    <div class="contenido-derecho">
        <header class="topbar-crema">
            <span class="small fw-bold"><?= bd_e($titulo) ?></span>
            <span class="topbar-usuario"><?= bd_e($nombre) ?> &middot; bibliotecario</span>
        </header>
        <main class="main-panel">
            <small class="text-uppercase fw-bold etiqueta-biblioteca">BIBLIODESK &middot; BIBLIOTECA</small>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-1">
                <h1 class="mb-0 titulo-serif"><?= bd_e($titulo) ?></h1>
                <?php if (isset($rutaAccion, $textoAccion)): ?>
                    <a href="<?= bd_e($rutaAccion) ?>" class="btn btn-guinda px-3 py-2"><?= bd_e($textoAccion) ?></a>
                <?php endif; ?>
            </div>
            <p class="text-muted mb-4"><?= bd_e($descripcion) ?></p>
            <?php if (!empty($error)): ?>
                <p class="alert alert-danger" role="alert"><?= bd_e($error) ?></p>
            <?php endif; ?>
            <?php if ($aviso !== ''): ?>
                <p class="alert alert-success" role="status"><?= bd_e($aviso) ?></p>
            <?php endif; ?>
            <form method="get" class="panel-filtro mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label class="form-label" for="fecha">Filtrar por fecha de</label>
                        <select class="form-select" id="fecha" name="fecha">
                            <option value="entrega" <?= !$porDevolucion ? 'selected' : '' ?>>Entrega</option>
                            <option value="devolucion" <?= $porDevolucion ? 'selected' : '' ?>>Devolución</option>
                        </select>
                    </div>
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
        </main>
        <footer class="pie-panel px-3 px-md-4 py-3">
            <p class="small mb-0">BiblioDesk · Proyecto académico</p>
        </footer>
    </div>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
