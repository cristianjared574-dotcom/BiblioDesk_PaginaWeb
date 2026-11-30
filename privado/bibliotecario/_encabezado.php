<?php
$enlacesMenu = [
    'inicio.php' => 'Inicio',
    'registros_libros.php' => 'Gestión de libros',
    'ejemplares.php' => 'Gestión de ejemplares',
    'lectores.php' => 'Gestión de lectores',
    'categorias.php' => 'Categorías',
    'autores.php' => 'Autores',
    'editoriales.php' => 'Editoriales',
    'solicitudes.php' => 'Solicitudes',
    'prestamos.php' => 'Préstamos y devoluciones',
    'reportes.php' => 'Reportes',
    'perfil.php' => 'Mi perfil',
];
$aviso = $_SESSION['bd_aviso'] ?? '';
unset($_SESSION['bd_aviso']);
$regresoLogout = ['regresar' => basename($_SERVER['SCRIPT_NAME'])];
$idRegreso = bd_id($_GET, 'id');
if ($idRegreso) {
    $regresoLogout['id'] = $idRegreso;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - <?= bd_e($titulo) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body.panel-bibliotecario {
            background-color: #fcfaf5;
            color: #2c241e;
            margin: 0;
            width: 100%;
            min-height: 100vh;
        }
        .layout-panel {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }
        .sidebar-bd {
            width: 230px;
            min-width: 230px;
            background-color: #3b2316;
            color: #f5efe6;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
        }
        .sidebar-subtitulo {
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            color: #d7b26d;
            font-weight: 700;
            margin: 1.25rem 0 0.6rem 0.5rem;
        }
        .sidebar-link {
            display: block;
            color: #f5efe6;
            text-decoration: none;
            padding: 0.55rem 0.75rem;
            border-radius: 7px;
            font-size: 0.88rem;
            margin-bottom: 0.2rem;
        }
        .sidebar-link:hover,
        .sidebar-link:focus {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.activo {
            background-color: #691b14;
            color: #ffffff;
            font-weight: 600;
        }
        .btn-cerrar-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.45rem 0.9rem;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 1.25rem;
            width: fit-content;
        }
        .btn-cerrar-bd:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .contenido-derecho {
            flex: 1;
            width: 100%;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .topbar-crema {
            background-color: #f3ead3;
            padding: 0.85rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            border-bottom: 1px solid #e5dcc8;
        }
        .topbar-usuario {
            margin-left: auto;
            font-size: 0.85rem;
            color: #3b2316;
            white-space: nowrap;
        }
        .main-panel {
            width: 100%;
            flex: 1;
            padding: 2rem 2.25rem;
        }
        .titulo-serif {
            font-family: Georgia, "Times New Roman", serif;
            color: #241911;
        }
        .panel-filtro {
            background-color: #f3ead3;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            width: 100%;
        }
        .tarjeta-tabla {
            background-color: #fefdf9;
            border: 1px solid #e9e2d2;
            border-radius: 12px;
            padding: 1.5rem;
            width: 100%;
        }
        .tabla-bibliodesk thead th {
            background-color: #f3ead3;
            color: #a66a4e;
            font-weight: 600;
            border: none;
            padding: 12px 14px;
        }
        .tabla-bibliodesk tbody td {
            padding: 14px;
            border-color: #f0e9d8;
            vertical-align: middle;
        }
        .form-control, .form-select {
            background-color: #fcfaf5;
            border-color: #e6decb;
        }
        .btn-guinda {
            background-color: #7a1c1c;
            color: #fff;
            border: none;
        }
        .btn-guinda:hover {
            background-color: #5e1313;
            color: #fff;
        }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                width: 100%;
                min-width: 100%;
            }
            .main-panel {
                padding: 1.5rem 1rem;
            }
        }

        .marca-bibliotecario { font-size: .65rem; letter-spacing: .08em; color: #e8dccb; }
        .etiqueta-biblioteca { color: #995a40; letter-spacing: 1px; }
        .panel-bibliotecario .btn-crema { background: #f3ead3; color: #2c241e; border: 0; }
        .panel-bibliotecario .btn-crema:hover, .panel-bibliotecario .btn-crema:focus-visible { background: #e7d8b5; }
        .panel-bibliotecario .form-label { font-size: .875rem; font-weight: 600; }
        .panel-bibliotecario .enlace-accion { color: #691b14; }
        .tabla-bibliodesk caption { color: #544439; }
        .pie-panel {
            background-color: #f3ead3;
            border-top: 1px solid #e5dcc8;
            color: #544439;
        }
        @media (max-width: 767.98px) {
            .topbar-crema { padding-inline: 1rem; gap: .75rem; }
            .topbar-usuario { white-space: normal; text-align: right; }
            .sidebar-bd nav ul { display: flex; flex-wrap: wrap; gap: .15rem; }
            .tarjeta-tabla, .panel-filtro { padding: 1rem; }
        }
    </style>
</head>
<body class="panel-bibliotecario">
<div class="layout-panel">
    <aside class="sidebar-bd">
        <a href="inicio.php" class="text-decoration-none text-white d-block px-2">
            <span class="d-block fw-bold fs-4 titulo-serif text-white">BiblioDesk</span>
            <span class="d-block marca-bibliotecario">UN ESPACIO PARA DESCUBRIR</span>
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
