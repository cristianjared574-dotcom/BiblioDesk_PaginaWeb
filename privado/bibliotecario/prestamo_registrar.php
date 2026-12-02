<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$pagina = 'solicitudes.php';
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
            <section class="tarjeta-tabla">
                <h2 class="h3 titulo-serif">Préstamo de mostrador</h2>
                <?php if (!mysqli_num_rows($lectores) || !mysqli_num_rows($ejemplares)): ?>
                    <p>Para registrar un préstamo necesitas un lector activo y un ejemplar disponible.</p>
                    <a href="solicitudes.php?vista=prestamos" class="btn btn-crema">Volver al listado</a>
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
                            <a href="solicitudes.php?vista=prestamos" class="btn btn-crema">Cancelar</a>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </main>
        <footer class="pie-panel px-3 px-md-4 py-3">
            <p class="small mb-0">BiblioDesk · Proyecto académico</p>
        </footer>
    </div>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
