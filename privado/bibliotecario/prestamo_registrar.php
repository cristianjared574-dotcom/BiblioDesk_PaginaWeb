<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$pagina = 'prestamos.php';
$titulo = 'Préstamos y devoluciones';
$descripcion = 'Entrega, seguimiento y devolución de ejemplares.';
$error = '';
$idUsuario = 0;
$idEjemplar = 0;
$observaciones = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $idUsuario = bd_id($_POST, 'id_usuario');
    $idEjemplar = bd_id($_POST, 'id_ejemplar');
    $observaciones = bd_texto($_POST, 'observaciones');
    if (!$idUsuario || !$idEjemplar) {
        $error = 'Selecciona el lector y el ejemplar.';
    } else {
        mysqli_begin_transaction($conexion);
        try {
            $idPrestamo = bd_registrar_entrega($conexion, $idUsuario, $idEjemplar, $idEmpleado, $observaciones);
            mysqli_commit($conexion);
            bd_aviso('Se registró el préstamo de mostrador.', 'prestamo_detalle.php?id=' . $idPrestamo);
        } catch (DomainException | mysqli_sql_exception $excepcion) {
            mysqli_rollback($conexion);
            $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : bd_error($excepcion);
        }
    }
}
$plazos = bd_plazos($conexion);
$str = "SELECT ID_USUARIO, MATRICULA_USUARIO, CONCAT_WS(' ', NOMBRE, APELLIDOP, NULLIF(APELLIDOM, '')) AS NOMBRE_COMPLETO
        FROM USUARIO WHERE ESTADO = 'ACTIVO' ORDER BY NOMBRE, APELLIDOP";
$lectores = bd_consulta($conexion, $str);
$str = "SELECT e.ID_EJEMPLAR, e.CODIGO_EJEMPLAR, l.TITULO
        FROM EJEMPLAR e JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
        WHERE e.DISPONIBILIDAD = 'DISPONIBLE' AND l.ESTADO = 'ACTIVO'
        ORDER BY l.TITULO, e.CODIGO_EJEMPLAR";
$ejemplares = bd_consulta($conexion, $str);
require __DIR__ . '/_encabezado.php';
?>
<section class="tarjeta-tabla">
    <h2 class="h3 titulo-serif">Préstamo de mostrador</h2>
    <?php if (!mysqli_num_rows($lectores) || !mysqli_num_rows($ejemplares)): ?>
        <p>Para registrar un préstamo necesitas un lector activo y un ejemplar disponible.</p>
        <a href="prestamos.php" class="btn btn-crema">Volver al listado</a>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="id_usuario">Lector y matrícula *</label>
                    <select id="id_usuario" name="id_usuario" class="form-select" required>
                        <option value="">Selecciona un lector</option>
                        <?php while ($lector = mysqli_fetch_assoc($lectores)): ?>
                            <option value="<?= (int) $lector['ID_USUARIO'] ?>" <?= $idUsuario === (int) $lector['ID_USUARIO'] ? 'selected' : '' ?>>
                                <?= bd_e($lector['NOMBRE_COMPLETO'] . ' · ' . $lector['MATRICULA_USUARIO']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="id_ejemplar">Libro y ejemplar *</label>
                    <select id="id_ejemplar" name="id_ejemplar" class="form-select" required>
                        <option value="">Selecciona un ejemplar</option>
                        <?php while ($ejemplar = mysqli_fetch_assoc($ejemplares)): ?>
                            <option value="<?= (int) $ejemplar['ID_EJEMPLAR'] ?>" <?= $idEjemplar === (int) $ejemplar['ID_EJEMPLAR'] ? 'selected' : '' ?>>
                                <?= bd_e($ejemplar['TITULO'] . ' · ' . $ejemplar['CODIGO_EJEMPLAR']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="limite">Fecha límite de devolución</label>
                    <input type="date" id="limite" class="form-control" readonly value="<?= bd_e($plazos['DEVOLUCION']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" class="form-control" rows="2" maxlength="500"><?= bd_e($observaciones) ?></textarea>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button class="btn btn-guinda" type="submit">Registrar entrega</button>
                <a href="prestamos.php" class="btn btn-crema">Cancelar</a>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
