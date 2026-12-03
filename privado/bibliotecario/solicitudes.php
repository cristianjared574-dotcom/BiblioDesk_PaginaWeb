<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$vista = bd_texto($_GET, 'vista') === 'prestamos' ? 'prestamos' : 'solicitudes';
$verPrestamos = $vista === 'prestamos';
$pagina = $verPrestamos ? 'prestamos.php' : 'solicitudes.php';
$titulo = 'Solicitudes, préstamos y devoluciones';
$descripcion = 'Revisa solicitudes, registra entregas y consulta devoluciones desde el mismo módulo.';
$rutaAccion = 'prestamo_registrar.php';
$textoAccion = 'Agregar préstamo';

if ($verPrestamos) {
    $estados = [
        'todos' => 'Todos', 'pendientes' => 'Por devolver', 'curso' => 'En curso',
        'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos',
    ];
    $condicionesEstado = [
        'todos' => '',
        'pendientes' => ' AND p.FECHA_DEVOLUCION_REAL IS NULL',
        'curso' => ' AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION >= NOW()',
        'atrasados' => ' AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION < NOW()',
        'devueltos' => ' AND p.FECHA_DEVOLUCION_REAL IS NOT NULL',
    ];
    $etiquetas = ['CURSO' => 'En curso', 'ATRASADO' => 'Atrasado', 'DEVUELTO' => 'Devuelto'];
    $campoFecha = 'p.FECHA_INICIO';
    $orden = 'p.FECHA_INICIO DESC, p.ID_PRESTAMO DESC';
    $str = "SELECT p.ID_PRESTAMO AS ID, p.FOLIO_PRESTAMO AS FOLIO, p.ID_SOLICITUD,
                   s.FOLIO_SOLICITUD, u.MATRICULA_USUARIO,
                   CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, '')) AS LECTOR,
                   l.TITULO, e.CODIGO_EJEMPLAR, p.FECHA_INICIO AS FECHA, p.FECHA_LIMITE_DEVOLUCION AS LIMITE,
                   p.FECHA_DEVOLUCION_REAL, CASE
                       WHEN p.FECHA_DEVOLUCION_REAL IS NOT NULL THEN 'DEVUELTO'
                       WHEN p.FECHA_LIMITE_DEVOLUCION < NOW() THEN 'ATRASADO'
                       ELSE 'CURSO' END AS ESTADO
            FROM PRESTAMO p
            INNER JOIN USUARIO u ON u.ID_USUARIO = p.ID_USUARIO
            INNER JOIN EJEMPLAR e ON e.ID_EJEMPLAR = p.ID_EJEMPLAR
            INNER JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
            LEFT JOIN SOLICITUD_PRESTAMO s ON s.ID_SOLICITUD = p.ID_SOLICITUD
            WHERE 1=1";
} else {
    $estados = [
        'todos' => 'Todas', 'revision' => 'En revisión',
        'recoger' => 'Listas para recoger', 'finalizadas' => 'Finalizadas',
    ];
    $condicionesEstado = [
        'todos' => '',
        'revision' => " AND s.ESTADO = 'PENDIENTE'",
        'recoger' => " AND s.ESTADO = 'APROBADA'",
        'finalizadas' => " AND s.ESTADO IN ('ATENDIDA', 'RECHAZADA', 'CANCELADA', 'VENCIDA')",
    ];
    $etiquetas = [
        'PENDIENTE' => 'En revisión', 'APROBADA' => 'Lista para recoger', 'ATENDIDA' => 'Entregada',
        'RECHAZADA' => 'Rechazada', 'CANCELADA' => 'Cancelada', 'VENCIDA' => 'Vencida',
    ];
    $campoFecha = 's.FECHA_SOLICITUD';
    $orden = 's.FECHA_SOLICITUD DESC, s.ID_SOLICITUD DESC';
    $str = "SELECT s.ID_SOLICITUD AS ID, s.FOLIO_SOLICITUD AS FOLIO, s.ESTADO, s.MOTIVO,
                   u.MATRICULA_USUARIO,
                   CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, '')) AS LECTOR,
                   l.TITULO, e.CODIGO_EJEMPLAR, s.FECHA_SOLICITUD AS FECHA, s.FECHA_LIMITE_RECOGIDA AS LIMITE,
                   p.ID_PRESTAMO
            FROM SOLICITUD_PRESTAMO s
            INNER JOIN USUARIO u ON u.ID_USUARIO = s.ID_USUARIO
            INNER JOIN LIBRO l ON l.ID_LIBRO = s.ID_LIBRO
            LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = s.ID_EJEMPLAR
            LEFT JOIN PRESTAMO p ON p.ID_SOLICITUD = s.ID_SOLICITUD
            WHERE 1=1";
}

