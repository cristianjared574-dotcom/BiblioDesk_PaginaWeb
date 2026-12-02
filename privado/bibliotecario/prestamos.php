<?php
require __DIR__ . '/_acceso.php';

$accion = bd_texto($_GET, 'accion');
if ($accion === 'nuevo') {
    header('Location: prestamo_registrar.php');
    exit;
}
if ($accion === 'entrega') {
    header('Location: solicitudes.php?estado=recoger');
    exit;
}
if ($accion === 'devolucion') {
    $filtros = ['vista' => 'prestamos'];
    foreach (['estado', 'buscar', 'periodo', 'desde', 'hasta'] as $filtro) {
        $valor = bd_texto($_GET, $filtro);
        if ($valor !== '') {
            $filtros[$filtro] = $valor;
        }
    }
    $filtros['estado'] = 'abiertos';
    header('Location: solicitudes.php?' . http_build_query($filtros));
    exit;
}

$vistaInicial = 'prestamos';
require __DIR__ . '/_datos_listado_circulacion.php';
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
            <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Vistas de circulación">
                <?php foreach (['solicitudes' => 'Solicitudes', 'prestamos' => 'Préstamos y devoluciones'] as $clave => $etiqueta): ?>
                    <a href="solicitudes.php?<?= bd_e(http_build_query(['vista' => $clave] + $parametrosFiltro)) ?>"
                       class="btn <?= $vista === $clave ? 'btn-guinda' : 'btn-crema' ?>"
                       <?= $vista === $clave ? 'aria-current="page"' : '' ?>><?= bd_e($etiqueta) ?></a>
                <?php endforeach; ?>
            </nav>
            <?php require __DIR__ . '/_filtros_circulacion.php'; ?>
            <?php if (isset($resultado)): ?>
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
