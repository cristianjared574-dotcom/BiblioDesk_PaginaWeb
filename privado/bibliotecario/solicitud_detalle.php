<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$pagina = 'solicitudes.php';
$titulo = 'Solicitudes';
$descripcion = 'Revisa el estado de las solicitudes y los plazos de recogida.';
$idSolicitud = bd_id($_GET, 'id');
$error = '';
$fechaPrestamo = null;
$observaciones = '';

if ($idSolicitud && $_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $accion = bd_texto($_POST, 'accion');
    mysqli_begin_transaction($conexion);
    try {
        $str = "SELECT *, FECHA_LIMITE_RECOGIDA >= NOW() AS A_TIEMPO
                FROM SOLICITUD_PRESTAMO WHERE ID_SOLICITUD = ? FOR UPDATE";
        $solicitud = bd_fila($conexion, $str, 'i', $idSolicitud);
        if (!$solicitud) {
            throw new DomainException('La solicitud no existe.');
        }
        $estado = $solicitud['ESTADO'];
        if ($accion === 'aprobar' && $estado === 'PENDIENTE') {
            $idEjemplar = bd_id($_POST, 'id_ejemplar');
            $ejemplar = bd_ejemplar_disponible($conexion, $idEjemplar);
            if (!$ejemplar || (int) $ejemplar['ID_LIBRO'] !== (int) $solicitud['ID_LIBRO']) {
                throw new DomainException('Selecciona un ejemplar disponible del libro solicitado.');
            }
            $str = "SELECT u.ESTADO AS LECTOR, l.ESTADO AS LIBRO
                    FROM USUARIO u JOIN LIBRO l ON l.ID_LIBRO = ? WHERE u.ID_USUARIO = ?";
            $datos = bd_fila($conexion, $str, 'ii', (int) $solicitud['ID_LIBRO'], (int) $solicitud['ID_USUARIO']);
            if (!$datos || $datos['LECTOR'] !== 'ACTIVO' || $datos['LIBRO'] !== 'ACTIVO') {
                throw new DomainException('El lector y el libro deben estar activos para aprobar.');
            }
            $limite = bd_plazos($conexion)['RECOGIDA'] . ' 23:59:59';
            $str = "UPDATE SOLICITUD_PRESTAMO
                    SET ESTADO = 'APROBADA', ID_EJEMPLAR = ?, ID_EMPLEADO_REVISA = ?,
                        FECHA_REVISION = NOW(), FECHA_LIMITE_RECOGIDA = ?
                    WHERE ID_SOLICITUD = ?";
            bd_consulta($conexion, $str, 'iisi', $idEjemplar, $idEmpleado, $limite, $idSolicitud);
            $str = "UPDATE EJEMPLAR SET DISPONIBILIDAD = 'RESERVADO' WHERE ID_EJEMPLAR = ?";
            bd_consulta($conexion, $str, 'i', $idEjemplar);
            $mensaje = 'Se aprobó la solicitud y se reservó el ejemplar.';
        } elseif (($accion === 'rechazar' && $estado === 'PENDIENTE') ||
                  ($accion === 'cancelar' && $estado === 'APROBADA' && $solicitud['A_TIEMPO'])) {
            $motivo = bd_texto($_POST, 'motivo');
            if ($motivo === '' || bd_longitud($motivo) > 500) {
                throw new DomainException('Escribe un motivo de hasta 500 caracteres.');
            }
            $nuevoEstado = $accion === 'rechazar' ? 'RECHAZADA' : 'CANCELADA';
            if ($estado === 'APROBADA') {
                $str = "UPDATE EJEMPLAR SET DISPONIBILIDAD = 'DISPONIBLE'
                        WHERE ID_EJEMPLAR = ? AND DISPONIBILIDAD = 'RESERVADO'";
                bd_consulta($conexion, $str, 'i', (int) $solicitud['ID_EJEMPLAR']);
            }
            $str = "UPDATE SOLICITUD_PRESTAMO SET ESTADO = ?, MOTIVO = ?, ID_EMPLEADO_REVISA = ?,
                        FECHA_REVISION = COALESCE(FECHA_REVISION, NOW()), FECHA_CIERRE = NOW() WHERE ID_SOLICITUD = ?";
            bd_consulta($conexion, $str, 'ssii', $nuevoEstado, $motivo, $idEmpleado, $idSolicitud);
            $mensaje = $accion === 'rechazar' ? 'Se rechazó la solicitud.' : 'Se canceló la solicitud.';
        } elseif ($accion === 'entregar' && $estado === 'APROBADA' && $solicitud['A_TIEMPO']) {
            $fechaPrestamo = bd_texto($_POST, 'fecha_prestamo');
            $observaciones = bd_texto($_POST, 'observaciones');
            $fechaAprobacion = substr($solicitud['FECHA_REVISION'] ?? $solicitud['FECHA_SOLICITUD'], 0, 10);
            if ($fechaPrestamo !== '' && $fechaPrestamo < $fechaAprobacion) {
                throw new DomainException('La fecha de préstamo debe ser igual o posterior a la aprobación.');
            }
            $idPrestamo = bd_registrar_entrega($conexion, (int) $solicitud['ID_USUARIO'],
                (int) $solicitud['ID_EJEMPLAR'], $idEmpleado, $observaciones, $idSolicitud, $fechaPrestamo);
            mysqli_commit($conexion);
            bd_aviso('Se registró la entrega del ejemplar.', 'prestamo_detalle.php?id=' . $idPrestamo);
        } else {
            throw new DomainException('La solicitud cambió de estado. Revisa los datos actualizados.');
        }
        mysqli_commit($conexion);
        bd_aviso($mensaje, 'solicitud_detalle.php?id=' . $idSolicitud);
    } catch (DomainException | mysqli_sql_exception $excepcion) {
        mysqli_rollback($conexion);
        $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : bd_error($excepcion);
    }
}

