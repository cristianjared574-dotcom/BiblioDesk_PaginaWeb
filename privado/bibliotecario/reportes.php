<?php
require __DIR__ . '/_acceso.php';

$pagina = 'reportes.php';
$titulo = 'Reportes';
$descripcion = 'Consulta y exporta préstamos, entregas y devoluciones.';
$tiposReporte = ['prestamos' => 'Préstamos', 'entregados' => 'Entregados', 'devoluciones' => 'Devoluciones'];
$tipo = bd_texto($_GET, 'tipo');
$tipo = isset($tiposReporte[$tipo]) ? $tipo : 'prestamos';

$fechas = bd_fila($conexion, "SELECT CURDATE() AS HOY, DATE_FORMAT(CURDATE(), '%Y-%m-01') AS INICIO_MES");
$desde = isset($_GET['desde']) ? bd_texto($_GET, 'desde') : $fechas['INICIO_MES'];
$hasta = isset($_GET['hasta']) ? bd_texto($_GET, 'hasta') : $fechas['HOY'];
$filtros = ['todos' => 'Todos', 'curso' => 'En curso', 'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos'];
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : 'todos';
$condicionesEstado = [
    'todos' => '',
    'curso' => " AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION >= NOW()",
    'atrasados' => " AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION < NOW()",
    'devueltos' => " AND p.FECHA_DEVOLUCION_REAL IS NOT NULL",
];

$columnas = ['FOLIO' => 'Folio de préstamo', 'LECTOR' => 'Lector / matrícula', 'LIBRO' => 'Libro / ejemplar'];
$campoFecha = $tipo === 'devoluciones' ? 'p.FECHA_DEVOLUCION_REAL' : 'p.FECHA_INICIO';
$select = "SELECT p.ID_PRESTAMO AS ID, p.FOLIO_PRESTAMO AS FOLIO,
                  CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
                  CONCAT_WS(' · ', l.TITULO, e.CODIGO_EJEMPLAR) AS LIBRO";
$joins = " FROM PRESTAMO p
           JOIN USUARIO u ON u.ID_USUARIO = p.ID_USUARIO
           JOIN EJEMPLAR e ON e.ID_EJEMPLAR = p.ID_EJEMPLAR
           JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO";
$condicion = '';

if ($tipo === 'entregados') {
    $columnas += [
        'ENTREGA' => 'Fecha de entrega', 'SOLICITUD' => 'Folio de solicitud',
        'PERSONAL' => 'Quién entregó', 'ESTADO_FISICO' => 'Estado físico al entregar',
    ];
    $select .= ", p.FECHA_INICIO AS ENTREGA, s.FOLIO_SOLICITUD AS SOLICITUD,
                  CONCAT_WS(' ', em.NOMBRE, em.APELLIDOP, NULLIF(em.APELLIDOM, '')) AS PERSONAL,
                  p.ESTADO_FISICO_ENTREGA AS ESTADO_FISICO";
    $joins .= " LEFT JOIN SOLICITUD_PRESTAMO s ON s.ID_SOLICITUD = p.ID_SOLICITUD
                LEFT JOIN EMPLEADO em ON em.ID_EMPLEADO = p.ID_EMPLEADO_ENTREGA";
} elseif ($tipo === 'devoluciones') {
    $columnas += [
        'ENTREGA' => 'Fecha de entrega', 'DEVOLUCION' => 'Devolución real', 'PERSONAL' => 'Quién recibió',
        'ESTADO_FISICO' => 'Estado físico al recibir',
    ];
    $select .= ", p.FECHA_INICIO AS ENTREGA, p.FECHA_DEVOLUCION_REAL AS DEVOLUCION,
                  CONCAT_WS(' ', em.NOMBRE, em.APELLIDOP, NULLIF(em.APELLIDOM, '')) AS PERSONAL,
                  p.ESTADO_FISICO_DEVOLUCION AS ESTADO_FISICO";
    $joins .= " LEFT JOIN EMPLEADO em ON em.ID_EMPLEADO = p.ID_EMPLEADO_RECIBE";
} else {
    $columnas += ['ENTREGA' => 'Fecha de préstamo', 'LIMITE' => 'Fecha límite', 'ESTADO' => 'Estado'];
    $select .= ", p.FECHA_INICIO AS ENTREGA, p.FECHA_LIMITE_DEVOLUCION AS LIMITE,
                  CASE WHEN p.FECHA_DEVOLUCION_REAL IS NOT NULL THEN 'Devuelto'
                       WHEN p.FECHA_LIMITE_DEVOLUCION < NOW() THEN 'Atrasado'
                       ELSE 'En curso' END AS ESTADO";
    $condicion = $condicionesEstado[$estado];
}

