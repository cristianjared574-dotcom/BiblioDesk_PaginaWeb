<?php
session_start();

// Solo entra un lector con sesión activa
if ((!isset($_SESSION['usuario_id']) && !isset($_SESSION['admin_id']))
    || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'LECTOR') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$idUsuario     = (int)($_SESSION['usuario_id'] ?? $_SESSION['admin_id']);
$nombreUsuario = (string)($_SESSION['usuario_nombre'] ?? $_SESSION['admin_nombre'] ?? 'Lector');
$primerNombre  = explode(' ', trim($nombreUsuario))[0];
$alerta        = null;

// Escapa texto para mostrarlo en HTML
function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Imagen de portada (busca en uploads/galeria y uploads/portadas)
function portada($ruta, $titulo) {
    $archivo = basename((string)$ruta);
    foreach (['galeria', 'portadas'] as $carpeta) {
        if ($archivo !== '' && file_exists(__DIR__ . "/../../uploads/$carpeta/$archivo")) {
            return '<img src="../../uploads/' . $carpeta . '/' . e($archivo) . '" alt="Portada de ' . e($titulo) . '" class="portada rounded">';
        }
    }
    return '<div class="portada rounded bg-secondary text-white d-flex align-items-center justify-content-center text-center p-2 small">' . e($titulo) . '</div>';
}
$mensajes = [
    'ya_solicitado'    => ['tipo' => 'warning', 'texto' => 'Ya tienes una solicitud abierta para este libro.'],
    'sin_ejemplares'   => ['tipo' => 'warning', 'texto' => 'Por ahora no hay ejemplares disponibles de este libro.'],
    'limite_alcanzado' => ['tipo' => 'warning', 'texto' => 'Alcanzaste el máximo de préstamos y solicitudes simultáneos.'],
];
$alerta = $mensajes[$_GET['error'] ?? ''] ?? null;

$idLibro = (int)($_GET['id'] ?? 0);

// Datos del libro
$sql = "SELECT L.*, ED.NOMBRE_EDITORIAL, C.NOMBRE_CATEGORIA,
               (SELECT GROUP_CONCAT(A.NOMBRE_COMPLETO SEPARATOR ', ')
                FROM LIBRO_AUTOR LA INNER JOIN AUTOR A ON LA.ID_AUTOR = A.ID_AUTOR
                WHERE LA.ID_LIBRO = L.ID_LIBRO) AS AUTORES,
               (SELECT COUNT(*) FROM EJEMPLAR E
                WHERE E.ID_LIBRO = L.ID_LIBRO AND E.DISPONIBILIDAD = 'DISPONIBLE') AS DISPONIBLES,
               (SELECT COUNT(*) FROM SOLICITUD_PRESTAMO S
                WHERE S.ID_LIBRO = L.ID_LIBRO AND S.ID_USUARIO = ? AND S.ESTADO IN ('PENDIENTE','APROBADA')) AS YA_SOLICITADO
        FROM LIBRO L
        INNER JOIN EDITORIAL ED ON L.ID_EDITORIAL = ED.ID_EDITORIAL
        INNER JOIN CATEGORIA C ON L.ID_CATEGORIA = C.ID_CATEGORIA
        WHERE L.ID_LIBRO = ? AND L.ESTADO = 'ACTIVO'";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $idUsuario, $idLibro);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$libro = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

if (!$libro) {
    header('Location: catalogo.php?error=libro_no_encontrado');
    exit;
}

