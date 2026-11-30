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

$sqlCrearTabla = "CREATE TABLE IF NOT EXISTS contenido_sitio (
    SECCION VARCHAR(40) NOT NULL PRIMARY KEY,
    ESTADO_FLUJO VARCHAR(60) NOT NULL DEFAULT 'Borrador · Pendiente de publicación',
    DATOS_JSON LONGTEXT NOT NULL,
    ACTUALIZADO_EN TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conexion, $sqlCrearTabla);

$contenidoPorDefecto = [
    'nosotros' => [
        'estado_flujo' => 'Borrador · Pendiente de publicación',
        'titulo_pagina' => 'Conócenos',
        'subtitulo' => 'Un lugar para leer, aprender y compartir.',
        'nombre_biblioteca' => 'Biblioteca Pública Regional Lic. Benito Pablo Juárez García',
        'localidad' => 'Huejutla de Reyes, Hidalgo',
        'quienes_somos' => 'Acercamos los servicios de la biblioteca a la comunidad mediante un catálogo fácil de consultar.',
        'historia' => 'Incorpora la reseña histórica validada por la institución.',
        'mision' => 'Facilitar el acceso a la información y acercar la lectura a la comunidad.',
        'vision' => 'Contribuir a una biblioteca conectada con sus lectores.',
        'objetivos' => 'Facilitar la búsqueda de libros, orientar sobre los servicios y ofrecer una navegación accesible.',
    ],
    'servicios' => [
        'estado_flujo' => 'Borrador · Pendiente de publicación',
        'titulo_pagina' => 'Servicios y préstamos',
        'subtitulo' => 'Conoce cómo solicitar un libro y preparar tu visita.',
        'como_solicitar' => '1. Busca un libro. 2. Inicia sesión y envía tu solicitud. 3. Espera la aprobación y recoge el ejemplar.',
        'horarios' => 'Completar con el horario aprobado por la biblioteca',
        'servicios_bib' => 'Consulta del catálogo, orientación y préstamo de ejemplares.',
        'normas_uso' => 'Cuida los materiales y devuélvelos en la fecha indicada.',
        'pregunta_frecuente' => '¿Necesito una cuenta para consultar los libros?',
        'respuesta_faq' => 'Puedes consultar el catálogo público. Para solicitar un préstamo necesitas iniciar sesión.',
    ],
    'contacto' => [
        'estado_flujo' => 'Borrador · Pendiente de publicación',
        'nombre_biblioteca' => 'Biblioteca Pública Regional Lic. Benito Pablo Juárez García',
        'direccion' => 'Completar con la dirección institucional',
        'municipio_estado' => 'Huejutla de Reyes, Hidalgo',
        'telefono' => 'Completar con el teléfono institucional',
        'correo' => 'Completar con el correo institucional',
        'enlace_mapa' => 'Agregar enlace de ubicación',
        'redes_sociales' => 'Agregar enlaces oficiales',
    ],
    'politicas' => [
        'estado_flujo' => 'Borrador · Pendiente de publicación',
        'dias_prestamo' => '14',
        'max_prestamos' => '3',
        'dias_recoger' => '3',
        'requisitos' => 'Cuenta activa y sin préstamos atrasados.',
        'reglamento' => 'Recoge el ejemplar antes del plazo indicado y devuélvelo en la fecha acordada.',
        'aviso_privacidad' => 'Incorporar el aviso de privacidad validado por la institución.',
        'politicas_uso' => 'Incorporar las condiciones de uso aprobadas.',
    ],
    'noticias' => [
        'estado_flujo' => 'Borrador · Pendiente de publicación',
        'items' => [
            [
                'id' => 1,
                'titulo' => 'Charlas y actividades culturales',
                'tipo' => 'Evento',
                'tipo_campo' => 'Actividad cultural',
                'estado' => 'Publicada',
                'fecha' => '18/11/2026',
                'imagen' => 'charlas-biblioteca.jpg',
                'texto_alt' => 'Encuentros, charlas y actividades culturales para la comunidad.',
                'descripcion' => 'Encuentros, charlas y actividades culturales para la comunidad.',
            ],
            [
                'id' => 2,
                'titulo' => 'Ajedrez en la biblioteca',
                'tipo' => 'Actividad',
                'tipo_campo' => 'Actividad cultural',
                'estado' => 'Borrador',
                'fecha' => '18/11/2026',
                'imagen' => 'ajedrez-biblioteca.jpg',
                'texto_alt' => 'Dos lectores jugando ajedrez en la biblioteca',
                'descripcion' => 'El ajedrez favorece la concentración, el pensamiento estratégico y la convivencia.',
            ],
            [
                'id' => 3,
                'titulo' => 'Lectura y aprendizaje infantil',
                'tipo' => 'Actividad',
                'tipo_campo' => 'Actividad cultural',
                'estado' => 'Publicada',
                'fecha' => '18/11/2026',
                'imagen' => 'lectura-infantil.jpg',
                'texto_alt' => 'Lectura y actividades educativas para niñas y niños.',
                'descripcion' => 'Lectura y actividades educativas para niñas y niños.',
            ],
        ],
    ],
];

