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
// Contadores del lector
$sql = "SELECT
            (SELECT COUNT(*) FROM PRESTAMO WHERE ID_USUARIO = ? AND FECHA_DEVOLUCION_REAL IS NULL) AS EN_CURSO,
            (SELECT COUNT(*) FROM PRESTAMO WHERE ID_USUARIO = ? AND FECHA_DEVOLUCION_REAL IS NULL AND FECHA_LIMITE_DEVOLUCION < NOW()) AS ATRASADOS,
            (SELECT COUNT(*) FROM SOLICITUD_PRESTAMO WHERE ID_USUARIO = ? AND ESTADO = 'APROBADA') AS LISTAS,
            (SELECT COUNT(*) FROM SOLICITUD_PRESTAMO WHERE ID_USUARIO = ? AND ESTADO = 'PENDIENTE') AS EN_REVISION";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, 'iiii', $idUsuario, $idUsuario, $idUsuario, $idUsuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$total = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

// Préstamo en curso más próximo a vencer
$sql = "SELECT P.FECHA_LIMITE_DEVOLUCION, L.TITULO, L.RUTA_PORTADA,
               (SELECT GROUP_CONCAT(A.NOMBRE_COMPLETO SEPARATOR ', ')
                FROM LIBRO_AUTOR LA INNER JOIN AUTOR A ON LA.ID_AUTOR = A.ID_AUTOR
                WHERE LA.ID_LIBRO = L.ID_LIBRO) AS AUTORES
        FROM PRESTAMO P
        INNER JOIN EJEMPLAR E ON P.ID_EJEMPLAR = E.ID_EJEMPLAR
        INNER JOIN LIBRO L ON E.ID_LIBRO = L.ID_LIBRO
        WHERE P.ID_USUARIO = ? AND P.FECHA_DEVOLUCION_REAL IS NULL
        ORDER BY P.FECHA_LIMITE_DEVOLUCION ASC
        LIMIT 1";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$lectura = mysqli_fetch_assoc($resultado); // false si no tiene préstamo activo
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta - BiblioDesk</title>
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
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">

        <!-- Menú lateral -->
        <aside class="col-md-3 col-xl-2 bg-cafe text-white sticky-top">
            <div class="position-md-sticky top-0 p-3">
                <div class="d-flex align-items-center justify-content-between mb-md-3">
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

                <div class="collapse d-md-block mt-3 mt-md-0" id="menuLectorBD">
                    <div class="sidebar-label px-2 mb-2">LECTOR</div>

                    <nav class="nav nav-pills flex-column mb-3">
                        <a href="inicio.php" class="nav-link text-white active">Mi cuenta</a>
                        <a href="catalogo.php" class="nav-link text-white">Catálogo</a>
                        <a href="mis_solicitudes.php" class="nav-link text-white">Mis solicitudes</a>
                        <a href="mis_prestamos.php" class="nav-link text-white">Mis préstamos</a>
                        <a href="mi_perfil.php" class="nav-link text-white">Mi perfil</a>
                    </nav>

                    <a href="../logout.php" class="btn btn-crema btn-sm fw-semibold">Cerrar sesión</a>
                </div>
            </div>
        </aside>

        <!-- Contenido -->
        <div class="col d-flex flex-column">
            <header class="bg-crema d-flex justify-content-between align-items-center px-4 py-3">
                <span class="small text-muted">Mi cuenta</span>
                <span class="small"><?= e($nombreUsuario) ?> &middot; lector</span>
            </header>

            <main class="p-4 flex-grow-1">

                <?php if ($alerta): ?>
                    <div class="alert alert-<?= e($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
                        <?= e($alerta['texto']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                <?php endif; ?>

                <h1 class="h2 serif fw-normal mb-1">Hola, <?= e($primerNombre) ?>. Este es tu espacio de lectura.</h1>
                <p class="text-muted small mb-4">Tu próxima devolución y tus solicitudes, siempre a la vista.</p>

                <!-- Lectura en curso -->
                <div class="card bg-crema border-0 mb-4">
                    <div class="card-body p-4">
                        <?php if ($lectura): ?>
                            <div class="row g-4 align-items-center">
                                <div class="col-4 col-md-2"><?= portada($lectura['RUTA_PORTADA'], $lectura['TITULO']) ?></div>
                                <div class="col-12 col-md-10">
                                    <div class="small text-uppercase fw-semibold">Tu lectura en curso</div>
                                    <h2 class="h3 serif fw-normal mb-1"><?= e($lectura['TITULO']) ?></h2>
                                    <p class="mb-2"><?= e($lectura['AUTORES']) ?></p>
                                    <span class="badge <?= strtotime($lectura['FECHA_LIMITE_DEVOLUCION']) < time() ? 'bg-success' : 'bg-success' ?> mb-2">
                                        Devolver antes del <?= date('d/m/Y', strtotime($lectura['FECHA_LIMITE_DEVOLUCION'])) ?>
                                    </span>
                                    <p class="small mb-3">Consulta la fecha y los datos del ejemplar antes de acudir a la biblioteca.</p>
                                    <a href="mis_prestamos.php" class="btn btn-guinda btn-sm fw-semibold">Ver mi préstamo</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <h2 class="h4 serif fw-normal">No tienes préstamos activos.</h2>
                            <a href="catalogo.php" class="btn btn-guinda btn-sm fw-semibold mt-2">Ir al catálogo</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Métricas -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card bg-crema border-0"><div class="card-body">
                            <div class="h3 serif mb-1"><?= (int)$total['EN_CURSO'] ?></div>
                            <div class="small text-muted">Préstamos en curso</div>
                        </div></div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-crema border-0"><div class="card-body">
                            <div class="h3 serif mb-1"><?= (int)$total['LISTAS'] + (int)$total['EN_REVISION'] ?></div>
                            <div class="small text-muted">Solicitudes abiertas</div>
                        </div></div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-crema border-0"><div class="card-body">
                            <div class="h3 serif mb-1"><?= (int)$total['ATRASADOS'] ?></div>
                            <div class="small text-muted">Préstamos atrasados</div>
                        </div></div>
                    </div>
                </div>

                <!-- Avisos -->
                <div class="row g-3">
                    <?php if ((int)$total['LISTAS'] > 0): ?>
                        <div class="col-md-6">
                            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                                <h3 class="h5 serif fw-normal">Un libro te espera</h3>
                                <p class="small text-muted">Tu solicitud está lista para recoger. Revisa la fecha límite y los datos de entrega.</p>
                                <a href="mis_solicitudes.php?estado=APROBADA" class="btn btn-crema btn-sm fw-semibold">Ver solicitud lista</a>
                            </div></div>
                        </div>
                    <?php endif; ?>
                    <?php if ((int)$total['EN_REVISION'] > 0): ?>
                        <div class="col-md-6">
                            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                                <h3 class="h5 serif fw-normal">Solicitud en revisión</h3>
                                <p class="small text-muted">El personal está revisando tu solicitud. Consulta su estado y detalle.</p>
                                <a href="mis_solicitudes.php?estado=PENDIENTE" class="btn btn-crema btn-sm fw-semibold">Consultar solicitud</a>
                            </div></div>
                        </div>
                    <?php endif; ?>
                </div>

            </main>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>