$estado = bd_texto($_GET, 'estado');
$estado = isset($estados[$estado]) ? $estado : 'todos';
$buscar = bd_texto($_GET, 'buscar');
$periodos = [
    'todo' => 'Cualquier fecha', 'hoy' => 'Hoy', 'semana' => 'Últimos 7 días',
    'mes' => 'Últimos 30 días', 'rango' => 'Rango personalizado',
];
$periodo = bd_texto($_GET, 'periodo');
$periodo = isset($periodos[$periodo]) ? $periodo : 'todo';
$rangoPersonalizado = $periodo === 'rango';
$desde = bd_texto($_GET, 'desde');
$hasta = bd_texto($_GET, 'hasta');
$error = '';
$str .= $condicionesEstado[$estado];
$tipos = '';
$parametros = [];

if ($buscar !== '') {
    $patron = '%' . $buscar . '%';
    $str .= ' AND (s.FOLIO_SOLICITUD LIKE ? OR u.MATRICULA_USUARIO LIKE ? OR l.TITULO LIKE ?';
    $tipos = 'sss';
    $parametros = [$patron, $patron, $patron];
    if ($verPrestamos) {
        $str .= ' OR p.FOLIO_PRESTAMO LIKE ?';
        $tipos .= 's';
        $parametros[] = $patron;
    }
    $str .= ')';
}

$dias = ['hoy' => 0, 'semana' => 6, 'mes' => 29];
if (isset($dias[$periodo])) {
    $str .= " AND $campoFecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
              AND $campoFecha < DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
    $tipos .= 'i';
    $parametros[] = $dias[$periodo];
} elseif ($rangoPersonalizado) {
    $formatoFecha = '/^\d{4}-\d{2}-\d{2}$/D';
    $inicio = preg_match($formatoFecha, $desde) ? DateTimeImmutable::createFromFormat('!Y-m-d', $desde) : false;
    $fin = preg_match($formatoFecha, $hasta) ? DateTimeImmutable::createFromFormat('!Y-m-d', $hasta) : false;
    if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $desde || $fin->format('Y-m-d') !== $hasta || $inicio > $fin) {
        $error = 'Elige un intervalo válido. La fecha inicial debe ser anterior o igual a la final.';
    } else {
        $str .= " AND $campoFecha >= ? AND $campoFecha < DATE_ADD(?, INTERVAL 1 DAY)";
        $tipos .= 'ss';
        array_push($parametros, $desde, $hasta);
    }
}

if ($error === '') {
    $resultado = bd_consulta($conexion, $str . " ORDER BY $orden", $tipos, ...$parametros);
}
require __DIR__ . '/_encabezado.php';
?>
<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Circulación">
    <a class="btn <?= $verPrestamos ? 'btn-crema' : 'btn-guinda' ?>" href="solicitudes.php"
       <?= $verPrestamos ? '' : 'aria-current="page"' ?>>Solicitudes</a>
    <a class="btn <?= $verPrestamos ? 'btn-guinda' : 'btn-crema' ?>" href="solicitudes.php?vista=prestamos"
       <?= $verPrestamos ? 'aria-current="page"' : '' ?>>Préstamos y devoluciones</a>
    <a class="btn btn-crema" href="reportes.php">Ver reportes</a>
</nav>