foreach ($contenidoPorDefecto as $secClave => $datosDef) {
    $stmtCheck = mysqli_prepare($conexion, "SELECT SECCION FROM contenido_sitio WHERE SECCION = ? LIMIT 1");
    if ($stmtCheck) {
        mysqli_stmt_bind_param($stmtCheck, "s", $secClave);
        mysqli_stmt_execute($stmtCheck);
        $resCheck = mysqli_stmt_get_result($stmtCheck);
        $existe = ($resCheck && mysqli_num_rows($resCheck) > 0);
        if ($resCheck) mysqli_free_result($resCheck);
        mysqli_stmt_close($stmtCheck);

        if (!$existe) {
            $jsonDef = json_encode($datosDef, JSON_UNESCAPED_UNICODE);
            $estadoDef = (string)$datosDef['estado_flujo'];
            $stmtIns = mysqli_prepare($conexion, "INSERT INTO contenido_sitio (SECCION, ESTADO_FLUJO, DATOS_JSON) VALUES (?, ?, ?)");
            if ($stmtIns) {
                mysqli_stmt_bind_param($stmtIns, "sss", $secClave, $estadoDef, $jsonDef);
                mysqli_stmt_execute($stmtIns);
                mysqli_stmt_close($stmtIns);
            }
        }
    }
}

$contenido = $contenidoPorDefecto;
$resAll = mysqli_query($conexion, "SELECT SECCION, ESTADO_FLUJO, DATOS_JSON FROM contenido_sitio");
if ($resAll) {
    while ($row = mysqli_fetch_assoc($resAll)) {
        $secKey = (string)$row['SECCION'];
        if (isset($contenidoPorDefecto[$secKey])) {
            $decoded = json_decode((string)$row['DATOS_JSON'], true);
            $merged = is_array($decoded) ? array_merge($contenidoPorDefecto[$secKey], $decoded) : $contenidoPorDefecto[$secKey];
            $merged['estado_flujo'] = (string)$row['ESTADO_FLUJO'];
            $contenido[$secKey] = $merged;
        }
    }
    mysqli_free_result($resAll);
}

$seccionesValidas = ['nosotros', 'servicios', 'contacto', 'politicas'];
$nombresSeccionEtiqueta = [
    'nosotros' => 'Nosotros',
    'servicios' => 'Servicios',
    'noticias' => 'Noticias',
    'contacto' => 'Contacto',
    'politicas' => 'Políticas y préstamos',
];

$seccionActiva = trim((string)($_GET['seccion'] ?? ''));
if ($seccionActiva !== '' && !in_array($seccionActiva, $seccionesValidas, true)) {
    $seccionActiva = '';
}

$vistaPublicaSeccion = trim((string)($_GET['vista_publica'] ?? ''));
$seccionesPublicasValidas = ['nosotros', 'servicios', 'noticias', 'contacto', 'politicas'];
if ($vistaPublicaSeccion !== '' && !in_array($vistaPublicaSeccion, $seccionesPublicasValidas, true)) {
    $vistaPublicaSeccion = '';
}

