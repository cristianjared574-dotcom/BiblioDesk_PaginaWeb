<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$pagina = 'prestamos.php';
$titulo = 'Préstamos y devoluciones';
$descripcion = 'Busca al lector por matrícula y confirma la entrega del ejemplar.';
$error = '';
$matricula = '';
$lector = null;
$buscarEjemplar = '';
$ejemplares = [];
$idEjemplar = 0;
$fechaPrestamo = '';
$observaciones = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $matricula = bd_texto($_POST, 'matricula');
    $accion = bd_texto($_POST, 'accion');

    if ($matricula === '' || bd_longitud($matricula) > 20) {
        $error = 'Escribe una matrícula de hasta 20 caracteres.';
    } else {
        $str = "SELECT ID_USUARIO, MATRICULA_USUARIO, ESTADO, CORREO, TELEFONO,
                       CONCAT_WS(' ', NOMBRE, APELLIDOP, NULLIF(APELLIDOM, '')) AS NOMBRE_COMPLETO
                FROM USUARIO WHERE MATRICULA_USUARIO = ?";
        $lector = bd_fila($conexion, $str, 's', $matricula);
        if (!$lector || $lector['ESTADO'] !== 'ACTIVO') {
            $lector = null;
            $error = 'No se encontró un lector activo con esa matrícula.';
        }
    }

    if ($lector && in_array($accion, ['buscar_ejemplar', 'entregar'], true)) {
        $buscarEjemplar = bd_texto($_POST, 'buscar_ejemplar');
        if ($buscarEjemplar === '' || bd_longitud($buscarEjemplar) > 20) {
            $error = 'Escribe el ID o el código del ejemplar.';
        } else {
            $idBuscado = bd_id($_POST, 'buscar_ejemplar');
            $str = "SELECT e.ID_EJEMPLAR, e.CODIGO_EJEMPLAR, l.TITULO
                    FROM EJEMPLAR e JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
                    WHERE e.DISPONIBILIDAD = 'DISPONIBLE' AND l.ESTADO = 'ACTIVO'
                      AND (e.ID_EJEMPLAR = ? OR e.CODIGO_EJEMPLAR = ?)
                    ORDER BY e.ID_EJEMPLAR";
            $resultado = bd_consulta($conexion, $str, 'is', $idBuscado, $buscarEjemplar);
            $ejemplares = array_column(mysqli_fetch_all($resultado, MYSQLI_ASSOC), null, 'ID_EJEMPLAR');
            if (!$ejemplares) {
                $error = 'No hay un ejemplar disponible con ese ID o código.';
            }
        }
    }

    if ($lector && $accion === 'entregar' && $ejemplares) {
        $idUsuario = (int) $lector['ID_USUARIO'];
        $idEjemplar = bd_id($_POST, 'id_ejemplar');
        $fechaPrestamo = bd_texto($_POST, 'fecha_prestamo');
        $observaciones = bd_texto($_POST, 'observaciones');
        if (bd_id($_POST, 'lector_confirmado') !== $idUsuario || !isset($ejemplares[$idEjemplar])) {
            $error = 'Verifica al lector y selecciona un ejemplar del resultado de la búsqueda.';
        } else {
            mysqli_begin_transaction($conexion);
            try {
                $idPrestamo = bd_registrar_entrega(
                    $conexion, $idUsuario, $idEjemplar, $idEmpleado, $observaciones, null, $fechaPrestamo
                );
                mysqli_commit($conexion);
                bd_aviso('Se registró el préstamo.', 'prestamo_detalle.php?id=' . $idPrestamo);
            } catch (DomainException | mysqli_sql_exception $excepcion) {
                mysqli_rollback($conexion);
                $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : bd_error($excepcion);
            }
        }
    }
}

