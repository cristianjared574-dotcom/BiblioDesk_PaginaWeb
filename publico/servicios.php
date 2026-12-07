<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$filtroCat = trim((string)($_GET['cat'] ?? 'Todos'));

$categoriasServicios = ['Todos'];
$resCats = mysqli_query(
    $conexion,
    "SELECT DISTINCT CATEGORIA
     FROM SERVICIO_BIBLIOTECA
     WHERE ESTADO = 'ACTIVO'
     ORDER BY ID_SERVICIO ASC"
);
if ($resCats) {
    while ($filaCat = mysqli_fetch_assoc($resCats)) {
        $cat = trim((string)($filaCat['CATEGORIA'] ?? ''));
        if ($cat !== '' && !in_array($cat, $categoriasServicios, true)) {
            $categoriasServicios[] = $cat;
        }
    }
    mysqli_free_result($resCats);
}

if (!in_array($filtroCat, $categoriasServicios, true)) {
    $filtroCat = 'Todos';
}

$servicios = [];
if ($filtroCat === 'Todos') {
    $stmtSrv = mysqli_prepare(
        $conexion,
        "SELECT ID_SERVICIO, CATEGORIA, TITULO, DESCRIPCION
         FROM SERVICIO_BIBLIOTECA
         WHERE ESTADO = 'ACTIVO'
         ORDER BY ID_SERVICIO ASC"
    );
} else {
    $stmtSrv = mysqli_prepare(
        $conexion,
        "SELECT ID_SERVICIO, CATEGORIA, TITULO, DESCRIPCION
         FROM SERVICIO_BIBLIOTECA
         WHERE ESTADO = 'ACTIVO' AND CATEGORIA = ?
         ORDER BY ID_SERVICIO ASC"
    );
    if ($stmtSrv) {
        mysqli_stmt_bind_param($stmtSrv, "s", $filtroCat);
    }
}

if ($stmtSrv) {
    mysqli_stmt_execute($stmtSrv);
    $resSrv = mysqli_stmt_get_result($stmtSrv);
    if ($resSrv) {
        while ($filaSrv = mysqli_fetch_assoc($resSrv)) {
            $servicios[] = $filaSrv;
        }
        mysqli_free_result($resSrv);
    }
    mysqli_stmt_close($stmtSrv);
}