$pantallaPaso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sec = trim((string)($_POST['seccion'] ?? ''));
    $accion = trim((string)($_POST['accion'] ?? ''));

    if (in_array($sec, $seccionesValidas, true)) {
        if ($accion === 'cancelar_revision') {
            $seccionActiva = $sec;
            $pantallaPaso = '';
        } elseif ($accion === 'confirmar_publicacion') {
            $nuevoEstado = 'Publicado · Actualizado';
            $contenido[$sec]['estado_flujo'] = $nuevoEstado;
            $jsonSave = json_encode($contenido[$sec], JSON_UNESCAPED_UNICODE);
            $stmtUpd = mysqli_prepare($conexion, "UPDATE contenido_sitio SET ESTADO_FLUJO = ?, DATOS_JSON = ? WHERE SECCION = ?");
            if ($stmtUpd) {
                mysqli_stmt_bind_param($stmtUpd, "sss", $nuevoEstado, $jsonSave, $sec);
                mysqli_stmt_execute($stmtUpd);
                mysqli_stmt_close($stmtUpd);
            }
            $seccionActiva = $sec;
            $pantallaPaso = 'contenido_publicado';
        } else {
            if ($sec === 'nosotros') {
                $contenido['nosotros'] = array_merge($contenido['nosotros'], [
                    'titulo_pagina' => trim((string)($_POST['titulo_pagina'] ?? '')),
                    'subtitulo' => trim((string)($_POST['subtitulo'] ?? '')),
                    'nombre_biblioteca' => trim((string)($_POST['nombre_biblioteca'] ?? '')),
                    'localidad' => trim((string)($_POST['localidad'] ?? '')),
                    'quienes_somos' => trim((string)($_POST['quienes_somos'] ?? '')),
                    'historia' => trim((string)($_POST['historia'] ?? '')),
                    'mision' => trim((string)($_POST['mision'] ?? '')),
                    'vision' => trim((string)($_POST['vision'] ?? '')),
                    'objetivos' => trim((string)($_POST['objetivos'] ?? '')),
                ]);
            } elseif ($sec === 'servicios') {
                $contenido['servicios'] = array_merge($contenido['servicios'], [
                    'titulo_pagina' => trim((string)($_POST['titulo_pagina'] ?? '')),
                    'subtitulo' => trim((string)($_POST['subtitulo'] ?? '')),
                    'como_solicitar' => trim((string)($_POST['como_solicitar'] ?? '')),
                    'horarios' => trim((string)($_POST['horarios'] ?? '')),
                    'servicios_bib' => trim((string)($_POST['servicios_bib'] ?? '')),
                    'normas_uso' => trim((string)($_POST['normas_uso'] ?? '')),
                    'pregunta_frecuente' => trim((string)($_POST['pregunta_frecuente'] ?? '')),
                    'respuesta_faq' => trim((string)($_POST['respuesta_faq'] ?? '')),
                ]);
            } elseif ($sec === 'contacto') {
                $contenido['contacto'] = array_merge($contenido['contacto'], [
                    'nombre_biblioteca' => trim((string)($_POST['nombre_biblioteca'] ?? '')),
                    'direccion' => trim((string)($_POST['direccion'] ?? '')),
                    'municipio_estado' => trim((string)($_POST['municipio_estado'] ?? '')),
                    'telefono' => trim((string)($_POST['telefono'] ?? '')),
                    'correo' => trim((string)($_POST['correo'] ?? '')),
                    'enlace_mapa' => trim((string)($_POST['enlace_mapa'] ?? '')),
                    'redes_sociales' => trim((string)($_POST['redes_sociales'] ?? '')),
                ]);
            } elseif ($sec === 'politicas') {
                $contenido['politicas'] = array_merge($contenido['politicas'], [
                    'dias_prestamo' => trim((string)($_POST['dias_prestamo'] ?? '14')),
                    'max_prestamos' => trim((string)($_POST['max_prestamos'] ?? '3')),
                    'dias_recoger' => trim((string)($_POST['dias_recoger'] ?? '3')),
                    'requisitos' => trim((string)($_POST['requisitos'] ?? '')),
                    'reglamento' => trim((string)($_POST['reglamento'] ?? '')),
                    'aviso_privacidad' => trim((string)($_POST['aviso_privacidad'] ?? '')),
                    'politicas_uso' => trim((string)($_POST['politicas_uso'] ?? '')),
                ]);
            }

            if ($accion === 'vista_previa') {
                $seccionActiva = $sec;
                $pantallaPaso = 'vista_previa';
            } elseif ($accion === 'revisar_publicar') {
                $jsonSave = json_encode($contenido[$sec], JSON_UNESCAPED_UNICODE);
                $stmtUpd = mysqli_prepare($conexion, "UPDATE contenido_sitio SET DATOS_JSON = ? WHERE SECCION = ?");
                if ($stmtUpd) {
                    mysqli_stmt_bind_param($stmtUpd, "ss", $jsonSave, $sec);
                    mysqli_stmt_execute($stmtUpd);
                    mysqli_stmt_close($stmtUpd);
                }
                $seccionActiva = $sec;
                $pantallaPaso = 'revisar_publicar';
            } elseif ($accion === 'guardar') {
                $nuevoEstado = 'Borrador · Pendiente de publicación';
                $contenido[$sec]['estado_flujo'] = $nuevoEstado;
                $jsonSave = json_encode($contenido[$sec], JSON_UNESCAPED_UNICODE);
                $stmtUpd = mysqli_prepare($conexion, "UPDATE contenido_sitio SET ESTADO_FLUJO = ?, DATOS_JSON = ? WHERE SECCION = ?");
                if ($stmtUpd) {
                    mysqli_stmt_bind_param($stmtUpd, "sss", $nuevoEstado, $jsonSave, $sec);
                    mysqli_stmt_execute($stmtUpd);
                    mysqli_stmt_close($stmtUpd);
                }
                $seccionActiva = $sec;
                $pantallaPaso = 'borrador_guardado';
            }
        }
    }
}

