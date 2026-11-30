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
$paginaActual = 'politicas_contenido';

$archivoDatos = __DIR__ . '/data/contenido_sitio.json';
if (!is_dir(dirname($archivoDatos))) {
    mkdir(dirname($archivoDatos), 0775, true);
}

$carpetaSubidas = __DIR__ . '/uploads/noticias';
if (!is_dir($carpetaSubidas)) {
    mkdir($carpetaSubidas, 0775, true);
}

$contenido = [];
if (is_file($archivoDatos)) {
    $dec = json_decode((string)file_get_contents($archivoDatos), true);
    if (is_array($dec)) {
        $contenido = $dec;
    }
}

if (!isset($contenido['noticias']) || !is_array($contenido['noticias'])) {
    $contenido['noticias'] = ['estado_borrador' => 'Borrador · Pendiente de publicación', 'items' => []];
}
if (!isset($contenido['noticias']['items']) || !is_array($contenido['noticias']['items'])) {
    $contenido['noticias']['items'] = [];
}

$mensajeAviso = '';
$mostrarVistaPrevia = false;

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$esNueva = isset($_GET['nueva']) && $_GET['nueva'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string)($_POST['accion'] ?? 'guardar'));
    $idPost = isset($_POST['id_noticia']) ? (int)$_POST['id_noticia'] : 0;
    $titulo = trim((string)($_POST['titulo_publicacion'] ?? ''));
    $tipoCampo = trim((string)($_POST['tipo_publicacion'] ?? 'Actividad cultural'));
    $tipoTabla = trim((string)($_POST['tipo_tabla'] ?? 'Actividad'));
    $imagenActual = trim((string)($_POST['imagen_actual'] ?? ''));
    $textoAlt = trim((string)($_POST['texto_alternativo'] ?? ''));
    $descripcion = trim((string)($_POST['descripcion'] ?? ''));
    $fechaPub = trim((string)($_POST['fecha_publicacion'] ?? date('d/m/Y')));
    $estadoSel = trim((string)($_POST['estado_publicacion'] ?? 'Borrador'));

    if (!empty($_FILES['archivo_imagen']['name']) && is_uploaded_file($_FILES['archivo_imagen']['tmp_name'])) {
        $nombreLimpio = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)$_FILES['archivo_imagen']['name']));
        $destinoRel = 'uploads/noticias/' . time() . '_' . $nombreLimpio;
        if (move_uploaded_file($_FILES['archivo_imagen']['tmp_name'], __DIR__ . '/' . $destinoRel)) {
            $imagenActual = $destinoRel;
        }
    }

    if ($accion === 'publicar') {
        $estadoSel = 'Publicada';
    }

    if ($idPost > 0) {
        foreach ($contenido['noticias']['items'] as &$item) {
            if ((int)$item['id'] === $idPost) {
                $item['titulo'] = $titulo !== '' ? $titulo : $item['titulo'];
                $item['tipo'] = $tipoTabla !== '' ? $tipoTabla : $item['tipo'];
                $item['tipo_campo'] = $tipoCampo;
                $item['imagen'] = $imagenActual;
                $item['texto_alt'] = $textoAlt;
                $item['descripcion'] = $descripcion;
                $item['fecha'] = $fechaPub;
                $item['estado'] = $estadoSel;
                break;
            }
        }
        unset($item);
    } else {
        $maxId = 0;
        foreach ($contenido['noticias']['items'] as $item) {
            if ((int)$item['id'] > $maxId) {
                $maxId = (int)$item['id'];
            }
        }
        $nuevoId = $maxId + 1;
        $contenido['noticias']['items'][] = [
            'id' => $nuevoId,
            'titulo' => $titulo !== '' ? $titulo : 'Nueva publicación',
            'tipo' => $tipoTabla !== '' ? $tipoTabla : 'Actividad',
            'tipo_campo' => $tipoCampo,
            'estado' => $estadoSel,
            'fecha' => $fechaPub !== '' ? $fechaPub : date('d/m/Y'),
            'imagen' => $imagenActual,
            'texto_alt' => $textoAlt,
            'descripcion' => $descripcion,
        ];
        $idPost = $nuevoId;
    }

    if ($accion === 'vista_previa') {
        $mostrarVistaPrevia = true;
        $mensajeAviso = 'Vista previa lista.';
    } elseif ($accion === 'publicar') {
        $mensajeAviso = 'Noticia publicada correctamente.';
    } else {
        $mensajeAviso = 'Borrador de noticia guardado.';
    }

    file_put_contents($archivoDatos, json_encode($contenido, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $editId = $idPost;
    $esNueva = false;
}

$items = $contenido['noticias']['items'];
$noticiaActiva = [
    'id' => 0,
    'titulo' => '',
    'tipo' => 'Actividad',
    'tipo_campo' => 'Actividad cultural',
    'estado' => 'Borrador',
    'fecha' => '18/11/2026',
    'imagen' => '',
    'texto_alt' => '',
    'descripcion' => '',
];

if ($esNueva) {
    $noticiaActiva['imagen'] = '';
    $noticiaActiva['texto_alt'] = '';
    $noticiaActiva['descripcion'] = '';
} elseif ($editId > 0) {
    foreach ($items as $it) {
        if ((int)$it['id'] === $editId) {
            $noticiaActiva = $it;
            break;
        }
    }
} elseif (!empty($items)) {
    $noticiaActiva = $items[0];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Noticias - BiblioDesk</title>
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
            margin-bottom: 0.75rem;
        }
        .badge-borrador-bd {
            display: inline-block;
            background-color: #e4eedc;
            color: #365327;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.22rem 0.55rem;
            border-radius: 4px;
            margin-bottom: 1.25rem;
        }
        .panel-noticias-bd {
            background-color: #f3e8cf;
            border-radius: 8px;
            padding: 1.25rem 1.4rem;
            margin-bottom: 1.5rem;
        }
        .panel-noticias-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.35rem;
            color: #2c241e;
            margin: 0 0 0.85rem 0;
        }
        .fila-noticia-bd {
            background-color: #ffffff;
            border-radius: 6px;
            padding: 0.75rem 1rem;
            margin-bottom: 0.6rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.86rem;
        }
        .fila-noticia-bd:last-child {
            margin-bottom: 0;
        }
        .form-noticia-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.5rem 1.6rem;
        }
        .field-label-bd {
            font-size: 0.82rem;
            font-weight: 600;
            color: #2c241e;
            margin-bottom: 0.35rem;
            display: block;
        }
        .input-bd {
            background-color: #ffffff;
            border: 1px solid #e7decb;
            border-radius: 6px;
            padding: 0.5rem 0.78rem;
            font-size: 0.88rem;
            color: #2c241e;
            width: 100%;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.48rem 1rem;
            border-radius: 6px;
            font-size: 0.84rem;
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
            padding: 0.48rem 1rem;
            border-radius: 6px;
            font-size: 0.84rem;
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
            .content-bd { padding: 1.5rem 1rem; }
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
            <span>Políticas y contenido</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="mb-3">
                <a href="politicas_contenido.php" class="btn-crema">Volver a contenido</a>
            </div>

            <h1 class="title-bd">Editar Noticias</h1>
            <p class="subtitle-bd">Publicaciones con fotografía: eventos, avisos y actividades.</p>
            <div><span class="badge-borrador-bd"><?= htmlspecialchars($contenido['noticias']['estado_borrador'] ?? 'Borrador · Pendiente de publicación', ENT_QUOTES, 'UTF-8') ?></span></div>

            <?php if ($mensajeAviso !== ''): ?>
                <div class="alert alert-success py-2"><?= htmlspecialchars($mensajeAviso, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <section class="panel-noticias-bd">
                <h2 class="panel-noticias-title">Publicaciones de la biblioteca</h2>
                <div class="mb-3">
                    <a href="editar_noticias.php?nueva=1" class="btn-vino">Nueva publicación</a>
                </div>

                <?php foreach ($items as $it): ?>
                    <div class="fila-noticia-bd">
                        <div class="fw-semibold" style="min-width: 190px;"><?= htmlspecialchars($it['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div><?= htmlspecialchars($it['tipo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div><?= htmlspecialchars($it['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div><?= htmlspecialchars($it['fecha'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        <div>
                            <a href="editar_noticias.php?edit=<?= (int)$it['id'] ?>" class="text-dark text-decoration-none fw-medium">Editar</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <form method="POST" action="editar_noticias.php<?= $esNueva ? '?nueva=1' : ($editId > 0 ? '?edit=' . (int)$editId : '') ?>" enctype="multipart/form-data" class="form-noticia-bd">
                <input type="hidden" name="id_noticia" value="<?= (int)$noticiaActiva['id'] ?>">
                <input type="hidden" name="imagen_actual" value="<?= htmlspecialchars($noticiaActiva['imagen'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="tipo_tabla" value="<?= htmlspecialchars($noticiaActiva['tipo'] ?? 'Actividad', ENT_QUOTES, 'UTF-8') ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="titulo_publicacion" class="field-label-bd">Título de la publicación</label>
                        <input
                            type="text"
                            id="titulo_publicacion"
                            name="titulo_publicacion"
                            class="input-bd"
                            placeholder="Escribe el título"
                            value="<?= htmlspecialchars($noticiaActiva['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="tipo_publicacion" class="field-label-bd">Tipo de publicación</label>
                        <input
                            type="text"
                            id="tipo_publicacion"
                            name="tipo_publicacion"
                            class="input-bd"
                            value="<?= htmlspecialchars($noticiaActiva['tipo_campo'] ?? 'Actividad cultural', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="archivo_imagen" class="field-label-bd">Imagen de la noticia</label>
                        <input type="file" id="archivo_imagen" name="archivo_imagen" accept=".jpg,.jpeg,.png,.webp" class="input-bd">
                        <?php if (!empty($noticiaActiva['imagen'])): ?>
                            <small class="text-muted d-block mt-1">Actual: <?= htmlspecialchars($noticiaActiva['imagen'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="texto_alternativo" class="field-label-bd">Texto alternativo</label>
                        <input
                            type="text"
                            id="texto_alternativo"
                            name="texto_alternativo"
                            class="input-bd"
                            value="<?= htmlspecialchars($noticiaActiva['texto_alt'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-12">
                        <label for="descripcion" class="field-label-bd">Descripción</label>
                        <input
                            type="text"
                            id="descripcion"
                            name="descripcion"
                            class="input-bd"
                            value="<?= htmlspecialchars($noticiaActiva['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="fecha_publicacion" class="field-label-bd">Fecha de publicación</label>
                        <input
                            type="text"
                            id="fecha_publicacion"
                            name="fecha_publicacion"
                            class="input-bd"
                            value="<?= htmlspecialchars($noticiaActiva['fecha'] ?? '18/11/2026', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-6">
                        <label for="estado_publicacion" class="field-label-bd">Estado</label>
                        <input
                            type="text"
                            id="estado_publicacion"
                            name="estado_publicacion"
                            class="input-bd"
                            value="<?= htmlspecialchars($noticiaActiva['estado'] ?? 'Borrador', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" name="accion" value="guardar" class="btn-crema">Guardar borrador</button>
                    <button type="submit" name="accion" value="vista_previa" class="btn-crema">Vista previa</button>
                    <button type="submit" name="accion" value="publicar" class="btn-vino">Revisar y publicar</button>
                </div>
            </form>

            <?php if ($mostrarVistaPrevia): ?>
                <div class="form-noticia-bd mt-4">
                    <h3 class="panel-noticias-title">Vista previa de la noticia</h3>
                    <div class="mb-1"><strong>Título:</strong> <?= htmlspecialchars($noticiaActiva['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="mb-1"><strong>Tipo:</strong> <?= htmlspecialchars($noticiaActiva['tipo_campo'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="mb-1"><strong>Estado:</strong> <?= htmlspecialchars($noticiaActiva['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <strong>Fecha:</strong> <?= htmlspecialchars($noticiaActiva['fecha'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="mb-1"><strong>Descripción:</strong> <?= htmlspecialchars($noticiaActiva['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    <?php if (!empty($noticiaActiva['imagen']) && is_file(__DIR__ . '/' . ltrim($noticiaActiva['imagen'], '/'))): ?>
                        <img src="<?= htmlspecialchars($noticiaActiva['imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($noticiaActiva['texto_alt'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="max-width: 240px; border-radius: 6px; margin-top: 0.5rem;">
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>