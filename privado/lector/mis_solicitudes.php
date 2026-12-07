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
    'solicitud_enviada' => ['tipo' => 'success', 'texto' => 'Solicitud enviada. El personal la revisará pronto.'],
    'cancelada'         => ['tipo' => 'success', 'texto' => 'La solicitud fue cancelada.'],
];
$alerta = $mensajes[$_GET['mensaje'] ?? ''] ?? null;

// Cancelar una solicitud propia (pendiente o aprobada)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idSolicitud = (int)($_POST['id_solicitud'] ?? 0);

    // Si ya tenía ejemplar reservado, se libera
    $sql = "UPDATE EJEMPLAR E
            INNER JOIN SOLICITUD_PRESTAMO S ON S.ID_EJEMPLAR = E.ID_EJEMPLAR
            SET E.DISPONIBILIDAD = 'DISPONIBLE'
            WHERE S.ID_SOLICITUD = ? AND S.ID_USUARIO = ? AND S.ESTADO = 'APROBADA' AND E.DISPONIBILIDAD = 'RESERVADO'";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $idSolicitud, $idUsuario);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Se cancela la solicitud
    $sql = "UPDATE SOLICITUD_PRESTAMO
            SET ESTADO = 'CANCELADA', FECHA_CIERRE = NOW(), MOTIVO = 'Cancelada por el lector'
            WHERE ID_SOLICITUD = ? AND ID_USUARIO = ? AND ESTADO IN ('PENDIENTE','APROBADA')";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $idSolicitud, $idUsuario);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header('Location: mis_solicitudes.php?mensaje=cancelada');
    exit;
}

// Pestañas de filtro (el SQL es fijo, no viene del usuario)
$filtros = [
    ''            => ['Todas',               ''],
    'PENDIENTE'   => ['En revisión',         " AND S.ESTADO = 'PENDIENTE'"],
    'APROBADA'    => ['Listas para recoger', " AND S.ESTADO = 'APROBADA'"],
    'FINALIZADAS' => ['Finalizadas',         " AND S.ESTADO IN ('ATENDIDA','RECHAZADA','CANCELADA','VENCIDA')"],
];
$estado = (string)($_GET['estado'] ?? '');
if (!isset($filtros[$estado])) {
    $estado = '';
}
$buscar = trim((string)($_GET['q'] ?? ''));

// Texto y color de cada estado
$etiquetas = [
    'PENDIENTE' => ['En revisión',        'bg-warning text-dark'],
    'APROBADA'  => ['Listo para recoger', 'bg-success'],
    'ATENDIDA'  => ['Atendida',           'bg-secondary'],
    'RECHAZADA' => ['Rechazada',          'bg-danger'],
    'CANCELADA' => ['Cancelada',          'bg-secondary'],
    'VENCIDA'   => ['Vencida',            'bg-danger'],
];

$sql = "SELECT S.ID_SOLICITUD, S.FOLIO_SOLICITUD, S.FECHA_SOLICITUD, S.FECHA_LIMITE_RECOGIDA, S.ESTADO,
               L.TITULO, E.CODIGO_EJEMPLAR, U.MATRICULA_USUARIO,
               CONCAT(U.NOMBRE, ' ', U.APELLIDOP, ' ', IFNULL(U.APELLIDOM, '')) AS LECTOR
        FROM SOLICITUD_PRESTAMO S
        INNER JOIN USUARIO U ON S.ID_USUARIO = U.ID_USUARIO
        INNER JOIN LIBRO L ON S.ID_LIBRO = L.ID_LIBRO
        LEFT JOIN EJEMPLAR E ON S.ID_EJEMPLAR = E.ID_EJEMPLAR
        WHERE S.ID_USUARIO = ?" . $filtros[$estado][1];
$tipos  = 'i';
$params = [$idUsuario];

if ($buscar !== '') {
    $sql .= " AND (S.FOLIO_SOLICITUD LIKE ? OR U.MATRICULA_USUARIO LIKE ? OR L.TITULO LIKE ?)";
    $like = "%$buscar%";
    $tipos .= 'sss';
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY S.FECHA_SOLICITUD DESC";

$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, $tipos, ...$params);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$solicitudes = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $solicitudes[] = $fila;
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis solicitudes - BiblioDesk</title>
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
                        <a href="catalogo.php" class="nav-link text-white">Catálogo</a>
                        <a href="mis_solicitudes.php" class="nav-link text-white active">Mis solicitudes</a>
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
                <span class="small text-muted">Mis solicitudes</span>
                <span class="small"><?= e($nombreUsuario) ?> &middot; lector</span>
            </header>

            <main class="p-4 flex-grow-1">

                <?php if ($alerta): ?>
                    <div class="alert alert-<?= e($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
                        <?= e($alerta['texto']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                <?php endif; ?>

                <div class="migas mb-1">BiblioDesk · Biblioteca</div>
                <h1 class="h2 serif fw-normal mb-1">Mis solicitudes</h1>
                <p class="text-muted small mb-3">Revisa el estado de las solicitudes y los plazos de recogida.</p>

                <!-- Pestañas -->
                <ul class="nav nav-pills gap-2 mb-3">
                    <?php foreach ($filtros as $clave => $datos): ?>
                        <li class="nav-item">
                            <a href="?estado=<?= e($clave) ?>" class="nav-link py-1 <?= $estado === (string)$clave ? 'active' : 'bg-crema text-dark' ?>"><?= e($datos[0]) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- Buscador -->
                <form method="get" class="card bg-crema border-0 mb-3">
                    <div class="card-body">
                        <input type="hidden" name="estado" value="<?= e($estado) ?>">
                        <label class="form-label small fw-bold" for="q">Buscar por folio, matrícula o título</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="q" name="q" value="<?= e($buscar) ?>">
                            <button type="submit" class="btn btn-guinda fw-semibold">Buscar</button>
                        </div>
                    </div>
                </form>

                <!-- Tabla -->
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th>Folio</th>
                                    <th>Lector / matrícula</th>
                                    <th>Libro / ejemplar</th>
                                    <th>Fecha de solicitud</th>
                                    <th>Límite de recogida</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($solicitudes as $s): ?>
                                    <tr>
                                        <td><?= e($s['FOLIO_SOLICITUD']) ?></td>
                                        <td><?= e($s['LECTOR']) ?><br><?= e($s['MATRICULA_USUARIO']) ?></td>
                                        <td><?= e($s['TITULO']) ?><br><?= e($s['CODIGO_EJEMPLAR'] ?: 'Sin asignar') ?></td>
                                        <td><?= e($s['FECHA_SOLICITUD']) ?></td>
                                        <td><?= $s['FECHA_LIMITE_RECOGIDA'] ? e($s['FECHA_LIMITE_RECOGIDA']) : 'Por confirmar' ?></td>
                                        <td><span class="badge <?= e($etiquetas[$s['ESTADO']][1]) ?>"><?= e($etiquetas[$s['ESTADO']][0]) ?></span></td>
                                        <td>
                                            <?php if ($s['ESTADO'] === 'PENDIENTE' || $s['ESTADO'] === 'APROBADA'): ?>
                                                <form method="post" onsubmit="return confirm('¿Cancelar esta solicitud?');">
                                                    <input type="hidden" name="id_solicitud" value="<?= (int)$s['ID_SOLICITUD'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($solicitudes)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            No hay solicitudes en esta vista. Puedes pedir un libro desde el <a href="catalogo.php">catálogo</a>.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>