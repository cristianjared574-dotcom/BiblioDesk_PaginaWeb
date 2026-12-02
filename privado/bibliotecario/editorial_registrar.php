<?php
require __DIR__ . '/_acceso.php';

$pagina = 'editoriales.php';
$titulo = 'Gestión de editoriales';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$idEditorial = bd_id($_GET, 'id');
$nombreEditorial = '';
$pais = 'México';
$error = '';
$editorial = null;
if (isset($_GET['id'])) {
    $str = "SELECT NOMBRE_EDITORIAL, PAIS FROM EDITORIAL WHERE ID_EDITORIAL = ?";
    $editorial = bd_fila($conexion, $str, 'i', $idEditorial);
    if ($editorial === null) {
        http_response_code(404);
        $error = 'La editorial no existe.';
    } else {
        $nombreEditorial = $editorial['NOMBRE_EDITORIAL'];
        $pais = $editorial['PAIS'] ?: 'México';
    }
}
$mostrarFormulario = !isset($_GET['id']) || $editorial !== null;

// Países y territorios del selector de editoriales.
$paises = ['México'];


if ($editorial !== null && $editorial['PAIS'] && !in_array($editorial['PAIS'], $paises, true)) {
    $paises[] = $editorial['PAIS'];
}

if ($mostrarFormulario && $_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $nombreEditorial = trim(preg_replace('/\s+/u', ' ', bd_texto($_POST, 'nombre')) ?? '');
    $pais = bd_texto($_POST, 'pais');

    try {
        if ($nombreEditorial === '' || bd_longitud($nombreEditorial) > 150 || !in_array($pais, $paises, true)) {
            throw new DomainException('Escribe un nombre válido y selecciona un país del catálogo.');
        }

        // Coordina altas y ediciones simultáneas de editoriales desde este módulo.
        $bloqueo = bd_fila($conexion, "SELECT CONCAT('bd.editoriales.', SHA1(DATABASE())) AS NOMBRE")['NOMBRE'];
        if ((int) (bd_fila($conexion, "SELECT GET_LOCK(?, 5) AS OBTENIDO", 's', $bloqueo)['OBTENIDO'] ?? 0) !== 1) {
            throw new DomainException('Hay otro registro en proceso. Inténtalo de nuevo.');
        }

        try {
            $str = "SELECT ID_EDITORIAL FROM EDITORIAL
                    WHERE ID_EDITORIAL <> ?
                      AND TRIM(REGEXP_REPLACE(NOMBRE_EDITORIAL, '[[:space:]]+', ' ')) = ?
                      AND (TRIM(PAIS) = ? OR NULLIF(TRIM(PAIS), '') IS NULL)
                    LIMIT 1";
            if (bd_fila($conexion, $str, 'iss', $idEditorial, $nombreEditorial, $pais)) {
                throw new DomainException('Ya existe una editorial con ese nombre y país o con el país pendiente de registrar.');
            }

            if ($idEditorial) {
                $str = "UPDATE EDITORIAL SET NOMBRE_EDITORIAL = ?, PAIS = ? WHERE ID_EDITORIAL = ?";
                bd_consulta($conexion, $str, 'ssi', $nombreEditorial, $pais, $idEditorial);
            } else {
                $str = "INSERT INTO EDITORIAL (NOMBRE_EDITORIAL, PAIS) VALUES (?, ?)";
                bd_consulta($conexion, $str, 'ss', $nombreEditorial, $pais);
            }
        } finally {
            bd_fila($conexion, "SELECT RELEASE_LOCK(?) AS LIBERADO", 's', $bloqueo);
        }
        bd_aviso($idEditorial ? 'La editorial se actualizó correctamente.' : 'La editorial se registró correctamente.', 'editoriales.php');
    } catch (DomainException $excepcion) {
        $error = $excepcion->getMessage();
    } catch (mysqli_sql_exception $excepcion) {
        $error = $excepcion->getCode() === 1062 ? 'Ya existe una editorial con esos datos.' : bd_error($excepcion);
    }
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
            <?php if ($mostrarFormulario): ?>
            <section class="tarjeta-tabla" aria-labelledby="tituloEditorial">
                <h2 id="tituloEditorial" class="h3 titulo-serif"><?= $idEditorial ? 'Editar editorial' : 'Registro' ?></h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="nombre">Editorial *</label>
                            <input class="form-control" id="nombre" name="nombre" maxlength="150" required value="<?= bd_e($nombreEditorial) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pais">País *</label>
                            <select id="pais" name="pais" class="form-select" required>
                                <option value="">Selecciona un país</option>
                                <?php foreach ($paises as $nombrePais): ?>
                                <option value="<?= bd_e($nombrePais) ?>" <?= $pais === $nombrePais ? 'selected' : '' ?>><?= bd_e($nombrePais) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-guinda px-4">Guardar</button>
                        <a href="editoriales.php" class="btn btn-crema px-4">Cancelar</a>
                    </div>
                </form>
            </section>
            <?php else: ?>
            <a href="editoriales.php" class="btn btn-crema">Volver al listado</a>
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