$tarjetasSeccion = [
    [
        'clave' => 'nosotros',
        'titulo' => 'Nosotros',
        'desc' => 'Identidad de la biblioteca, historia, misión, visión y objetivos.',
        'editar_url' => 'politicas_contenido.php?seccion=nosotros',
        'publica_url' => 'politicas_contenido.php?vista_publica=nosotros',
    ],
    [
        'clave' => 'servicios',
        'titulo' => 'Servicios',
        'desc' => 'Servicios bibliotecarios, horarios, normas y preguntas frecuentes.',
        'editar_url' => 'politicas_contenido.php?seccion=servicios',
        'publica_url' => 'politicas_contenido.php?vista_publica=servicios',
    ],
    [
        'clave' => 'noticias',
        'titulo' => 'Noticias',
        'desc' => 'Publicaciones con fotografía: eventos, avisos y actividades.',
        'editar_url' => 'editar_noticias.php',
        'publica_url' => 'politicas_contenido.php?vista_publica=noticias',
    ],
    [
        'clave' => 'contacto',
        'titulo' => 'Contacto',
        'desc' => 'Ubicación, medios de contacto y datos del pie de página.',
        'editar_url' => 'politicas_contenido.php?seccion=contacto',
        'publica_url' => 'politicas_contenido.php?vista_publica=contacto',
    ],
    [
        'clave' => 'politicas',
        'titulo' => 'Políticas y préstamos',
        'desc' => 'Plazos, requisitos, reglamento, privacidad y condiciones de uso.',
        'editar_url' => 'politicas_contenido.php?seccion=politicas',
        'publica_url' => 'politicas_contenido.php?vista_publica=politicas',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Políticas y contenido - BiblioDesk</title>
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
        .brand-box {
            padding: 0 0.5rem 0.5rem;
            margin-bottom: 0.5rem;
        }
        .brand-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.35rem;
            line-height: 1.15;
            color: #ffffff;
        }
        .brand-sub {
            font-size: 0.65rem;
            letter-spacing: 0.08em;
            color: #d8b467;
            text-transform: uppercase;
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

        /* Área principal y barra superior fija */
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
            max-width: 1120px;
        }
        .kicker-bd {
            font-size: 0.72rem;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #8c3b2b;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.3rem;
            color: #2c241e;
            margin: 0 0 0.35rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.5rem;
        }
        .banner-bd {
            background-color: #f3e8cf;
            border-radius: 8px;
            padding: 1.15rem 1.35rem;
            margin-bottom: 1.5rem;
        }
        .banner-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.2rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
        }
        .banner-sub {
            font-size: 0.86rem;
            color: #5c4d40;
            margin: 0;
        }
        .card-sec-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.35rem 1.45rem;
            height: 100%;
        }
        .card-sec-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.3rem;
            color: #2c241e;
            margin: 0 0 0.45rem 0;
        }
        .card-sec-desc {
            font-size: 0.86rem;
            color: #5c4d40;
            margin-bottom: 0.75rem;
        }
        .badge-publico-bd {
            display: inline-block;
            background-color: #e4eedc;
            color: #365327;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.22rem 0.55rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.52rem 1.05rem;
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
            padding: 0.52rem 1.05rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema:hover {
            background-color: #e3d4b0;
            color: #2c241e;
        }
        .editor-box-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1.65rem 1.8rem;
            margin-top: 0.5rem;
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
            padding: 0.55rem 0.85rem;
            font-size: 0.88rem;
            color: #2c241e;
            width: 100%;
        }
        .dialog-card-bd {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 2rem 2.2rem;
            max-width: 540px;
            margin: 2rem auto;
        }
        .dialog-title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.65rem;
            color: #2c241e;
            margin: 0 0 0.65rem 0;
        }
        .dialog-text-bd {
            font-size: 0.86rem;
            color: #5c4d40;
            margin-bottom: 1.5rem;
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
            <div class="brand-box">
                <div class="brand-title">BiblioDesk</div>
                <div class="brand-sub">UN ESPACIO PARA DESCUBRIR</div>
            </div>
            <div class="sidebar-label">Administrador</div>
            <nav>
                <a href="inicio.php" class="sidebar-link <?= $paginaActual === 'inicio' ? 'active' : '' ?>">Inicio</a>
                <a href="cuentas_personal.php" class="sidebar-link <?= $paginaActual === 'cuentas_personal' ? 'active' : '' ?>">Cuentas del personal</a>
                <a href="roles_permisos.php" class="sidebar-link">Roles y permisos</a>
                <a href="categorias.php" class="sidebar-link <?= $paginaActual === 'categorias' ? 'active' : '' ?>">Gestión de categorías</a>
                <a href="catalogo_supervision.php" class="sidebar-link <?= $paginaActual === 'catalogo_supervision' ? 'active' : '' ?>">Catálogo · supervisión</a>
                <a href="ejemplares_supervision.php" class="sidebar-link <?= $paginaActual === 'ejemplares_supervision' ? 'active' : '' ?>">Ejemplares · supervisión</a>
                <a href="reportes.php" class="sidebar-link <?= $paginaActual === 'reportes' ? 'active' : '' ?>">Reportes</a>
                <a href="politicas_contenido.php" class="sidebar-link <?= $paginaActual === 'politicas_contenido' ? 'active' : '' ?>">Políticas y contenido</a>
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
            <span>Políticas y contenido</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <?php if ($vistaPublicaSeccion !== ''): ?>
                <?php $etiquetaPub = $nombresSeccionEtiqueta[$vistaPublicaSeccion] ?? ucfirst($vistaPublicaSeccion); ?>
                <div class="mb-3">
                    <a href="politicas_contenido.php" class="btn-crema">Volver a contenido</a>
                </div>
                <div class="kicker-bd">BiblioDesk · Biblioteca</div>
                <h1 class="title-bd"><?= htmlspecialchars($etiquetaPub, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="subtitle-bd">Vista de consulta de la sección guardada en la base de datos.</p>

                <div class="editor-box-bd">
                    <?php if ($vistaPublicaSeccion === 'noticias'): ?>
                        <?php foreach (($contenido['noticias']['items'] ?? []) as $nItem): ?>
                            <div class="border-bottom pb-3 mb-3">
                                <h3 class="card-sec-title"><?= htmlspecialchars($nItem['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="small text-muted mb-2"><?= htmlspecialchars($nItem['tipo_campo'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($nItem['fecha'] ?? '', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($nItem['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                <p class="mb-0"><?= htmlspecialchars($nItem['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php foreach (($contenido[$vistaPublicaSeccion] ?? []) as $claveCampo => $valorCampo): ?>
                            <?php if ($claveCampo === 'estado_flujo') continue; ?>
                            <div class="mb-2">
                                <strong><?= htmlspecialchars(str_replace('_', ' ', ucfirst((string)$claveCampo)), ENT_QUOTES, 'UTF-8') ?>:</strong>
                                <span><?= htmlspecialchars((string)$valorCampo, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <?php elseif ($seccionActiva === ''): ?>
                <div class="kicker-bd">BiblioDesk · Biblioteca</div>
                <h1 class="title-bd">Políticas y contenido</h1>
                <p class="subtitle-bd">Administra la información del sitio público por sección. Revisa los cambios antes de publicarlos.</p>

                <div class="banner-bd">
                    <h2 class="banner-title">Borradores y publicaciones</h2>
                    <p class="banner-sub">Guardar borrador conserva los cambios para revisión. Publicar actualiza la sección elegida.</p>
                </div>

                <div class="row g-4">
                    <?php foreach ($tarjetasSeccion as $t): ?>
                        <div class="col-md-6">
                            <div class="card-sec-bd">
                                <h3 class="card-sec-title"><?= htmlspecialchars($t['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="card-sec-desc"><?= htmlspecialchars($t['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                                <div><span class="badge-publico-bd">Contenido público</span></div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= htmlspecialchars($t['editar_url'], ENT_QUOTES, 'UTF-8') ?>" class="btn-vino">Editar contenido</a>
                                    <a href="<?= htmlspecialchars($t['publica_url'], ENT_QUOTES, 'UTF-8') ?>" class="btn-crema">Ver página pública</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($pantallaPaso === 'borrador_guardado'): ?>
                <?php $etiquetaSec = $nombresSeccionEtiqueta[$seccionActiva] ?? ucfirst($seccionActiva); ?>
                <div class="dialog-card-bd text-center">
                    <h1 class="dialog-title-bd">Borrador guardado</h1>
                    <p class="dialog-text-bd">Los cambios de <?= htmlspecialchars($etiquetaSec, ENT_QUOTES, 'UTF-8') ?> están guardados para revisión. Todavía no se han publicado.</p>
                    <div class="d-flex flex-column align-items-center gap-2">
                        <a href="politicas_contenido.php?seccion=<?= urlencode($seccionActiva) ?>" class="btn-vino">Continuar editando</a>
                        <a href="politicas_contenido.php" class="btn-crema">Volver a contenido</a>
                    </div>
                </div>

            <?php elseif ($pantallaPaso === 'revisar_publicar'): ?>
                <?php $etiquetaSec = $nombresSeccionEtiqueta[$seccionActiva] ?? ucfirst($seccionActiva); ?>
                <div class="dialog-card-bd text-center">
                    <h1 class="dialog-title-bd">Revisar antes de publicar</h1>
                    <p class="dialog-text-bd">
                        Sección: <?= htmlspecialchars($etiquetaSec, ENT_QUOTES, 'UTF-8') ?><br>
                        Comprueba los textos, las imágenes y la información institucional. Solo se publicará esta sección.
                    </p>
                    <form method="POST" action="politicas_contenido.php?seccion=<?= urlencode($seccionActiva) ?>" class="d-flex flex-column align-items-center gap-2">
                        <input type="hidden" name="seccion" value="<?= htmlspecialchars($seccionActiva, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" name="accion" value="confirmar_publicacion" class="btn-vino">Confirmar publicación</button>
                        <button type="submit" name="accion" value="cancelar_revision" class="btn-crema">Cancelar</button>
                    </form>
                </div>

            <?php elseif ($pantallaPaso === 'contenido_publicado'): ?>
                <?php $etiquetaSec = $nombresSeccionEtiqueta[$seccionActiva] ?? ucfirst($seccionActiva); ?>
                <div class="dialog-card-bd text-center">
                    <h1 class="dialog-title-bd">Contenido publicado</h1>
                    <p class="dialog-text-bd">La sección <?= htmlspecialchars($etiquetaSec, ENT_QUOTES, 'UTF-8') ?> quedó publicada en este recorrido. Puedes volver al editor o revisar el sitio público.</p>
                    <div class="d-flex flex-column align-items-center gap-2">
                        <a href="politicas_contenido.php" class="btn-vino">Volver a contenido</a>
                        <a href="politicas_contenido.php?seccion=<?= urlencode($seccionActiva) ?>" class="btn-crema">Seguir editando</a>
                    </div>
                </div>

            <?php else: ?>
                <?php
                $titulosEditor = [
                    'nosotros' => ['Editar Nosotros', 'Identidad de la biblioteca, historia, misión, visión y objetivos.'],
                    'servicios' => ['Editar Servicios', 'Servicios bibliotecarios, horarios, normas y preguntas frecuentes.'],
                    'contacto' => ['Editar Contacto', 'Ubicación, medios de contacto y datos del pie de página.'],
                    'politicas' => ['Editar Políticas y préstamos', 'Plazos, requisitos, reglamento, privacidad y condiciones de uso.'],
                ];
                $metaSec = $titulosEditor[$seccionActiva];
                $datosSec = $contenido[$seccionActiva];
                ?>
                <div class="mb-3">
                    <a href="politicas_contenido.php" class="btn-crema">Volver a contenido</a>
                </div>
                <div class="kicker-bd">BiblioDesk · Biblioteca</div>
                <h1 class="title-bd"><?= htmlspecialchars($metaSec[0], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="subtitle-bd mb-2"><?= htmlspecialchars($metaSec[1], ENT_QUOTES, 'UTF-8') ?></p>
                <div class="mb-3">
                    <span class="badge-publico-bd"><?= htmlspecialchars($datosSec['estado_flujo'] ?? 'Borrador · Pendiente de publicación', ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <form method="POST" action="politicas_contenido.php?seccion=<?= urlencode($seccionActiva) ?>" class="editor-box-bd">
                    <input type="hidden" name="seccion" value="<?= htmlspecialchars($seccionActiva, ENT_QUOTES, 'UTF-8') ?>">

                    <?php if ($seccionActiva === 'nosotros'): ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="field-label-bd">Título de la página</label>
                                <input type="text" name="titulo_pagina" class="input-bd" value="<?= htmlspecialchars($datosSec['titulo_pagina'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Subtítulo</label>
                                <input type="text" name="subtitulo" class="input-bd" value="<?= htmlspecialchars($datosSec['subtitulo'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Nombre de la biblioteca</label>
                                <input type="text" name="nombre_biblioteca" class="input-bd" value="<?= htmlspecialchars($datosSec['nombre_biblioteca'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Localidad</label>
                                <input type="text" name="localidad" class="input-bd" value="<?= htmlspecialchars($datosSec['localidad'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">¿Quiénes somos?</label>
                                <input type="text" name="quienes_somos" class="input-bd" value="<?= htmlspecialchars($datosSec['quienes_somos'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Historia de la biblioteca</label>
                                <input type="text" name="historia" class="input-bd" value="<?= htmlspecialchars($datosSec['historia'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Misión</label>
                                <input type="text" name="mision" class="input-bd" value="<?= htmlspecialchars($datosSec['mision'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Visión</label>
                                <input type="text" name="vision" class="input-bd" value="<?= htmlspecialchars($datosSec['vision'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Objetivos</label>
                                <input type="text" name="objetivos" class="input-bd" value="<?= htmlspecialchars($datosSec['objetivos'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    <?php elseif ($seccionActiva === 'servicios'): ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="field-label-bd">Título de la página</label>
                                <input type="text" name="titulo_pagina" class="input-bd" value="<?= htmlspecialchars($datosSec['titulo_pagina'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Subtítulo</label>
                                <input type="text" name="subtitulo" class="input-bd" value="<?= htmlspecialchars($datosSec['subtitulo'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Cómo solicitar un libro</label>
                                <input type="text" name="como_solicitar" class="input-bd" value="<?= htmlspecialchars($datosSec['como_solicitar'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Horarios de atención</label>
                                <input type="text" name="horarios" class="input-bd" value="<?= htmlspecialchars($datosSec['horarios'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Servicios bibliotecarios</label>
                                <input type="text" name="servicios_bib" class="input-bd" value="<?= htmlspecialchars($datosSec['servicios_bib'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Normas de uso</label>
                                <input type="text" name="normas_uso" class="input-bd" value="<?= htmlspecialchars($datosSec['normas_uso'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Pregunta frecuente</label>
                                <input type="text" name="pregunta_frecuente" class="input-bd" value="<?= htmlspecialchars($datosSec['pregunta_frecuente'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Respuesta</label>
                                <input type="text" name="respuesta_faq" class="input-bd" value="<?= htmlspecialchars($datosSec['respuesta_faq'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    <?php elseif ($seccionActiva === 'contacto'): ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="field-label-bd">Nombre de la biblioteca</label>
                                <input type="text" name="nombre_biblioteca" class="input-bd" value="<?= htmlspecialchars($datosSec['nombre_biblioteca'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Dirección</label>
                                <input type="text" name="direccion" class="input-bd" value="<?= htmlspecialchars($datosSec['direccion'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Municipio y estado</label>
                                <input type="text" name="municipio_estado" class="input-bd" value="<?= htmlspecialchars($datosSec['municipio_estado'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Teléfono</label>
                                <input type="text" name="telefono" class="input-bd" value="<?= htmlspecialchars($datosSec['telefono'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Correo electrónico</label>
                                <input type="text" name="correo" class="input-bd" value="<?= htmlspecialchars($datosSec['correo'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Enlace del mapa</label>
                                <input type="text" name="enlace_mapa" class="input-bd" value="<?= htmlspecialchars($datosSec['enlace_mapa'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Redes sociales</label>
                                <input type="text" name="redes_sociales" class="input-bd" value="<?= htmlspecialchars($datosSec['redes_sociales'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    <?php elseif ($seccionActiva === 'politicas'): ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="field-label-bd">Días de préstamo</label>
                                <input type="text" name="dias_prestamo" class="input-bd" value="<?= htmlspecialchars($datosSec['dias_prestamo'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Máximo de préstamos por lector</label>
                                <input type="text" name="max_prestamos" class="input-bd" value="<?= htmlspecialchars($datosSec['max_prestamos'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label-bd">Días para recoger una solicitud aprobada</label>
                                <input type="text" name="dias_recoger" class="input-bd" value="<?= htmlspecialchars($datosSec['dias_recoger'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Requisitos de préstamo</label>
                                <input type="text" name="requisitos" class="input-bd" value="<?= htmlspecialchars($datosSec['requisitos'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Reglamento de préstamos</label>
                                <input type="text" name="reglamento" class="input-bd" value="<?= htmlspecialchars($datosSec['reglamento'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Aviso de privacidad</label>
                                <input type="text" name="aviso_privacidad" class="input-bd" value="<?= htmlspecialchars($datosSec['aviso_privacidad'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12">
                                <label class="field-label-bd">Políticas de uso</label>
                                <input type="text" name="politicas_uso" class="input-bd" value="<?= htmlspecialchars($datosSec['politicas_uso'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" name="accion" value="guardar" class="btn-crema">Guardar borrador</button>
                        <button type="submit" name="accion" value="vista_previa" class="btn-crema">Vista previa</button>
                        <button type="submit" name="accion" value="revisar_publicar" class="btn-vino">Revisar y publicar</button>
                    </div>
                </form>

                <?php if ($pantallaPaso === 'vista_previa'): ?>
                    <div class="editor-box-bd mt-4">
                        <h3 class="card-sec-title">Vista previa · <?= htmlspecialchars($metaSec[0], ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php foreach ($datosSec as $k => $v): ?>
                            <?php if ($k === 'estado_flujo') continue; ?>
                            <div class="mb-2">
                                <strong><?= htmlspecialchars(str_replace('_', ' ', ucfirst((string)$k)), ENT_QUOTES, 'UTF-8') ?>:</strong>
                                <span><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>