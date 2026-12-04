<?php
session_start();

$rolSesion = strtoupper(trim((string)($_SESSION['rol'] ?? '')));
if (empty($_SESSION['admin_id']) || !in_array($rolSesion, ['ADMINISTRADOR', 'BIBLIOTECARIO'], true)) {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombreUsuario = (string)($_SESSION['admin_nombre'] ?? 'Administrador');
$rolEtiqueta = strtolower($rolSesion);
$paginaActual = 'mensajes_contacto';

$sqlCrearTabla = "CREATE TABLE IF NOT EXISTS MENSAJE_CONTACTO (
    ID_MENSAJE INT AUTO_INCREMENT PRIMARY KEY,
    ID_USUARIO INT NULL,
    NOMBRE_REMITENTE VARCHAR(150) NOT NULL,
    CORREO_REMITENTE VARCHAR(150) NOT NULL,
    ASUNTO VARCHAR(180) NOT NULL,
    MENSAJE TEXT NOT NULL,
    ESTADO VARCHAR(25) NOT NULL DEFAULT 'NO_LEIDO',
    FECHA_ENVIO DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conexion, $sqlCrearTabla);

$filtroEstado = strtoupper(trim((string)($_GET['estado'] ?? 'TODOS')));
$estadosPermitidos = ['TODOS', 'NO_LEIDO', 'LEIDO', 'RESPONDIDO'];
if (!in_array($filtroEstado, $estadosPermitidos, true)) {
    $filtroEstado = 'TODOS';
}

$busqueda = trim((string)($_GET['q'] ?? ''));
$verId = isset($_GET['ver']) ? (int)$_GET['ver'] : 0;
$paginaMsg = max(1, (int)($_GET['pagina_msg'] ?? 1));
$porPaginaMsg = 3; // Muestra 3 mensajes por página en la misma zona para no alargar la pantalla

function urlMensajes(array $overrides = []): string {
    global $filtroEstado, $busqueda, $verId, $paginaMsg;

    $params = [
        'estado' => $filtroEstado,
    ];
    if ($busqueda !== '') {
        $params['q'] = $busqueda;
    }
    if ($verId > 0) {
        $params['ver'] = $verId;
    }
    if ($paginaMsg > 1) {
        $params['pagina_msg'] = $paginaMsg;
    }

    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    return 'mensajes_contacto.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}

$aviso = '';
$tipoAviso = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string)($_POST['accion'] ?? ''));
    $idMensaje = isset($_POST['id_mensaje']) ? (int)$_POST['id_mensaje'] : 0;

    if ($idMensaje > 0) {
        if ($accion === 'marcar_leido') {
            $stmt = mysqli_prepare($conexion, "UPDATE MENSAJE_CONTACTO SET ESTADO = 'LEIDO' WHERE ID_MENSAJE = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $idMensaje);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $aviso = 'El mensaje se marcó como leído.';
            }
        } elseif ($accion === 'marcar_respondido') {
            $stmt = mysqli_prepare($conexion, "UPDATE MENSAJE_CONTACTO SET ESTADO = 'RESPONDIDO' WHERE ID_MENSAJE = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $idMensaje);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $aviso = 'El mensaje se marcó como respondido.';
            }
        } elseif ($accion === 'marcar_no_leido') {
            $stmt = mysqli_prepare($conexion, "UPDATE MENSAJE_CONTACTO SET ESTADO = 'NO_LEIDO' WHERE ID_MENSAJE = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $idMensaje);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $aviso = 'El mensaje se marcó como no leído.';
            }
        } elseif ($accion === 'eliminar') {
            $stmt = mysqli_prepare($conexion, "DELETE FROM MENSAJE_CONTACTO WHERE ID_MENSAJE = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $idMensaje);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $aviso = 'El mensaje se eliminó del registro.';
                $tipoAviso = 'warning';
                if ($verId === $idMensaje) {
                    $verId = 0;
                }
            }
        }
    }
}

