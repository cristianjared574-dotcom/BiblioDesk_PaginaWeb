<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$idLibro = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($idLibro <= 0) {
    header('Location: catalogo.php');
    exit;
}

$sql = "SELECT
            l.ID_LIBRO,
            l.CLAVE_LIBRO,
            l.ISBN,
            l.TITULO,
            l.DESCRIPCION,
            l.ANIO_PUBLICACION,
            l.EDICION,
            l.NUMERO_PAGINAS,
            l.RUTA_PORTADA,
            c.NOMBRE_CATEGORIA,
            e.NOMBRE_EDITORIAL,
            COALESCE(GROUP_CONCAT(DISTINCT a.NOMBRE_COMPLETO ORDER BY a.NOMBRE_COMPLETO SEPARATOR ', '), 'Autor por confirmar') AS AUTORES,
            (
                SELECT COUNT(*)
                FROM EJEMPLAR ej
                WHERE ej.ID_LIBRO = l.ID_LIBRO
                  AND ej.DISPONIBILIDAD = 'DISPONIBLE'
                  AND ej.ESTADO_FISICO <> 'DAÑADO'
            ) AS EJEMPLARES_DISPONIBLES
        FROM LIBRO l
        INNER JOIN CATEGORIA c ON l.ID_CATEGORIA = c.ID_CATEGORIA
        INNER JOIN EDITORIAL e ON l.ID_EDITORIAL = e.ID_EDITORIAL
        LEFT JOIN LIBRO_AUTOR la ON l.ID_LIBRO = la.ID_LIBRO
        LEFT JOIN AUTOR a ON la.ID_AUTOR = a.ID_AUTOR
        WHERE l.ID_LIBRO = ? AND l.ESTADO = 'ACTIVO'
        GROUP BY l.ID_LIBRO
        LIMIT 1";

$stmt = mysqli_prepare($conexion, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('No se pudo consultar el detalle del libro.');
}

mysqli_stmt_bind_param($stmt, "i", $idLibro);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$libro = $resultado ? mysqli_fetch_assoc($resultado) : null;
if ($resultado) {
    mysqli_free_result($resultado);
}
mysqli_stmt_close($stmt);

if (!$libro) {
    header('Location: catalogo.php');
    exit;
}

$disponibles = (int)($libro['EJEMPLARES_DISPONIBLES'] ?? 0);
$archivoPortada = basename(trim((string)($libro['RUTA_PORTADA'] ?? '')));
$rutaPortada = ($archivoPortada !== '' && is_file(__DIR__ . '/../uploads/galeria/' . $archivoPortada))
    ? '../uploads/galeria/' . $archivoPortada
    : '';