// Solicitar préstamo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Máximo permitido (tabla de configuración)
    $resultado = mysqli_query($conexion, "SELECT MAX_PRESTAMOS_SIMULTANEOS FROM CONFIGURACION_PRESTAMO WHERE ID_CONFIGURACION = 1");
    $config = mysqli_fetch_assoc($resultado);

    // Préstamos en curso + solicitudes abiertas del lector
    $sql = "SELECT
                (SELECT COUNT(*) FROM PRESTAMO WHERE ID_USUARIO = ? AND FECHA_DEVOLUCION_REAL IS NULL) +
                (SELECT COUNT(*) FROM SOLICITUD_PRESTAMO WHERE ID_USUARIO = ? AND ESTADO IN ('PENDIENTE','APROBADA')) AS OCUPADOS";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $idUsuario, $idUsuario);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $fila = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($stmt);

    if ((int)$libro['YA_SOLICITADO'] > 0) {
        header("Location: libro.php?id=$idLibro&error=ya_solicitado");
        exit;
    }
    if ((int)$libro['DISPONIBLES'] < 1) {
        header("Location: libro.php?id=$idLibro&error=sin_ejemplares");
        exit;
    }
    if ((int)$fila['OCUPADOS'] >= (int)$config['MAX_PRESTAMOS_SIMULTANEOS']) {
        header("Location: libro.php?id=$idLibro&error=limite_alcanzado");
        exit;
    }

    // Se guarda con un folio temporal...
    $folioTemporal = uniqid('T');
    $sql = "INSERT INTO SOLICITUD_PRESTAMO (FOLIO_SOLICITUD, ID_USUARIO, ID_LIBRO) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, 'sii', $folioTemporal, $idUsuario, $idLibro);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $idSolicitud = mysqli_insert_id($conexion);

    // ...y luego el folio definitivo: SOL0001, SOL0002, ...
    $folio = 'SOL' . str_pad((string)$idSolicitud, 4, '0', STR_PAD_LEFT);
    $sql = "UPDATE SOLICITUD_PRESTAMO SET FOLIO_SOLICITUD = ? WHERE ID_SOLICITUD = ?";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $folio, $idSolicitud);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header('Location: mis_solicitudes.php?mensaje=solicitud_enviada');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Solo colores de marca y detalles que Bootstrap no trae */
        body { background-color: #fcfaf5; color: #2c241e; }
        h1, h2, h3, h4, h5, h6, .serif { font-family: Georgia, "Times New Roman", serif; }
        h1, h2, h3, h4, h5, h6 { color: #241911; }
        .bg-cafe { background-color: #3b2316; }
        .bg-crema { background-color: #f3ead3; }
        .migas { font-size: 0.7rem; letter-spacing: 0.06em; text-transform: uppercase; font-weight: 700; color: #a2492f; }
        .sidebar-label { font-size: 0.68rem; letter-spacing: 0.08em; font-weight: 700; color: #d7b26d; }
        .portada { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; }
        .nav-pills .nav-link { font-size: 0.88rem; padding: 0.55rem 0.75rem; }
        .nav-pills .nav-link.active { background-color: #691b14; }
        .nav-pills .nav-link:not(.active):hover { background-color: rgba(255, 255, 255, 0.08); }
        .btn-guinda { background-color: #691b14; color: #fff; border: 0; }
        .btn-guinda:hover { background-color: #51130e; color: #fff; }
        .btn-crema { background-color: #f3ead3; color: #2c241e; border: 0; }
        .btn-crema:hover { background-color: #e7d8b5; color: #2c241e; }
        .table thead th { background-color: #f3ead3; }
        .contenido-panel { min-width: 0; }
        .toggler-lector {
            border-color: rgba(245, 239, 230, 0.5);
            padding: 0.35rem 0.6rem;
        }
        .toggler-lector:focus {
            box-shadow: 0 0 0 0.2rem rgba(243, 234, 211, 0.25);
        }
        .toggler-lector .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(245, 239, 230, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2.2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        @media (min-width: 768px) {
            .sidebar-lector { min-height: 100vh; }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0">

        <!-- Menú lateral -->
        <aside class="col-12 col-md-3 col-xl-2 bg-cafe text-white sidebar-lector sticky-top">
            <div class="position-md-sticky top-0 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <a href="inicio.php" class="text-decoration-none text-white d-block px-2">
                        <div class="fw-bold fs-4 serif text-white">BiblioDesk</div>
                        <div class="small" style="font-size: 0.65rem; letter-spacing: 0.08em;">UN ESPACIO PARA DESCUBRIR</div>
                    </a>

                    <button class="navbar-toggler toggler-lector d-md-none" type="button"
                            data-bs-toggle="collapse" data-bs-target="#menuLectorBD"
                            aria-controls="menuLectorBD" aria-expanded="false"
                            aria-label="Alternar menú">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <div class="collapse d-md-block mt-3" id="menuLectorBD">
                    <div class="sidebar-label px-2 mb-2">LECTOR</div>

                    <nav class="nav nav-pills flex-column mb-3">
                        <a href="inicio.php" class="nav-link text-white">Mi cuenta</a>
                        <a href="catalogo.php" class="nav-link text-white active">Catálogo</a>
                        <a href="mis_solicitudes.php" class="nav-link text-white">Mis solicitudes</a>
                        <a href="mis_prestamos.php" class="nav-link text-white">Mis préstamos</a>
                        <a href="mi_perfil.php" class="nav-link text-white">Mi perfil</a>
                    </nav>

                    <a href="../logout.php" class="btn btn-crema btn-sm fw-semibold">Cerrar sesión</a>
                </div>
            </div>
        </aside>

        <!-- Contenido -->
        <div class="col-12 col-md d-flex flex-column contenido-panel">
            <header class="bg-crema d-flex justify-content-between align-items-center px-4 py-3">
                <span class="small text-muted">Catálogo</span>
                <span class="small"><?= e($nombreUsuario) ?> &middot; lector</span>
            </header>

            <main class="p-4 flex-grow-1">

                <?php if ($alerta): ?>
                    <div class="alert alert-<?= e($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
                        <?= e($alerta['texto']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                <?php endif; ?>

                <a href="catalogo.php" class="small text-decoration-none">&larr; Volver al catálogo</a>

                <div class="row g-4 mt-1">
                    <div class="col-8 col-sm-5 col-md-4 col-lg-3">
                        <?= portada($libro['RUTA_PORTADA'], $libro['TITULO']) ?>
                    </div>
                    <div class="col-12 col-md-8 col-lg-9">
                        <h1 class="h2 serif fw-normal mb-1"><?= e($libro['TITULO']) ?></h1>
                        <p class="mb-3"><?= e($libro['AUTORES']) ?></p>

                        <?php if (!empty($libro['DESCRIPCION'])): ?>
                            <p><?= nl2br(e($libro['DESCRIPCION'])) ?></p>
                        <?php endif; ?>

                        <dl class="row small">
                            <dt class="col-4 col-md-3">Editorial</dt><dd class="col-8 col-md-9"><?= e($libro['NOMBRE_EDITORIAL']) ?></dd>
                            <dt class="col-4 col-md-3">Categoría</dt><dd class="col-8 col-md-9"><?= e($libro['NOMBRE_CATEGORIA']) ?></dd>
                            <dt class="col-4 col-md-3">ISBN</dt><dd class="col-8 col-md-9"><?= e($libro['ISBN'] ?: '—') ?></dd>
                            <dt class="col-4 col-md-3">Año / edición</dt><dd class="col-8 col-md-9"><?= e($libro['ANIO_PUBLICACION'] ?: '—') ?> · <?= e($libro['EDICION'] ?: '—') ?></dd>
                            <dt class="col-4 col-md-3">Páginas</dt><dd class="col-8 col-md-9"><?= e($libro['NUMERO_PAGINAS'] ?: '—') ?></dd>
                            <dt class="col-4 col-md-3">Disponibles</dt><dd class="col-8 col-md-9"><?= (int)$libro['DISPONIBLES'] ?> ejemplares</dd>
                        </dl>

                        <?php if ((int)$libro['YA_SOLICITADO'] > 0): ?>
                            <div class="alert alert-info d-inline-block py-2 small">Ya tienes una solicitud abierta de este libro.</div>
                        <?php elseif ((int)$libro['DISPONIBLES'] < 1): ?>
                            <button type="button" class="btn btn-guinda" disabled>Sin ejemplares disponibles</button>
                        <?php else: ?>
                            <form method="post">
                                <button type="submit" class="btn btn-guinda fw-semibold">Solicitar préstamo</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            </main>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>