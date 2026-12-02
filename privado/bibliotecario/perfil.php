<?php
require_once __DIR__ . '/_acceso.php';

$pagina = 'perfil.php';
$titulo = 'Mi perfil';
$descripcion = 'Consulta tus datos como bibliotecario.';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    $error = 'Los datos de este perfil se muestran en modo consulta.';
}

$str = "SELECT MATRICULA_EMPLEADO, CORREO, TELEFONO, FECHA_REGISTRO,
               CONCAT_WS(' ', NOMBRE, APELLIDOP, NULLIF(APELLIDOM, '')) AS NOMBRE_COMPLETO
        FROM EMPLEADO WHERE ID_EMPLEADO = ? AND ROL = 'BIBLIOTECARIO' AND ESTADO = 'ACTIVO'";
$empleado = bd_fila($conexion, $str, 'i', $idEmpleado);
if (!$empleado) {
    header('Location: ../logout.php');
    exit;
}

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
            <section class="tarjeta-tabla" aria-labelledby="datosPerfil">
                <h2 class="h3 titulo-serif mb-4" id="datosPerfil"><?= bd_e($empleado['NOMBRE_COMPLETO']) ?></h2>
                <dl class="row g-3 mb-0">
                    <div class="col-md-6">
                        <dt>Matrícula</dt>
                        <dd class="mb-0"><?= bd_e($empleado['MATRICULA_EMPLEADO']) ?></dd>
                    </div>
                    <div class="col-md-6">
                        <dt>Rol</dt>
                        <dd class="mb-0">Bibliotecario</dd>
                    </div>
                    <div class="col-md-6">
                        <dt>Correo electrónico</dt>
                        <dd class="mb-0 text-break"><?= bd_e($empleado['CORREO']) ?></dd>
                    </div>
                    <div class="col-md-6">
                        <dt>Teléfono</dt>
                        <dd class="mb-0"><?= bd_e($empleado['TELEFONO'] ?: 'Sin registrar') ?></dd>
                    </div>
                    <div class="col-md-6">
                        <dt>Fecha de registro</dt>
                        <dd class="mb-0"><?= bd_e($empleado['FECHA_REGISTRO']) ?></dd>
                    </div>
                </dl>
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
