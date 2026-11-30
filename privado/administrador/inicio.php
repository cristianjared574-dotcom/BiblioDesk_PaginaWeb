<?php
session_start();

// Candado de seguridad: sesión activa y rol ADMINISTRADOR
if (!isset($_SESSION['admin_id']) || strtoupper($_SESSION['rol'] ?? '') !== 'ADMINISTRADOR') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$nombreUsuario = $_SESSION['admin_nombre'] ?? 'Administrador';
$rolEtiqueta = strtolower($_SESSION['rol'] ?? 'administrador');
$paginaActual = 'inicio';

function bd_contar_filas($conexion, $sql) {
    if (!isset($conexion) || !($conexion instanceof mysqli)) {
        return 0;
    }
    try {
        $res = mysqli_query($conexion, $sql);
        if ($res) {
            $fila = mysqli_fetch_assoc($res);
            mysqli_free_result($res);
            return (int)($fila['total'] ?? 0);
        }
    } catch (mysqli_sql_exception $e) {
        return 0;
    }
    return 0;
}

$prestamosEnCurso = bd_contar_filas(
    $conexion,
    "SELECT COUNT(*) AS total FROM PRESTAMO WHERE FECHA_DEVOLUCION_REAL IS NULL"
);
$solicitudesAbiertas = bd_contar_filas(
    $conexion,
    "SELECT COUNT(*) AS total FROM SOLICITUD_PRESTAMO WHERE ESTADO = 'PENDIENTE'"
);

$prestamosAtrasados = bd_contar_filas(
    $conexion,
    "SELECT COUNT(*) AS total FROM PRESTAMO WHERE FECHA_DEVOLUCION_REAL IS NULL AND FECHA_LIMITE_DEVOLUCION < NOW()"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - BiblioDesk</title>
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
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.88rem;
            color: #5a4636;
        }
        .content-bd {
            padding: 2rem 2.5rem;
            max-width: 1100px;
        }
        .eyebrow-bd {
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9c5a3c;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.2rem;
            color: #2c241e;
            margin-bottom: 0.25rem;
        }
        .metric-card {
            background-color: #f4ebd4;
            border-radius: 10px;
            padding: 1.5rem;
            height: 100%;
        }
        .metric-number {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2rem;
            line-height: 1.1;
            margin-bottom: 0.4rem;
            color: #2c241e;
        }
        .metric-label {
            font-size: 0.9rem;
            color: #5c4b3c;
            margin: 0;
        }
        .panel-box {
            background-color: #fdfbf7;
            border: 1px solid #ede4d3;
            border-radius: 12px;
            padding: 1.75rem;
            margin-top: 1.75rem;
        }
        .btn-vino {
            background-color: #6d1813;
            color: #ffffff;
            border: none;
            padding: 0.55rem 1.1rem;
            border-radius: 6px;
            font-size: 0.88rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-vino:hover {
            background-color: #53110d;
            color: #ffffff;
        }
        .btn-crema {
            background-color: #efe4c8;
            color: #3b2316;
            border: none;
            padding: 0.55rem 1.1rem;
            border-radius: 6px;
            font-size: 0.88rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema:hover {
            background-color: #e3d4b0;
            color: #2c241e;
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
        @media (max-width: 767.98px) {
            .layout-panel { flex-direction: column; }
            .sidebar-bd {
                position: static;
                width: 100%;
                min-width: 100%;
                height: auto;
            }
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
                <a href="cuentas_personal.php" class="sidebar-link">Cuentas del personal</a>
                <a href="roles_permisos.php" class="sidebar-link">Roles y permisos</a>
                <a href="categorias.php" class="sidebar-link">Gestión de categorías</a>
                <a href="catalogo_supervision.php" class="sidebar-link">Catálogo · supervisión</a>
                <a href="ejemplares_supervision.php" class="sidebar-link">Ejemplares · supervisión</a>
                <a href="reportes.php" class="sidebar-link">Reportes</a>
                <a href="politicas_contenido.php" class="sidebar-link">Políticas y contenido</a>
                <a href="mensajes_contacto.php" class="sidebar-link">Mensajes de contacto</a>
                <a href="mi_perfil.php" class="sidebar-link">Mi perfil</a>
            </nav>
        </div>
        <div class="mt-4">
            <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
        </div>
    </aside>

    <div class="main-bd">
        <header class="topbar-bd">
            <span>Inicio</span>
            <span><?= htmlspecialchars($nombreUsuario) ?> · <?= htmlspecialchars($rolEtiqueta) ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Hola, <?= htmlspecialchars($nombreUsuario) ?></h1>
            <p class="text-muted mb-4">Resumen de la actividad de la biblioteca.</p>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="metric-number"><?= $prestamosEnCurso ?></div>
                        <p class="metric-label">Préstamos en curso</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="metric-number"><?= $solicitudesAbiertas ?></div>
                        <p class="metric-label">Solicitudes abiertas</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="metric-number"><?= $prestamosAtrasados ?></div>
                        <p class="metric-label">Préstamos atrasados</p>
                    </div>
                </div>
            </div>

            <section class="panel-box">
                <h2 style="font-family: Georgia, serif; font-size: 1.5rem; margin-bottom: 0.4rem;">Administrar biblioteca</h2>
                <p style="color: #6b5a4b; margin-bottom: 1.25rem;">
                    Mantén actualizadas las cuentas del personal, las categorías y las políticas de préstamo.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="cuentas_personal.php" class="btn-vino">Cuentas del personal</a>
                    <a href="politicas_contenido.php" class="btn-crema">Políticas y contenido</a>
                </div>
            </section>
        </main>
    </div>
</div>
</body>
</html>