<form method="get" action="solicitudes.php" class="panel-filtro mb-4">
    <input type="hidden" name="vista" value="<?= bd_e($vista) ?>">
    <div class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="buscar">Folio, matrícula o libro</label>
            <input class="form-control" id="buscar" name="buscar" maxlength="150" value="<?= bd_e($buscar) ?>">
        </div>
        <div class="col-md">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado">
                <?php foreach ($estados as $clave => $etiqueta): ?>
                    <option value="<?= bd_e($clave) ?>" <?= $clave === $estado ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md">
            <label class="form-label" for="periodo"><?= $verPrestamos ? 'Fecha de entrega' : 'Fecha de solicitud' ?></label>
            <select class="form-select" id="periodo" name="periodo">
                <?php foreach ($periodos as $clave => $etiqueta): ?>
                    <option value="<?= bd_e($clave) ?>" <?= $clave === $periodo ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-guinda" type="submit">Filtrar</button>
            <a class="btn btn-crema" href="<?= $verPrestamos ? 'solicitudes.php?vista=prestamos' : 'solicitudes.php' ?>">Limpiar</a>
        </div>
    </div>
    <fieldset id="rango-personalizado" <?= $rangoPersonalizado ? '' : 'hidden disabled' ?>>
        <div class="row g-3 mt-0">
            <div class="col-md-6">
                <label class="form-label" for="desde">Desde</label>
                <input class="form-control" type="date" id="desde" name="desde" value="<?= bd_e($desde) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="hasta">Hasta</label>
                <input class="form-control" type="date" id="hasta" name="hasta" value="<?= bd_e($hasta) ?>" required>
            </div>
        </div>
    </fieldset>
</form>
<script>
    const periodoSolicitud = document.getElementById('periodo');
    const rangoPersonalizado = document.getElementById('rango-personalizado');
    function mostrarRangoPersonalizado() {
        const activo = periodoSolicitud.value === 'rango';
        rangoPersonalizado.hidden = !activo;
        rangoPersonalizado.disabled = !activo;
    }
    periodoSolicitud.addEventListener('change', mostrarRangoPersonalizado);
    window.addEventListener('pageshow', mostrarRangoPersonalizado);
</script>

<?php if (isset($resultado)): ?>
<section class="tarjeta-tabla" aria-label="<?= $verPrestamos ? 'Préstamos y devoluciones' : 'Solicitudes de préstamo' ?>">
    <div class="table-responsive">
        <table class="table tabla-bibliodesk mb-0">
            <thead>
                <tr>
                    <th scope="col">Folio</th>
                    <th scope="col">Lector / matrícula</th>
                    <th scope="col">Libro / ejemplar</th>
                    <th scope="col"><?= $verPrestamos ? 'Fecha de entrega' : 'Fecha de solicitud' ?></th>
                    <th scope="col"><?= $verPrestamos ? 'Fecha límite' : 'Límite de recogida' ?></th>
                    <th scope="col"><?= $verPrestamos ? 'Devolución real' : 'Motivo' ?></th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = mysqli_fetch_assoc($resultado)): ?>
                    <tr>
                        <td>
                            <?= bd_e($fila['FOLIO']) ?>
                            <?php if ($verPrestamos && $fila['ID_SOLICITUD']): ?>
                                <br><small>Solicitud <?= bd_e($fila['FOLIO_SOLICITUD']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= bd_e($fila['LECTOR']) ?><br><small><?= bd_e($fila['MATRICULA_USUARIO']) ?></small></td>
                        <td>
                            <?= bd_e($fila['TITULO']) ?>
                            <?php if ($fila['CODIGO_EJEMPLAR']): ?>
                                <br><small><?= bd_e($fila['CODIGO_EJEMPLAR']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= bd_e($fila['FECHA']) ?></td>
                        <td><?= bd_e($fila['LIMITE'] ?? '—') ?></td>
                        <td><?= bd_e(($verPrestamos ? $fila['FECHA_DEVOLUCION_REAL'] : $fila['MOTIVO']) ?: '—') ?></td>
                        <td><?= bd_e($etiquetas[$fila['ESTADO']] ?? $fila['ESTADO']) ?></td>
                        <td>
                            <?php if ($verPrestamos): ?>
                                <a class="enlace-accion" href="prestamo_detalle.php?id=<?= (int) $fila['ID'] ?>">
                                    <?= $fila['FECHA_DEVOLUCION_REAL'] ? 'Ver devolución' : 'Registrar devolución' ?>
                                </a>
                            <?php else: ?>
                                <a class="enlace-accion" href="solicitud_detalle.php?id=<?= (int) $fila['ID'] ?>">Ver solicitud</a>
                                <?php if ($fila['ID_PRESTAMO']): ?>
                                    <br><a class="enlace-accion" href="prestamo_detalle.php?id=<?= (int) $fila['ID_PRESTAMO'] ?>">Ver préstamo</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if (mysqli_num_rows($resultado) === 0): ?>
                    <tr><td colspan="8">No se encontraron registros con esos filtros.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
