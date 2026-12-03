<?php
require __DIR__ . '/_acceso.php';

$pagina = 'prestamos.php';
$titulo = 'Préstamos y devoluciones';
$descripcion = 'Entrega, seguimiento y devolución de ejemplares.';
$idPrestamo = bd_id($_GET, 'id');
$estadosFisicos = ['BUENO' => 'Bueno', 'REGULAR' => 'Regular', 'DAÑADO' => 'Dañado'];
$destinos = ['DISPONIBLE' => 'Disponible', 'MANTENIMIENTO' => 'Mantenimiento', 'BAJA' => 'Baja'];
$error = '';
$fisico = '';
$destino = '';
$observaciones = '';
if ($idPrestamo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $fisico = bd_texto($_POST, 'estado_fisico');
    $destino = bd_texto($_POST, 'destino');
    $observaciones = bd_texto($_POST, 'observaciones');
    if (!isset($estadosFisicos[$fisico], $destinos[$destino]) || bd_longitud($observaciones) > 500) {
        $error = 'Revisa el estado físico, el destino y las observaciones.';
    } else {
        mysqli_begin_transaction($conexion);
        try {
            $str = "SELECT ID_EJEMPLAR, FECHA_DEVOLUCION_REAL FROM PRESTAMO
                    WHERE ID_PRESTAMO = ? FOR UPDATE";
            $registro = bd_fila($conexion, $str, 'i', $idPrestamo);
            if (!$registro || $registro['FECHA_DEVOLUCION_REAL'] !== null) {
                throw new DomainException('El préstamo no existe o ya fue devuelto.');
            }
            $str = "UPDATE EJEMPLAR SET DISPONIBILIDAD = ?, ESTADO_FISICO = ?
                    WHERE ID_EJEMPLAR = ? AND DISPONIBILIDAD = 'PRESTADO'";
            $actualizados = bd_consulta($conexion, $str, 'ssi', $destino, $fisico, (int) $registro['ID_EJEMPLAR']);
            if ($actualizados !== 1) {
                throw new DomainException('El ejemplar no figura como prestado. Revisa su disponibilidad.');
            }
            $str = "UPDATE PRESTAMO SET ID_EMPLEADO_RECIBE = ?, FECHA_DEVOLUCION_REAL = NOW(),
                        ESTADO_FISICO_DEVOLUCION = ?, OBSERVACIONES_DEVOLUCION = NULLIF(?, '')
                    WHERE ID_PRESTAMO = ?";
            bd_consulta($conexion, $str, 'issi', $idEmpleado, $fisico, $observaciones, $idPrestamo);
            mysqli_commit($conexion);
            bd_aviso('Se registró la devolución del ejemplar.', 'prestamo_detalle.php?id=' . $idPrestamo);
        } catch (DomainException | mysqli_sql_exception $excepcion) {
            mysqli_rollback($conexion);
            $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : bd_error($excepcion);
        }
    }
}
$str = "SELECT p.*, l.TITULO, e.CODIGO_EJEMPLAR, s.FOLIO_SOLICITUD, NOW() AS HORA_ACTUAL,
               CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
               CASE WHEN p.FECHA_DEVOLUCION_REAL IS NOT NULL THEN 'Devuelto'
                    WHEN p.FECHA_LIMITE_DEVOLUCION < NOW() THEN 'Atrasado'
                    ELSE 'En curso' END AS ESTADO_PRESTAMO
        FROM PRESTAMO p JOIN USUARIO u ON u.ID_USUARIO = p.ID_USUARIO
        JOIN EJEMPLAR e ON e.ID_EJEMPLAR = p.ID_EJEMPLAR JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
        LEFT JOIN SOLICITUD_PRESTAMO s ON s.ID_SOLICITUD = p.ID_SOLICITUD
        WHERE p.ID_PRESTAMO = ?";