$esCategoriaDerechos = (mb_strtolower($filtroCat, 'UTF-8') === 'derechos de los usuarios');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Servicios de la biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fcfaf5;
            color: #2c241e;
        }
        .navbar-bd, .footer-bd {
            background-color: #3b2316;
            color: #f5efe6;
        }
        .navbar-bd .nav-link { color: #f5efe6; font-size: 0.92rem; padding: 0.4rem 0.75rem; }
        .navbar-bd .nav-link:hover, .navbar-bd .nav-link:focus, .navbar-bd .nav-link.active { color: #f3ead3; }
        .navbar-bd .navbar-toggler {
            border-color: rgba(245, 239, 230, 0.45);
            padding: 0.35rem 0.6rem;
        }
        .navbar-bd .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(243, 234, 211, 0.25);
        }
        .navbar-bd .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(245, 239, 230, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2.2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        .dropdown-menu-bd .dropdown-item:hover, .dropdown-menu-bd .dropdown-item:focus { background-color: #e7d8b5; color: #2c241e; }

        .btn-filtro-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: 1px solid #e2d5b8;
            border-radius: 8px;
            padding: 0.45rem 0.95rem;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-filtro-bd:hover, .btn-filtro-bd:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .btn-filtro-bd.active {
            background-color: #691b14;
            color: #ffffff;
            border-color: #691b14;
        }
        .btn-filtro-bd.active:hover, .btn-filtro-bd.active:focus {
            background-color: #51130e;
            color: #ffffff;
            border-color: #51130e;
        }

        .tarjeta-servicio {
            background-color: #ffffff;
            border: 1px solid #ebe4d5;
            border-radius: 10px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 2px 6px rgba(44, 36, 30, 0.04);
        }
        .footer-bd a { color: #e8dccb; text-decoration: none; }
        .footer-bd a:hover { color: #ffffff; text-decoration: underline; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-bd px-3 px-md-5 py-3 sticky-top">
        <div class="container-fluid px-0">
            <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">BiblioDesk</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                    aria-expanded="false" aria-label="Alternar navegación">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
                <ul class="navbar-nav align-items-lg-center gap-lg-2 my-2 my-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="dropdownQuienesSomos"
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">¿Quiénes somos?</a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-bd" aria-labelledby="dropdownQuienesSomos">
                            <li><a class="dropdown-item" href="historia.php">Historia</a></li>
                            <li><a class="dropdown-item" href="mision.php">Misión</a></li>
                            <li><a class="dropdown-item" href="vision.php">Visión</a></li>
                            <li><a class="dropdown-item" href="objetivos.php">Objetivos</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="catalogo.php">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="noticias.php">Noticias</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">Iniciar sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="mb-4">
            <small class="text-uppercase fw-bold" style="color: #a67c37; letter-spacing: 1px;">Oferta bibliotecaria</small>
            <h1 class="fw-bold mt-1 mb-1">Servicios de la biblioteca</h1>
            <p class="text-muted mb-0">Conoce lo que ofrece la Biblioteca Pública Regional Lic. Benito Pablo Juárez García.</p>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php foreach ($categoriasServicios as $catItem): ?>
                <a href="servicios.php?cat=<?= urlencode($catItem) ?>"
                   class="btn btn-filtro-bd <?= $filtroCat === $catItem ? 'active' : '' ?>">
                    <?= htmlspecialchars($catItem, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($servicios)): ?>
            <?php if ($esCategoriaDerechos): ?>
                <div class="tarjeta-servicio">
                    <h2 class="h5 fw-bold mb-3">Derechos de los usuarios</h2>
                    <ul class="mb-0 ps-3 d-flex flex-column gap-2 small text-muted" style="line-height: 1.6;">
                        <?php foreach ($servicios as $servicio): ?>
                            <li>
                                <?php $desc = trim((string)($servicio['DESCRIPCION'] ?? '')); ?>
                                <?php $tit  = trim((string)($servicio['TITULO'] ?? '')); ?>
                                <?= htmlspecialchars($desc !== '' ? $desc : $tit, ENT_QUOTES, 'UTF-8') ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($servicios as $servicio): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="tarjeta-servicio">
                                <h2 class="h5 fw-bold mb-2"><?= htmlspecialchars((string)$servicio['TITULO'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars((string)$servicio['DESCRIPCION'], ENT_QUOTES, 'UTF-8')) ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="tarjeta-servicio text-center text-muted small">
                No hay servicios activos en esta categoría.
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer-bd py-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <h5 class="fw-bold mb-2">BiblioDesk</h5>
                    <p class="small mb-1 text-light">Un espacio para descubrir.</p>
                    <p class="small mb-1 text-light">Biblioteca Pública Regional</p>
                    <p class="small mb-3 text-light">Lic. Benito Pablo Juárez García</p>
                    <p class="small mb-0" style="color: #cbbba6; font-size: 0.78rem;">&copy; 2026 BiblioDesk · Proyecto académico UTHH</p>
                </div>
                <div class="col-12 col-sm-4 col-lg-2 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Ayuda y servicios</div>
                    <a href="servicios.php">Servicios</a>
                    <a href="preguntas_frecuentes.php">Preguntas frecuentes</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Contacto y ubicación</div>
                    <a href="contacto.php">Contacto</a>
                    <a href="ubicacion.php">Ubicación</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Información legal</div>
                    <a href="condiciones.php">Condiciones de uso</a>
                    <a href="reglamento.php">Reglamento</a>
                    <a href="privacidad.php">Aviso de privacidad</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>