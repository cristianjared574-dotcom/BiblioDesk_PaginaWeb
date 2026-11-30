<?php
session_start();

// Candado de seguridad: sesión activa y rol ADMINISTRADOR
if (empty($_SESSION['admin_id']) || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'ADMINISTRADOR') {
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
$rolEtiqueta = strtolower((string)($_SESSION['rol'] ?? 'administrador'));
$paginaActual = 'roles_permisos';

$matrizPermisos = [];
$mensajeErrorBd = '';

/*
- Consulta a la base de datos para extraer acciones y permisos por rol.
- Ajusta los nombres de tabla/columna si en tu esquema se llaman distinto:
- - Tabla ACCION / PERMISO con ID_PERMISO, ACCION (o NOMBRE_ACCION)
- - Tabla ROL_PERMISO relacionando ID_PERMISO, ROL (o NOMBRE_ROL) y VALOR ('Sí', 'No', 'Supervisión', etc.)
 */
$sql = "SELECT
            p.ID_PERMISO,
            p.ACCION,
            MAX(CASE WHEN UPPER(rp.ROL) = 'LECTOR' THEN rp.VALOR END) AS LECTOR,
            MAX(CASE WHEN UPPER(rp.ROL) = 'BIBLIOTECARIO' THEN rp.VALOR END) AS BIBLIOTECARIO,
            MAX(CASE WHEN UPPER(rp.ROL) = 'ADMINISTRADOR' THEN rp.VALOR END) AS ADMINISTRADOR
        FROM PERMISO p
        LEFT JOIN ROL_PERMISO rp ON rp.ID_PERMISO = p.ID_PERMISO
        GROUP BY p.ID_PERMISO, p.ACCION
        ORDER BY p.ID_PERMISO ASC";

try {
    $resultado = mysqli_query($conexion, $sql);
    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $matrizPermisos[] = [
                'accion'        => (string)($fila['ACCION'] ?? ''),
                'lector'        => (string)($fila['LECTOR'] ?? 'No'),
                'bibliotecario' => (string)($fila['BIBLIOTECARIO'] ?? 'No'),
                'administrador' => (string)($fila['ADMINISTRADOR'] ?? 'No'),
            ];
        }
        mysqli_free_result($resultado);
    } else {
        $mensajeErrorBd = 'No se pudieron extraer los roles y permisos desde la base de datos.';
    }
} catch (mysqli_sql_exception $e) {
    $mensajeErrorBd = 'Revisa las tablas de roles/permisos en BD: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roles y permisos - BiblioDesk</title>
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

        /* Barra lateral izquierda (fija y unificada) */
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

        /* Área principal */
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
            padding: 2rem 2.5rem;
            max-width: 1160px;
        }
        .eyebrow-bd {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #a45a36;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.25rem;
            color: #2c241e;
            margin: 0 0 0.35rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.6rem;
        }

        /* Tarjeta de matriz de roles */
        .roles-card-bd {
            background-color: #fcfaf5;
            border: 1px solid #efe7d6;
            border-radius: 12px;
            padding: 1.5rem 1.75rem;
            margin-bottom: 1.5rem;
        }
        .table-roles-bd {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 0;
        }
        .table-roles-bd thead th {
            background-color: #f3e8cf;
            color: #9c522b;
            font-size: 0.82rem;
            font-weight: 600;
            border: none;
            padding: 0.85rem 1.1rem;
            text-align: left;
        }
        .table-roles-bd thead th:first-child {
            border-top-left-radius: 6px;
            border-bottom-left-radius: 6px;
        }
        .table-roles-bd thead th:last-child {
            border-top-right-radius: 6px;
            border-bottom-right-radius: 6px;
        }
        .table-roles-bd tbody td {
            padding: 1.05rem 1.1rem;
            font-size: 0.88rem;
            color: #2c241e;
            border-bottom: 1px solid #f3ecde;
            vertical-align: middle;
        }
        .table-roles-bd tbody tr:last-child td {
            border-bottom: none;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.58rem 1.25rem;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-vino:hover {
            background-color: #56100c;
            color: #ffffff;
        }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                position: static;
                width: 100%;
                min-width: 100%;
                height: auto;
            }
            .content-bd {
                padding: 1.5rem 1rem;
            }
            .roles-card-bd {
                padding: 1rem;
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
                <a href="cuentas_personal.php" class="sidebar-link <?= $paginaActual === 'cuentas_personal' ? 'active' : '' ?>">Cuentas del personal</a>
                <a href="roles_permisos.php" class="sidebar-link <?= $paginaActual === 'roles_permisos' ? 'active' : '' ?>">Roles y permisos</a>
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
            <span>Roles y permisos</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Roles y permisos</h1>
            <p class="subtitle-bd">Cada cuenta del personal tiene un cargo. Los permisos se validan en el servidor.</p>

            <?php if ($mensajeErrorBd !== ''): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($mensajeErrorBd, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <section class="roles-card-bd">
                <div class="table-responsive">
                    <table class="table table-roles-bd">
                        <thead>
                            <tr>
                                <th>Acción</th>
                                <th>Lector</th>
                                <th>Bibliotecario</th>
                                <th>Administrador</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($matrizPermisos)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        No hay registros de permisos en la base de datos.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($matrizPermisos as $fila): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fila['accion'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($fila['lector'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($fila['bibliotecario'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($fila['administrador'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div>
                <a href="cuentas_personal.php" class="btn-vino">Asignar cargo al personal</a>
            </div>
        </main>
    </div>
</div>
</body>
</html>