$prestamo = bd_fila($conexion, $str, 'i', $idPrestamo);
if (!$prestamo) {
    http_response_code(404);
    $error = 'El préstamo no existe.';
}
require __DIR__ . '/_encabezado.php';
?>
<a href="solicitudes.php?vista=prestamos" class="enlace-accion d-inline-block mb-4">Volver al listado</a>
<?php if ($prestamo): ?>
    <section class="tarjeta-tabla mb-4">
        <h2 class="h3 titulo-serif"><?= bd_e($prestamo['TITULO']) ?></h2>
        <p><?= bd_e($prestamo['FOLIO_PRESTAMO']) ?> · <?= bd_e($prestamo['ESTADO_PRESTAMO']) ?></p>
        <?php if ($prestamo['ID_SOLICITUD']): ?>
            <p>Solicitud <a class="enlace-accion" href="solicitud_detalle.php?id=<?= (int) $prestamo['ID_SOLICITUD'] ?>">
                <?= bd_e($prestamo['FOLIO_SOLICITUD']) ?>
            </a></p>
        <?php endif; ?>
        <p><?= bd_e($prestamo['LECTOR']) ?></p>
        <p>Ejemplar: <?= bd_e($prestamo['CODIGO_EJEMPLAR']) ?></p>
        <p>Entrega: <?= bd_e($prestamo['FECHA_INICIO']) ?></p>
        <p>Fecha límite: <?= bd_e($prestamo['FECHA_LIMITE_DEVOLUCION']) ?></p>
        <p class="mb-0">Estado físico al entregar: <?= bd_e($estadosFisicos[$prestamo['ESTADO_FISICO_ENTREGA']]) ?></p>
        <?php if ($prestamo['OBSERVACIONES_ENTREGA']): ?>
            <p class="mt-3 mb-0">Observaciones de entrega: <?= bd_e($prestamo['OBSERVACIONES_ENTREGA']) ?></p>
        <?php endif; ?>
    </section>
    <?php if ($prestamo['FECHA_DEVOLUCION_REAL'] === null): ?>
        <section class="tarjeta-tabla">
            <h2 class="h3 titulo-serif">Registrar devolución</h2>
            <p>Fecha de recepción: <?= bd_e($prestamo['HORA_ACTUAL']) ?></p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="estado_fisico">Estado físico al recibir *</label>
                        <select id="estado_fisico" name="estado_fisico" class="form-select" required>
                            <option value="">Selecciona el estado físico</option>
                            <?php foreach ($estadosFisicos as $valor => $etiqueta): ?>
                                <option value="<?= bd_e($valor) ?>" <?= $fisico === $valor ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="destino">Destino del ejemplar *</label>
                        <select id="destino" name="destino" class="form-select" required>
                            <option value="">Selecciona el destino</option>
                            <?php foreach ($destinos as $valor => $etiqueta): ?>
                                <option value="<?= bd_e($valor) ?>" <?= $destino === $valor ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" class="form-control" rows="2" maxlength="500"><?= bd_e($observaciones) ?></textarea>
                    </div>
                </div>
                <button class="btn btn-guinda mt-3" type="submit">Confirmar devolución</button>
            </form>
        </section>
    <?php else: ?>
        <section class="tarjeta-tabla">
            <h2 class="h3 titulo-serif">Devolución registrada</h2>
            <p>Recepción: <?= bd_e($prestamo['FECHA_DEVOLUCION_REAL']) ?></p>
            <p>Estado físico al recibir: <?= bd_e($estadosFisicos[$prestamo['ESTADO_FISICO_DEVOLUCION']] ?? '—') ?></p>
            <p>Observaciones: <?= bd_e($prestamo['OBSERVACIONES_DEVOLUCION'] ?? '—') ?></p>
            <?php $fechaDevolucion = substr($prestamo['FECHA_DEVOLUCION_REAL'], 0, 10); ?>
            <a class="enlace-accion" href="reportes.php?<?= bd_e(http_build_query([
                'tipo' => 'devoluciones', 'desde' => $fechaDevolucion, 'hasta' => $fechaDevolucion,
            ])) ?>">Ver en el reporte de devoluciones</a>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