$error = '';
$formatoFecha = '/^\d{4}-\d{2}-\d{2}$/D';
$inicio = preg_match($formatoFecha, $desde) ? DateTimeImmutable::createFromFormat('!Y-m-d', $desde) : false;
$fin = preg_match($formatoFecha, $hasta) ? DateTimeImmutable::createFromFormat('!Y-m-d', $hasta) : false;
if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $desde || $fin->format('Y-m-d') !== $hasta || $inicio > $fin) {
    $error = 'Selecciona un intervalo válido. La fecha inicial debe ser anterior o igual a la final.';
} else {
    $str = $select . $joins . " WHERE $campoFecha >= ? AND $campoFecha < DATE_ADD(?, INTERVAL 1 DAY)"
        . $condicion . " ORDER BY $campoFecha DESC, p.ID_PRESTAMO DESC";
    $resultado = bd_consulta($conexion, $str, 'ss', $desde, $hasta);

    if (bd_texto($_GET, 'accion') === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $tipo . '-bibliodesk.csv"');
        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, array_values($columnas), ',', '"', '');
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $valores = [];
            foreach (array_keys($columnas) as $campo) {
                $valor = (string) $fila[$campo];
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
            <label class="form-label" for="tipo">Tipo de reporte</label>
            <select class="form-select" id="tipo" name="tipo">
                <?php foreach ($tiposReporte as $valor => $etiqueta): ?>
                    <option value="<?= bd_e($valor) ?>" <?= $valor === $tipo ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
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
        <div id="filtro-estado" class="col-md<?= $tipo === 'prestamos' ? '' : ' d-none' ?>">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado" <?= $tipo === 'prestamos' ? '' : 'disabled' ?>>
                <?php foreach ($filtros as $valor => $etiqueta): ?>
                    <option value="<?= bd_e($valor) ?>" <?= $valor === $estado ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-auto d-flex flex-wrap gap-2">
            <button class="btn btn-guinda" type="submit">Consultar</button>
            <button class="btn btn-crema" type="submit" name="accion" value="csv">Exportar CSV</button>
        </div>
    </div>
</form>
<script>
    const tipoReporte = document.getElementById('tipo');
    const filtroEstado = document.getElementById('filtro-estado');
    const estadoReporte = document.getElementById('estado');
    function mostrarEstadoReporte() {
        const activo = tipoReporte.value === 'prestamos';
        filtroEstado.classList.toggle('d-none', !activo);
        estadoReporte.disabled = !activo;
    }
    tipoReporte.addEventListener('change', mostrarEstadoReporte);
    window.addEventListener('pageshow', mostrarEstadoReporte);
</script>
<?php if (isset($resultado)): ?>
    <p><?= mysqli_num_rows($resultado) ?> registros en el periodo seleccionado.</p>
    <section class="tarjeta-tabla" aria-label="<?= bd_e($tiposReporte[$tipo]) ?>">
        <div class="table-responsive">
            <table class="table tabla-bibliodesk mb-0">
                <thead>
                    <tr>
                        <?php foreach ($columnas as $etiqueta): ?>
                            <th scope="col"><?= bd_e($etiqueta) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fila = mysqli_fetch_assoc($resultado)): ?>
                        <tr>
                            <?php foreach (array_keys($columnas) as $campo): ?>
                                <td>
                                    <?php if ($campo === 'FOLIO'): ?>
                                        <a class="enlace-accion" href="prestamo_detalle.php?id=<?= (int) $fila['ID'] ?>"><?= bd_e($fila[$campo]) ?></a>
                                    <?php else: ?>
                                        <?= bd_e($fila[$campo] ?: '—') ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endwhile; ?>
                    <?php if (!mysqli_num_rows($resultado)): ?>
                        <tr><td colspan="<?= count($columnas) ?>">No se encontraron registros en el periodo seleccionado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
