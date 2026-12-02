<?php
require __DIR__ . '/_acceso.php';

$pagina = 'editoriales.php';
$titulo = 'Gestión de editoriales';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$rutaAccion = 'editorial_registrar.php';
$textoAccion = '+ Registrar';
$buscar = bd_texto($_GET, 'buscar');
$str = "SELECT ID_EDITORIAL, NOMBRE_EDITORIAL, PAIS FROM EDITORIAL";
if ($buscar !== '') {
    $str .= " WHERE NOMBRE_EDITORIAL LIKE ? OR PAIS LIKE ?";
}
$str .= " ORDER BY NOMBRE_EDITORIAL, PAIS, ID_EDITORIAL";
$patron = '%' . $buscar . '%';
$resultado = $buscar === '' ? bd_consulta($conexion, $str) : bd_consulta($conexion, $str, 'ss', $patron, $patron);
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
            <form method="get" class="panel-filtro mb-4" role="search">
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label class="form-label" for="buscar">Buscar por editorial o país</label>
                        <input type="search" id="buscar" name="buscar" class="form-control" maxlength="150" value="<?= bd_e($buscar) ?>">
                    </div>
                    <div class="col-md-auto"><button type="submit" class="btn btn-guinda">Buscar</button></div>
                </div>
            </form>
            <section class="tarjeta-tabla" aria-label="Editoriales registradas">
                <div class="table-responsive">
                    <table class="table tabla-bibliodesk mb-0">
                        <thead><tr>
                            <th scope="col">Editorial</th>
                            <th scope="col">País</th>
                            <th scope="col">Acciones</th>
                        </tr></thead>
                        <tbody>
                        <?php while ($editorial = mysqli_fetch_assoc($resultado)): ?>
                            <tr>
                                <th scope="row" class="fw-normal"><?= bd_e($editorial['NOMBRE_EDITORIAL']) ?></th>
                                <td><?= bd_e($editorial['PAIS'] ?: 'Sin registrar') ?></td>
                                <td><a class="enlace-accion" href="editorial_registrar.php?id=<?= (int) $editorial['ID_EDITORIAL'] ?>">Ver / editar</a></td>
                            </tr>
                        <?php endwhile; ?>
                        <?php if (mysqli_num_rows($resultado) === 0): ?>
                            <tr><td colspan="3">No se encontraron editoriales.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