if ($ejemplares) {
    $plazos = bd_plazos($conexion);
    if ($accion === 'buscar_ejemplar') {
        $fechaPrestamo = $plazos['HOY'];
    }
}
require __DIR__ . '/_encabezado.php';
?>
<a href="solicitudes.php?vista=prestamos" class="enlace-accion d-inline-block mb-4">Volver al listado</a>
<section class="tarjeta-tabla">
    <h2 class="h3 titulo-serif">Agregar préstamo</h2>
    <form method="post" class="mb-4">
        <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="matricula">Matrícula del lector *</label>
                <input class="form-control" id="matricula" name="matricula" maxlength="20" autocomplete="off"
                       required value="<?= bd_e($matricula) ?>">
            </div>
            <div class="col-md-auto">
                <button class="btn btn-guinda" type="submit" name="accion" value="buscar">Buscar lector</button>
            </div>
        </div>
    </form>

    <?php if ($lector): ?>
        <h3 class="h5 titulo-serif"><?= bd_e($lector['NOMBRE_COMPLETO']) ?></h3>
        <dl class="row">
            <dt class="col-sm-3">Matrícula</dt><dd class="col-sm-9"><?= bd_e($lector['MATRICULA_USUARIO']) ?></dd>
            <dt class="col-sm-3">Correo</dt><dd class="col-sm-9"><?= bd_e($lector['CORREO']) ?></dd>
            <dt class="col-sm-3">Teléfono</dt><dd class="col-sm-9"><?= bd_e($lector['TELEFONO'] ?: '—') ?></dd>
            <dt class="col-sm-3">Estado</dt><dd class="col-sm-9">Activo</dd>
        </dl>
        <form method="post" class="mb-4">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <input type="hidden" name="matricula" value="<?= bd_e($lector['MATRICULA_USUARIO']) ?>">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" for="buscar_ejemplar">ID o código del ejemplar *</label>
                    <input type="search" class="form-control" id="buscar_ejemplar" name="buscar_ejemplar"
                           maxlength="20" required value="<?= bd_e($buscarEjemplar) ?>">
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-guinda" type="submit" name="accion" value="buscar_ejemplar">Buscar ejemplar</button>
                </div>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($ejemplares): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <input type="hidden" name="matricula" value="<?= bd_e($lector['MATRICULA_USUARIO']) ?>">
            <input type="hidden" name="lector_confirmado" value="<?= (int) $lector['ID_USUARIO'] ?>">
            <input type="hidden" name="buscar_ejemplar" value="<?= bd_e($buscarEjemplar) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="id_ejemplar">Selecciona el ejemplar *</label>
                    <select id="id_ejemplar" name="id_ejemplar" class="form-select" required>
                        <option value="">Selecciona un ejemplar</option>
                        <?php foreach ($ejemplares as $ejemplar): ?>
                            <option value="<?= (int) $ejemplar['ID_EJEMPLAR'] ?>" <?= $idEjemplar === (int) $ejemplar['ID_EJEMPLAR'] ? 'selected' : '' ?>>
                                <?= bd_e($ejemplar['TITULO'] . ' · ' . $ejemplar['CODIGO_EJEMPLAR'] . ' · ID ' . $ejemplar['ID_EJEMPLAR']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="fecha_prestamo">Fecha de préstamo *</label>
                    <input type="date" id="fecha_prestamo" name="fecha_prestamo" class="form-control"
                           min="1000-01-01" max="<?= bd_e($plazos['HOY']) ?>" required value="<?= bd_e($fechaPrestamo) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="dias_prestamo">Días de préstamo</label>
                    <input id="dias_prestamo" type="number" class="form-control" readonly value="<?= BD_DIAS_PRESTAMO ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="limite">Fecha límite de devolución</label>
                    <input type="date" id="limite" class="form-control" readonly
                           value="<?= $fechaPrestamo === $plazos['HOY'] ? bd_e($plazos['DEVOLUCION']) : '' ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" class="form-control" rows="2" maxlength="500"><?= bd_e($observaciones) ?></textarea>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button class="btn btn-guinda" type="submit" name="accion" value="entregar">Confirmar entrega</button>
                <a class="btn btn-crema" href="solicitudes.php?vista=prestamos">Cancelar</a>
            </div>
        </form>
        <script>
            const fechaPrestamo = document.getElementById('fecha_prestamo');
            const diasPrestamo = document.getElementById('dias_prestamo').valueAsNumber;
            const limitePrestamo = document.getElementById('limite');
            function calcularLimitePrestamo() {
                limitePrestamo.value = fechaPrestamo.validity.valid
                    ? new Date(fechaPrestamo.valueAsNumber + diasPrestamo * 86400000).toISOString().slice(0, 10)
                    : '';
            }
            fechaPrestamo.addEventListener('input', calcularLimitePrestamo);
            window.addEventListener('pageshow', calcularLimitePrestamo);
        </script>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