$sesionLectorActiva = !empty($_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?> - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fcfaf5;
            color: #2c241e;
        }
        .font-serif-bd {
            font-family: Georgia, "Times New Roman", serif;
            color: #241911;
        }
        .navbar-bd, .footer-bd {
            background-color: #3b2316;
            color: #f5efe6;
        }
        .navbar-bd .nav-link {
            color: #f5efe6;
            font-size: 0.92rem;
            padding: 0.4rem 0.75rem;
        }
        .navbar-bd .nav-link:hover,
        .navbar-bd .nav-link:focus,
        .navbar-bd .nav-link.active {
            color: #f3ead3;
        }
        .dropdown-menu-bd {
            background-color: transparent;
            border: none;
            box-shadow: none;
            padding: 0.5rem 0 0 0;
            min-width: 195px;
        }
        .dropdown-menu-bd .dropdown-item {
            background-color: #f3ead3;
            color: #2c241e;
            border-radius: 6px;
            padding: 0.55rem 1rem;
            margin-bottom: 0.45rem;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 2px 6px rgba(44, 36, 30, 0.14);
        }
        .dropdown-menu-bd .dropdown-item:hover,
        .dropdown-menu-bd .dropdown-item:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .btn-volver-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.55rem 1.1rem;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-volver-bd:hover,
        .btn-volver-bd:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .badge-estado-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: 1px solid #e2d5b8;
            border-radius: 6px;
            padding: 0.35rem 0.75rem;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-block;
        }
        .btn-guinda {
            background-color: #691b14;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 0.65rem 1.35rem;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-guinda:hover,
        .btn-guinda:focus,
        .btn-guinda:active {
            background-color: #51130e;
            color: #ffffff;
        }
        .portada-detalle-bd {
            width: 100%;
            max-width: 300px;
            aspect-ratio: 3 / 4;
            background-color: #f3ead3;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(44, 36, 30, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .portada-detalle-bd img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .footer-bd a {
            color: #e8dccb;
            text-decoration: none;
        }
        .footer-bd a:hover {
            color: #ffffff;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- Encabezado -->
    <nav class="navbar navbar-expand-lg navbar-bd px-3 px-md-5 py-3 sticky-top">
        <div class="container-fluid px-0">
            <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">
                BiblioDesk
                <span class="d-block" style="font-size: 0.62rem; letter-spacing: 0.08em; color: #e8dccb; font-weight: 500;">
                    UN ESPACIO PARA DESCUBRIR
                </span>
            </a>

            <button class="navbar-toggler border-light" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                    aria-expanded="false" aria-label="Alternar navegación">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
                <ul class="navbar-nav align-items-lg-center gap-lg-2 my-2 my-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="dropdownQuienesSomos"
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">¿Quiénes somos?</a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-bd" aria-labelledby="dropdownQuienesSomos">
                            <li><a class="dropdown-item" href="historia.php">Historia</a></li>
                            <li><a class="dropdown-item" href="mision.php">Misión</a></li>
                            <li><a class="dropdown-item" href="vision.php">Visión</a></li>
                            <li><a class="dropdown-item" href="objetivos.php">Objetivos</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link active" href="catalogo.php">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="noticias.php">Noticias</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">Iniciar sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="mb-4">
            <a href="catalogo.php" class="btn-volver-bd">Volver al catálogo</a>
        </div>

        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-12 col-md-4 col-lg-3">
                <div class="portada-detalle-bd mx-auto mx-md-0">
                    <?php if ($rutaPortada !== ''): ?>
                        <img src="<?= htmlspecialchars($rutaPortada, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <span class="text-muted small">Sin portada disponible</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-md-8 col-lg-9">
                <h1 class="font-serif-bd display-5 fw-bold mb-1">
                    <?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <p class="text-muted fs-6 mb-3">
                    <?= htmlspecialchars((string)$libro['AUTORES'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="mb-3">
                    <?php if ($disponibles > 0): ?>
                        <span class="badge-estado-bd">
                            <?= $disponibles ?> <?= $disponibles === 1 ? 'ejemplar disponible' : 'ejemplares disponibles' ?>
                        </span>
                    <?php else: ?>
                        <span class="badge-estado-bd">Sin ejemplares disponibles</span>
                    <?php endif; ?>
                </div>

                <?php if (trim((string)($libro['DESCRIPCION'] ?? '')) !== ''): ?>
                    <p class="mb-3" style="line-height: 1.65; max-width: 720px;">
                        <?= nl2br(htmlspecialchars((string)$libro['DESCRIPCION'], ENT_QUOTES, 'UTF-8')) ?>
                    </p>
                <?php endif; ?>

                <div class="small text-muted mb-4" style="max-width: 720px;">
                    <span class="me-3"><strong>Categoría:</strong> <?= htmlspecialchars((string)$libro['NOMBRE_CATEGORIA'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="me-3"><strong>Editorial:</strong> <?= htmlspecialchars((string)$libro['NOMBRE_EDITORIAL'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (!empty($libro['ISBN'])): ?>
                        <span class="me-3"><strong>ISBN:</strong> <?= htmlspecialchars((string)$libro['ISBN'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if (!empty($libro['ANIO_PUBLICACION'])): ?>
                        <span><strong>Año:</strong> <?= (int)$libro['ANIO_PUBLICACION'] ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($disponibles <= 0): ?>
                    <p class="text-muted small mb-4">
                        Por ahora no puedes solicitar este título. Consulta otros libros disponibles.
                    </p>
                <?php endif; ?>

                <div>
                    <?php if ($sesionLectorActiva): ?>
                        <?php if ($disponibles > 0): ?>
                            <a href="solicitar_libro.php?id=<?= (int)$libro['ID_LIBRO'] ?>" class="btn-guinda">
                                Solicitar préstamo
                            </a>
                        <?php else: ?>
                            <a href="catalogo.php" class="btn-volver-bd">Explorar otros libros</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="../privado/login.php?redirect=<?= urlencode('publico/detalle_libro.php?id=' . (int)$libro['ID_LIBRO']) ?>"
                           class="btn-guinda">
                            Inicia sesión para solicitar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Pie de página -->
    <footer class="footer-bd py-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <h5 class="fw-bold mb-2">BiblioDesk</h5>
                    <p class="small mb-1 text-light">Un espacio para descubrir.</p>
                    <p class="small mb-1 text-light">Biblioteca Pública Regional</p>
                    <p class="small mb-3 text-light">Lic. Benito Pablo Juárez García</p>
                    <p class="small mb-0" style="color: #cbbba6; font-size: 0.78rem;">&copy; 2026 BiblioDesk · Proyecto académico UTHH</p>
                </div>
                <div class="col-12 col-sm-4 col-lg-2 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Ayuda y servicios</div>
                    <a href="servicios.php">Servicios</a>
                    <a href="preguntas_frecuentes.php">Preguntas frecuentes</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Contacto y ubicación</div>
                    <a href="contacto.php">Contacto</a>
                    <a href="ubicacion.php">Ubicación</a>
                </div>
                <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                    <div class="fw-bold text-white mb-1">Información legal</div>
                    <a href="condiciones.php">Condiciones de uso</a>
                    <a href="reglamento.php">Reglamento</a>
                    <a href="privacidad.php">Aviso de privacidad</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>