if ($verId > 0) {
    $stmtVer = mysqli_prepare($conexion, "SELECT ESTADO FROM MENSAJE_CONTACTO WHERE ID_MENSAJE = ? LIMIT 1");
    if ($stmtVer) {
        mysqli_stmt_bind_param($stmtVer, "i", $verId);
        mysqli_stmt_execute($stmtVer);
        $resVer = mysqli_stmt_get_result($stmtVer);
        if ($resVer && ($filaVer = mysqli_fetch_assoc($resVer))) {
            if (strtoupper((string)($filaVer['ESTADO'] ?? '')) === 'NO_LEIDO') {
                $stmtAuto = mysqli_prepare($conexion, "UPDATE MENSAJE_CONTACTO SET ESTADO = 'LEIDO' WHERE ID_MENSAJE = ?");
                if ($stmtAuto) {
                    mysqli_stmt_bind_param($stmtAuto, "i", $verId);
                    mysqli_stmt_execute($stmtAuto);
                    mysqli_stmt_close($stmtAuto);
                }
            }
        }
        if ($resVer) mysqli_free_result($resVer);
        mysqli_stmt_close($stmtVer);
    }
}

$contadores = ['TODOS' => 0, 'NO_LEIDO' => 0, 'LEIDO' => 0, 'RESPONDIDO' => 0];
$resStats = mysqli_query($conexion, "SELECT ESTADO, COUNT(*) AS cnt FROM MENSAJE_CONTACTO GROUP BY ESTADO");
if ($resStats) {
    while ($st = mysqli_fetch_assoc($resStats)) {
        $estKey = strtoupper((string)($st['ESTADO'] ?? ''));
        $cntVal = (int)($st['cnt'] ?? 0);
        if (isset($contadores[$estKey])) {
            $contadores[$estKey] = $cntVal;
        }
        $contadores['TODOS'] += $cntVal;
    }
    mysqli_free_result($resStats);
}

$sqlCondiciones = " FROM MENSAJE_CONTACTO WHERE 1=1";
$params = [];
$types = '';

if ($filtroEstado !== 'TODOS') {
    $sqlCondiciones .= " AND ESTADO = ?";
    $params[] = $filtroEstado;
    $types .= 's';
}

