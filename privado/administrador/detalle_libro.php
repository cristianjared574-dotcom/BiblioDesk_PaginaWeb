<?php
session_start();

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
$paginaActual = 'catalogo_supervision';

$idLibro = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($idLibro <= 0) {
    header('Location: catalogo_supervision.php');
    exit;
}

$libro = null;
$sql = "SELECT
            l.ID_LIBRO,
            COALESCE(NULLIF(TRIM(l.CLAVE_LIBRO), ''), CONCAT('LIB', LPAD(l.ID_LIBRO, 4, '0'))) AS CLAVE_LIBRO,
            l.TITULO,
            COALESCE(c.NOMBRE_CATEGORIA, '') AS NOMBRE_CATEGORIA,
            COALESCE(e.NOMBRE_EDITORIAL, '') AS EDITORIAL,
            COALESCE(l.ISBN, '') AS ISBN,
            COALESCE(l.DESCRIPCION, '') AS DESCRIPCION,
            COALESCE(GROUP_CONCAT(DISTINCT NULLIF(TRIM(a.NOMBRE_COMPLETO), '') ORDER BY a.ID_AUTOR SEPARATOR ', '), '') AS AUTORES
        FROM libro l
        LEFT JOIN categoria c ON l.ID_CATEGORIA = c.ID_CATEGORIA
        LEFT JOIN editorial e ON l.ID_EDITORIAL = e.ID_EDITORIAL
        LEFT JOIN libro_autor la ON l.ID_LIBRO = la.ID_LIBRO
        LEFT JOIN autor a ON la.ID_AUTOR = a.ID_AUTOR
        WHERE l.ID_LIBRO = ?
        GROUP BY l.ID_LIBRO, l.CLAVE_LIBRO, l.TITULO, c.NOMBRE_CATEGORIA, e.NOMBRE_EDITORIAL, l.ISBN, l.DESCRIPCION
        LIMIT 1";

try {
    $stmt = mysqli_prepare($conexion, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $idLibro);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $libro = $res ? mysqli_fetch_assoc($res) : null;
        if ($res) {
            mysqli_free_result($res);
        }
        mysqli_stmt_close($stmt);
    }
} catch (mysqli_sql_exception $e) {
    $libro = null;
}

if (!$libro) {
    header('Location: catalogo_supervision.php');
    exit;
}

// Busca portada en la columna de BD si existe, o en carpetas típicas de portadas
$rutaPortada = '';
$candidatosRuta = [
    $libro['PORTADA_URL'] ?? '',
    $libro['PORTADA'] ?? '',
    $libro['IMAGEN'] ?? '',
    '../uploads/portadas/' . ($libro['CLAVE_LIBRO'] ?? '') . '.jpg',
    '../uploads/portadas/' . ($libro['CLAVE_LIBRO'] ?? '') . '.png',
    '../../uploads/portadas/' . ($libro['CLAVE_LIBRO'] ?? '') . '.jpg',
    '../assets/portadas/' . ($libro['CLAVE_LIBRO'] ?? '') . '.jpg',
    '../../assets/portadas/' . ($libro['CLAVE_LIBRO'] ?? '') . '.jpg',
];

foreach ($candidatosRuta as $cand) {
    $candTrim = trim((string)$cand);
    if ($candTrim === '') {
        continue;
    }
    if (preg_match('#^https?://#i', $candTrim)) {
        $rutaPortada = $candTrim;
        break;
    }
    $archivoFisico = realpath(__DIR__ . '/' . ltrim($candTrim, '/'));
    if ($archivoFisico && is_file($archivoFisico)) {
        $rutaPortada = $candTrim;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del libro - BiblioDesk</title>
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
        .detail-card-bd {
            background-color: #fcfaf5;
            border: 1px solid #efe7d6;
            border-radius: 12px;
            padding: 2rem 2.25rem;
        }
        .detail-heading {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.75rem;
            color: #2c241e;
            margin: 0 0 1.35rem 0;
        }
        .field-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #2c241e;
            margin-bottom: 0.15rem;
        }
        .field-value {
            font-size: 0.9rem;
            color: #5c4d40;
            margin-bottom: 0.9rem;
        }
        .cover-img {
            width: 120px;
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(44, 36, 30, 0.15);
            display: block;
            margin-top: 0.35rem;
            margin-bottom: 0.75rem;
        }
        .btn-volver-bd {
            background-color: #f3e8cf;
            color: #2c241e;
            border: none;
            border-radius: 6px;
            padding: 0.48rem 1.05rem;
            font-size: 0.86rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-top: 0.5rem;
        }
        .btn-volver-bd:hover {
            background-color: #e7d8b5;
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
            .content-bd { padding: 1.5rem 1rem; }
            .detail-card-bd { padding: 1.35rem 1.1rem; }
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
            <span>Gestión de libros</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Gestión de libros</h1>
            <p class="subtitle-bd">Consulta y organiza los registros de la biblioteca.</p>

            <section class="detail-card-bd">
                <h2 class="detail-heading">Detalle</h2>

                <div class="field-label">Título</div>
                <div class="field-value"><?= htmlspecialchars($libro['TITULO'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <div class="field-label">Categoría</div>
                <div class="field-value"><?= htmlspecialchars($libro['NOMBRE_CATEGORIA'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <div class="field-label">Editorial</div>
                <div class="field-value"><?= htmlspecialchars($libro['EDITORIAL'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <div class="field-label">ISBN</div>
                <div class="field-value"><?= htmlspecialchars($libro['ISBN'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <div class="field-label">Descripción</div>
                <div class="field-value"><?= htmlspecialchars($libro['DESCRIPCION'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>

                <?php if ($rutaPortada !== ''): ?>
                    <img
                        src="<?= htmlspecialchars($rutaPortada, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Portada de <?= htmlspecialchars($libro['TITULO'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        class="cover-img"
                    >
                <?php endif; ?>

                <?php if (!empty($libro['AUTORES'])): ?>
                    <div class="field-value mt-1">Autores: <?= htmlspecialchars($libro['AUTORES'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <a href="catalogo_supervision.php" class="btn-volver-bd">Volver</a>
            </section>
        </main>
    </div>
</div>
</body>
</html>