$str = "SELECT s.*, l.TITULO, e.CODIGO_EJEMPLAR, p.ID_PRESTAMO, p.FOLIO_PRESTAMO,
               CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR
        FROM SOLICITUD_PRESTAMO s
        JOIN LIBRO l ON l.ID_LIBRO = s.ID_LIBRO JOIN USUARIO u ON u.ID_USUARIO = s.ID_USUARIO
        LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = s.ID_EJEMPLAR
        LEFT JOIN PRESTAMO p ON p.ID_SOLICITUD = s.ID_SOLICITUD
        WHERE s.ID_SOLICITUD = ?";
$solicitud = bd_fila($conexion, $str, 'i', $idSolicitud);
if (!$solicitud) {
    http_response_code(404);
    $error = 'La solicitud no existe.';
}
$pendiente = ($solicitud['ESTADO'] ?? '') === 'PENDIENTE';
$aprobada = ($solicitud['ESTADO'] ?? '') === 'APROBADA';
if ($pendiente) {
    $str = "SELECT ID_EJEMPLAR, CODIGO_EJEMPLAR, LOCALIZACION FROM EJEMPLAR
            WHERE ID_LIBRO = ? AND DISPONIBILIDAD = 'DISPONIBLE' ORDER BY CODIGO_EJEMPLAR";
    $ejemplares = bd_consulta($conexion, $str, 'i', (int) $solicitud['ID_LIBRO']);
}
if ($pendiente || $aprobada) {
    $plazos = bd_plazos($conexion);
}
if ($aprobada) {
    $fechaPrestamo ??= $plazos['HOY'];
    $fechaAprobacion = substr($solicitud['FECHA_REVISION'] ?? $solicitud['FECHA_SOLICITUD'], 0, 10);
}
$estados = [
    'PENDIENTE' => 'En revisión', 'APROBADA' => 'Lista para recoger', 'ATENDIDA' => 'Entregada',
    'RECHAZADA' => 'Rechazada', 'CANCELADA' => 'Cancelada', 'VENCIDA' => 'Vencida',
];
require __DIR__ . '/_encabezado.php';
?>
<a href="solicitudes.php" class="enlace-accion d-inline-block mb-4">Volver al listado</a>
<?php if ($solicitud): ?>
    <section class="tarjeta-tabla mb-4">
        <h2 class="h3 titulo-serif"><?= bd_e($solicitud['TITULO']) ?></h2>
        <p><?= bd_e($solicitud['FOLIO_SOLICITUD']) ?> · <?= bd_e($estados[$solicitud['ESTADO']]) ?></p>
        <p><?= bd_e($solicitud['LECTOR']) ?></p>
        <p>Ejemplar: <?= bd_e($solicitud['CODIGO_EJEMPLAR'] ?? 'Sin asignar') ?></p>
        <p>Fecha de solicitud: <?= bd_e($solicitud['FECHA_SOLICITUD']) ?></p>
        <p class="mb-0">Límite de recogida: <?= bd_e($solicitud['FECHA_LIMITE_RECOGIDA'] ?? 'Sin asignar') ?></p>
        <?php if ($solicitud['MOTIVO']): ?><p class="mt-3 mb-0">Motivo: <?= bd_e($solicitud['MOTIVO']) ?></p><?php endif; ?>
        <?php if ($solicitud['ID_PRESTAMO']): ?>
            <a class="enlace-accion d-inline-block mt-3" href="prestamo_detalle.php?id=<?= (int) $solicitud['ID_PRESTAMO'] ?>">
                Ver préstamo <?= bd_e($solicitud['FOLIO_PRESTAMO']) ?>
            </a>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($pendiente): ?>
    <section class="tarjeta-tabla mb-4">
        <h2 class="h3 titulo-serif">Aprobar solicitud</h2>
        <?php if (mysqli_num_rows($ejemplares) === 0): ?>
            <p class="mb-0">No hay ejemplares disponibles para este libro.</p>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="id_ejemplar">Ejemplar disponible *</label>
                        <select id="id_ejemplar" name="id_ejemplar" class="form-select" required>
                            <option value="">Selecciona un ejemplar</option>
                            <?php while ($ejemplar = mysqli_fetch_assoc($ejemplares)): ?>
                                <option value="<?= (int) $ejemplar['ID_EJEMPLAR'] ?>"><?= bd_e($ejemplar['CODIGO_EJEMPLAR'] . ' · ' . ($ejemplar['LOCALIZACION'] ?: 'Sin ubicación')) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="limite">Fecha límite para recoger</label>
                        <input type="date" class="form-control" id="limite" value="<?= bd_e($plazos['RECOGIDA']) ?>" readonly>
                    </div>
                </div>
                <button type="submit" name="accion" value="aprobar" class="btn btn-guinda mt-3">Aprobar y reservar ejemplar</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($aprobada): ?>
    <section class="tarjeta-tabla mb-4">
        <h2 class="h3 titulo-serif">Registrar entrega</h2>
        <p>Confirma la entrega cuando el lector reciba el ejemplar indicado arriba.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="fecha_prestamo">Fecha de préstamo *</label>
                    <input type="date" class="form-control" id="fecha_prestamo" name="fecha_prestamo"
                           min="<?= bd_e($fechaAprobacion) ?>" max="<?= bd_e($plazos['HOY']) ?>"
                           required value="<?= bd_e($fechaPrestamo) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="dias_prestamo">Días de préstamo</label>
                    <input type="number" class="form-control" id="dias_prestamo" readonly value="<?= BD_DIAS_PRESTAMO ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="devolucion">Fecha límite de devolución</label>
                    <input type="date" class="form-control" id="devolucion" readonly
                           value="<?= $fechaPrestamo === $plazos['HOY'] ? bd_e($plazos['DEVOLUCION']) : '' ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="2" maxlength="500"><?= bd_e($observaciones) ?></textarea>
                </div>
            </div>
            <button type="submit" name="accion" value="entregar" class="btn btn-guinda mt-3">Confirmar entrega</button>
        </form>
    </section>
    <script>
        const fechaPrestamo = document.getElementById('fecha_prestamo');
        const diasPrestamo = document.getElementById('dias_prestamo').valueAsNumber;
        const limitePrestamo = document.getElementById('devolucion');
        function calcularLimitePrestamo() {
            limitePrestamo.value = fechaPrestamo.validity.valid
                ? new Date(fechaPrestamo.valueAsNumber + diasPrestamo * 86400000).toISOString().slice(0, 10)
                : '';
        }
        fechaPrestamo.addEventListener('input', calcularLimitePrestamo);
        window.addEventListener('pageshow', calcularLimitePrestamo);
    </script>
<?php endif; ?>
<?php if ($pendiente || $aprobada): ?>
    <section class="tarjeta-tabla">
        <h2 class="h3 titulo-serif"><?= $pendiente ? 'Rechazar solicitud' : 'Cancelar solicitud' ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <label class="form-label" for="motivo">Motivo *</label>
            <textarea class="form-control" id="motivo" name="motivo" rows="2" maxlength="500" required></textarea>
            <button type="submit" name="accion" value="<?= $pendiente ? 'rechazar' : 'cancelar' ?>" class="btn btn-crema mt-3">Confirmar</button>
        </form>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/_pie.php'; ?>