if ($busqueda !== '') {
    $sqlCondiciones .= " AND (NOMBRE_REMITENTE LIKE ? OR CORREO_REMITENTE LIKE ? OR ASUNTO LIKE ? OR MENSAJE LIKE ?)";
    $like = '%' . $busqueda . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$totalMensajes = 0;
$stmtCount = mysqli_prepare($conexion, "SELECT COUNT(*) AS total" . $sqlCondiciones);
if ($stmtCount) {
    if ($types !== '') {
        mysqli_stmt_bind_param($stmtCount, $types, ...$params);
    }
    mysqli_stmt_execute($stmtCount);
    $resCount = mysqli_stmt_get_result($stmtCount);
    if ($resCount && ($filaCount = mysqli_fetch_assoc($resCount))) {
        $totalMensajes = (int)($filaCount['total'] ?? 0);
    }
    if ($resCount) mysqli_free_result($resCount);
    mysqli_stmt_close($stmtCount);
}

$totalPaginasMsg = max(1, (int)ceil($totalMensajes / $porPaginaMsg));
if ($paginaMsg > $totalPaginasMsg) {
    $paginaMsg = $totalPaginasMsg;
}
$offsetMsg = ($paginaMsg - 1) * $porPaginaMsg;

$sqlLista = "SELECT ID_MENSAJE, NOMBRE_REMITENTE, CORREO_REMITENTE, ASUNTO, MENSAJE, ESTADO, FECHA_ENVIO"
          . $sqlCondiciones
          . " ORDER BY FECHA_ENVIO DESC, ID_MENSAJE DESC LIMIT ? OFFSET ?";

$paramsPag = $params;
$paramsPag[] = $porPaginaMsg;
$paramsPag[] = $offsetMsg;
$typesPag = $types . 'ii';

$mensajes = [];
$stmtLista = mysqli_prepare($conexion, $sqlLista);
if ($stmtLista) {
    mysqli_stmt_bind_param($stmtLista, $typesPag, ...$paramsPag);
    mysqli_stmt_execute($stmtLista);
    $resLista = mysqli_stmt_get_result($stmtLista);
    if ($resLista) {
        while ($row = mysqli_fetch_assoc($resLista)) {
            $mensajes[] = $row;
        }
        mysqli_free_result($resLista);
    }
    mysqli_stmt_close($stmtLista);
}

$mensajeDetalle = null;
if ($verId > 0) {
    foreach ($mensajes as $m) {
        if ((int)$m['ID_MENSAJE'] === $verId) {
            $mensajeDetalle = $m;
            break;
        }
    }
    if ($mensajeDetalle === null) {
        $stmtOne = mysqli_prepare($conexion, "SELECT ID_MENSAJE, NOMBRE_REMITENTE, CORREO_REMITENTE, ASUNTO, MENSAJE, ESTADO, FECHA_ENVIO FROM MENSAJE_CONTACTO WHERE ID_MENSAJE = ? LIMIT 1");
        if ($stmtOne) {
            mysqli_stmt_bind_param($stmtOne, "i", $verId);
            mysqli_stmt_execute($stmtOne);
            $resOne = mysqli_stmt_get_result($stmtOne);
            if ($resOne && ($rowOne = mysqli_fetch_assoc($resOne))) {
                $mensajeDetalle = $rowOne;
            }
            if ($resOne) mysqli_free_result($resOne);
            mysqli_stmt_close($stmtOne);
        }
    }
}

function etiquetaEstado(string $estado): array {
    switch (strtoupper($estado)) {
        case 'NO_LEIDO':
            return ['No leído', '#fae3df', '#721712'];
        case 'RESPONDIDO':
            return ['Respondido', '#e4eedc', '#365327'];
        default:
            return ['Leído', '#f3e8cf', '#5c4938'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes de contacto - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            background-color: #fcfaf5;
            color: #2c241e;
            margin: 0;
            width: 100%;
            min-height: 100vh;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .layout-panel {
            display: flex;
            align-items: flex-start;
            width: 100%;
            min-height: 100vh;
        }
        .sidebar-bd {
            position: sticky;
            top: 0;
            width: 240px;
            min-width: 240px;
            height: 100vh;
            flex-shrink: 0;
            background-color: #3b2316;
            color: #f5efe6;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
        }
        .sidebar-label {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            color: #d8b467;
            margin: 1rem 0.75rem 0.5rem;
            text-transform: uppercase;
        }
        .sidebar-link {
            display: block;
            padding: 0.6rem 0.85rem;
            border-radius: 6px;
            color: #f5efe6;
            text-decoration: none;
            font-size: 0.92rem;
            margin-bottom: 0.2rem;
        }
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #7c1d18;
            color: #ffffff;
            font-weight: 500;
        }
        .btn-logout {
            background-color: #efe4c8;
            color: #2c241e;
            border: none;
            width: 100%;
            padding: 0.6rem;
            border-radius: 6px;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        .btn-logout:hover {
            background-color: #e3d4b0;
            color: #2c241e;
        }
        .main-bd {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar-bd {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: #f3e8cf;
            padding: 0.7rem 2.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.86rem;
            color: #5c4938;
        }
        .content-bd {
            padding: 1.5rem 2.25rem;
            max-width: 1180px;
        }
        .kicker-bd {
            font-size: 0.72rem;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #8c3b2b;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.92rem;
            margin-bottom: 1.1rem;
        }
        .resumen-bar {
            background-color: #f3e8cf;
            border-radius: 8px;
            padding: 0.8rem 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .filtro-pildora {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 500;
            text-decoration: none;
            background-color: #fdfbf7;
            color: #2c241e;
            border: 1px solid #e5d8bc;
        }
        .filtro-pildora.active {
            background-color: #721712;
            color: #ffffff;
            border-color: #721712;
        }
        .buscador-bd {
            background-color: #ffffff;
            border: 1px solid #e5d8bc;
            border-radius: 6px;
            padding: 0.4rem 0.75rem;
            font-size: 0.85rem;
            color: #2c241e;
            min-width: 220px;
        }
        /* Zona única donde se muestran los datos sin apilar hacia abajo */
        .visor-paginado-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.25rem 1.4rem;
        }
        .card-lista-bd {
            background-color: #ffffff;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.1rem 1.25rem;
            margin-bottom: 0.85rem;
        }
        .card-lista-bd:last-of-type {
            margin-bottom: 0;
        }
        .card-lista-bd.no-leido {
            border-left: 4px solid #721712;
        }
        .asunto-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.15rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
        }
        .meta-bd {
            font-size: 0.82rem;
            color: #6c5a49;
        }
        .extracto-bd {
            font-size: 0.9rem;
            color: #46392e;
            margin: 0.55rem 0 0 0;
            max-height: 4.5rem;
            overflow-y: auto;
        }
        .badge-estado {
            display: inline-block;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.22rem 0.6rem;
            border-radius: 4px;
        }
        .detalle-card-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.25rem 1.4rem;
            margin-bottom: 1rem;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.45rem 0.9rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-vino:hover {
            background-color: #56100c;
            color: #ffffff;
        }
        .btn-crema {
            background-color: #efe4c8;
            color: #2c241e;
            border: none;
            padding: 0.45rem 0.9rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema:hover {
            background-color: #e4d4ad;
            color: #2c241e;
        }
        @media (max-width: 767.98px) {
            .layout-panel { flex-direction: column; }
            .sidebar-bd {
                position: static;
                width: 100%;
                min-width: 100%;
                height: auto;
            }
            .content-bd { padding: 1.25rem 1rem; }
            .buscador-bd { width: 100%; min-width: 0; }
        }
    </style>
</head>
<body>
<div class="layout-panel">
    <aside class="sidebar-bd">
        <div>
            <div class="px-2 mb-2">
                <div style="font-family: Georgia, serif; font-size: 1.35rem;">BiblioDesk</div>
                <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #d8b467;">UN ESPACIO PARA DESCUBRIR</div>
            </div>
            <div class="sidebar-label">Administrador</div>
            <nav>
                <a href="inicio.php" class="sidebar-link <?= $paginaActual === 'inicio' ? 'active' : '' ?>">Inicio</a>
                <a href="cuentas_personal.php" class="sidebar-link <?= $paginaActual === 'cuentas_personal' ? 'active' : '' ?>">Cuentas del personal</a>
                <a href="categorias.php" class="sidebar-link <?= $paginaActual === 'categorias' ? 'active' : '' ?>">Gestión de categorías</a>
                <a href="catalogo_supervision.php" class="sidebar-link <?= $paginaActual === 'catalogo_supervision' ? 'active' : '' ?>">Catálogo · supervisión</a>
                <a href="ejemplares_supervision.php" class="sidebar-link <?= $paginaActual === 'ejemplares_supervision' ? 'active' : '' ?>">Ejemplares · supervisión</a>
                <a href="reportes.php" class="sidebar-link <?= $paginaActual === 'reportes' ? 'active' : '' ?>">Reportes</a>
                <a href="politicas_contenido.php" class="sidebar-link <?= $paginaActual === 'politicas_contenido' ? 'active' : '' ?>">Políticas y contenido</a>
                <a href="mensajes_contacto.php" class="sidebar-link <?= $paginaActual === 'mensajes_contacto' ? 'active' : '' ?>">Mensajes de contacto</a>
                <a href="mi_perfil.php" class="sidebar-link <?= $paginaActual === 'mi_perfil' ? 'active' : '' ?>">Mi perfil</a>
            </nav>
        </div>
        <div class="mt-4">
            <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
        </div>
    </aside>

    <div class="main-bd">
        <header class="topbar-bd">
            <span>Mensajes de contacto</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="kicker-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Mensajes de contacto</h1>
            <p class="subtitle-bd">Consultas recibidas desde la parte pública.</p>

            <?php if ($aviso !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($tipoAviso, ENT_QUOTES, 'UTF-8') ?> py-2 mb-3">
                    <?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($mensajeDetalle !== null): ?>
                <?php [$txtEst, $bgEst, $fgEst] = etiquetaEstado((string)($mensajeDetalle['ESTADO'] ?? 'LEIDO')); ?>
                <div class="detalle-card-bd">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <a href="<?= htmlspecialchars(urlMensajes(['ver' => null]), ENT_QUOTES, 'UTF-8') ?>" class="btn-crema mb-2">Cerrar detalle</a>
                            <h2 class="asunto-bd" style="font-size: 1.35rem;"><?= htmlspecialchars((string)$mensajeDetalle['ASUNTO'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <div class="meta-bd">
                                De: <strong><?= htmlspecialchars((string)$mensajeDetalle['NOMBRE_REMITENTE'], ENT_QUOTES, 'UTF-8') ?></strong>
                                · <?= htmlspecialchars((string)$mensajeDetalle['CORREO_REMITENTE'], ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars((string)$mensajeDetalle['FECHA_ENVIO'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                        <span class="badge-estado" style="background-color: <?= $bgEst ?>; color: <?= $fgEst ?>;">
                            <?= htmlspecialchars($txtEst, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="p-3 rounded mb-3" style="background-color: #ffffff; border: 1px solid #eee5d4; white-space: pre-line; max-height: 180px; overflow-y: auto;">
                        <?= htmlspecialchars((string)$mensajeDetalle['MENSAJE'], ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <form method="POST" action="<?= htmlspecialchars(urlMensajes(['ver' => (int)$mensajeDetalle['ID_MENSAJE']]), ENT_QUOTES, 'UTF-8') ?>" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="id_mensaje" value="<?= (int)$mensajeDetalle['ID_MENSAJE'] ?>">
                        <button type="submit" name="accion" value="marcar_respondido" class="btn-vino">Marcar como respondido</button>
                        <button type="submit" name="accion" value="marcar_leido" class="btn-crema">Marcar como leído</button>
                        <button type="submit" name="accion" value="marcar_no_leido" class="btn-crema">Marcar como no leído</button>
                        <button type="submit" name="accion" value="eliminar" class="btn-crema" onclick="return confirm('¿Eliminar este mensaje?');">Eliminar</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="resumen-bar">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= htmlspecialchars(urlMensajes(['estado' => 'TODOS', 'pagina_msg' => 1]), ENT_QUOTES, 'UTF-8') ?>" class="filtro-pildora <?= $filtroEstado === 'TODOS' ? 'active' : '' ?>">
                        Todos (<?= (int)$contadores['TODOS'] ?>)
                    </a>
                    <a href="<?= htmlspecialchars(urlMensajes(['estado' => 'NO_LEIDO', 'pagina_msg' => 1]), ENT_QUOTES, 'UTF-8') ?>" class="filtro-pildora <?= $filtroEstado === 'NO_LEIDO' ? 'active' : '' ?>">
                        No leídos (<?= (int)$contadores['NO_LEIDO'] ?>)
                    </a>
                    <a href="<?= htmlspecialchars(urlMensajes(['estado' => 'LEIDO', 'pagina_msg' => 1]), ENT_QUOTES, 'UTF-8') ?>" class="filtro-pildora <?= $filtroEstado === 'LEIDO' ? 'active' : '' ?>">
                        Leídos (<?= (int)$contadores['LEIDO'] ?>)
                    </a>
                    <a href="<?= htmlspecialchars(urlMensajes(['estado' => 'RESPONDIDO', 'pagina_msg' => 1]), ENT_QUOTES, 'UTF-8') ?>" class="filtro-pildora <?= $filtroEstado === 'RESPONDIDO' ? 'active' : '' ?>">
                        Respondidos (<?= (int)$contadores['RESPONDIDO'] ?>)
                    </a>
                </div>

                <form method="GET" action="mensajes_contacto.php" class="d-flex gap-2">
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="text" name="q" class="buscador-bd" placeholder="Buscar por nombre, correo o asunto..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-vino">Buscar</button>
                </form>
            </div>

            <div class="visor-paginado-bd">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h2 class="h6 fw-bold mb-0">Registro paginado</h2>
                    <span class="small text-muted">
                        Página <?= $paginaMsg ?> de <?= $totalPaginasMsg ?> (<?= $totalMensajes ?> en total)
                    </span>
                </div>

                <?php if (empty($mensajes)): ?>
                    <div class="card-lista-bd text-center">
                        <h3 class="asunto-bd">No hay mensajes para mostrar</h3>
                        <p class="meta-bd mb-0">Ajusta el filtro o la búsqueda para consultar otras entradas.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($mensajes as $msg): ?>
                        <?php
                        $estActual = strtoupper((string)($msg['ESTADO'] ?? 'LEIDO'));
                        [$txtEst, $bgEst, $fgEst] = etiquetaEstado($estActual);
                        $cuerpoTxt = (string)($msg['MENSAJE'] ?? '');
                        $extracto = mb_strlen($cuerpoTxt, 'UTF-8') > 220
                            ? mb_substr($cuerpoTxt, 0, 220, 'UTF-8') . '…'
                            : $cuerpoTxt;
                        ?>
                        <article class="card-lista-bd <?= $estActual === 'NO_LEIDO' ? 'no-leido' : '' ?>">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div>
                                    <h3 class="asunto-bd"><?= htmlspecialchars((string)$msg['ASUNTO'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <div class="meta-bd">
                                        <strong><?= htmlspecialchars((string)$msg['NOMBRE_REMITENTE'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        · <?= htmlspecialchars((string)$msg['CORREO_REMITENTE'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars((string)$msg['FECHA_ENVIO'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <span class="badge-estado" style="background-color: <?= $bgEst ?>; color: <?= $fgEst ?>;">
                                    <?= htmlspecialchars($txtEst, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <p class="extracto-bd"><?= htmlspecialchars($extracto, ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a href="<?= htmlspecialchars(urlMensajes(['ver' => (int)$msg['ID_MENSAJE']]), ENT_QUOTES, 'UTF-8') ?>" class="btn-vino">
                                    Ver consulta
                                </a>
                                <?php if ($estActual !== 'RESPONDIDO'): ?>
                                    <form method="POST" action="<?= htmlspecialchars(urlMensajes(), ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                        <input type="hidden" name="id_mensaje" value="<?= (int)$msg['ID_MENSAJE'] ?>">
                                        <button type="submit" name="accion" value="marcar_respondido" class="btn-crema">Marcar respondido</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="<?= htmlspecialchars(urlMensajes(), ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                    <input type="hidden" name="id_mensaje" value="<?= (int)$msg['ID_MENSAJE'] ?>">
                                    <button type="submit" name="accion" value="eliminar" class="btn-crema" onclick="return confirm('¿Eliminar este mensaje?');">Eliminar</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($totalPaginasMsg > 1): ?>
                    <nav aria-label="Paginación de mensajes de contacto" class="mt-3 d-flex flex-wrap gap-2">
                        <?php if ($paginaMsg > 1): ?>
                            <a href="<?= htmlspecialchars(urlMensajes(['pagina_msg' => $paginaMsg - 1]), ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-crema py-1 px-3 small">Anterior</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPaginasMsg; $i++): ?>
                            <a href="<?= htmlspecialchars(urlMensajes(['pagina_msg' => $i]), ENT_QUOTES, 'UTF-8') ?>"
                               class="<?= $i === $paginaMsg ? 'btn-vino' : 'btn-crema' ?> py-1 px-3 small">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($paginaMsg < $totalPaginasMsg): ?>
                            <a href="<?= htmlspecialchars(urlMensajes(['pagina_msg' => $paginaMsg + 1]), ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-crema py-1 px-3 small">Siguiente</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
</body>
</html>