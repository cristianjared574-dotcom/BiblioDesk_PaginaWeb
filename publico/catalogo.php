<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$buscar = trim((string)($_GET['buscar'] ?? ''));
$categoriaId = isset($_GET['categoria']) && ctype_digit((string)$_GET['categoria']) ? (int)$_GET['categoria'] : 0;

$categorias = [];
$resCat = mysqli_query($conexion, "SELECT ID_CATEGORIA, NOMBRE_CATEGORIA FROM CATEGORIA WHERE ESTADO = 'ACTIVO' ORDER BY NOMBRE_CATEGORIA ASC");
if ($resCat) {
    while ($filaCat = mysqli_fetch_assoc($resCat)) {
        $categorias[] = $filaCat;
    }
    mysqli_free_result($resCat);
}

$sql = "SELECT
            l.ID_LIBRO,
            l.CLAVE_LIBRO,
            l.ISBN,
            l.TITULO,
            l.DESCRIPCION,
            l.RUTA_PORTADA,
            c.NOMBRE_CATEGORIA,
            COALESCE(GROUP_CONCAT(DISTINCT a.NOMBRE_COMPLETO ORDER BY a.NOMBRE_COMPLETO SEPARATOR ', '), 'Autor por confirmar') AS AUTORES,
            (
                SELECT COUNT(*)
                FROM EJEMPLAR e
                WHERE e.ID_LIBRO = l.ID_LIBRO
                  AND e.DISPONIBILIDAD = 'DISPONIBLE'
                  AND e.ESTADO_FISICO <> 'DAÑADO'
            ) AS EJEMPLARES_DISPONIBLES
        FROM LIBRO l
        INNER JOIN CATEGORIA c ON l.ID_CATEGORIA = c.ID_CATEGORIA
        LEFT JOIN LIBRO_AUTOR la ON l.ID_LIBRO = la.ID_LIBRO
        LEFT JOIN AUTOR a ON la.ID_AUTOR = a.ID_AUTOR
        WHERE l.ESTADO = 'ACTIVO'";

$tipos = '';
$params = [];

if ($buscar !== '') {
    $sql .= " AND (
                l.TITULO LIKE ?
                OR l.ISBN LIKE ?
                OR l.CLAVE_LIBRO LIKE ?
                OR a.NOMBRE_COMPLETO LIKE ?
              )";
    $like = "%{$buscar}%";
    $tipos .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

if ($categoriaId > 0) {
    $sql .= " AND l.ID_CATEGORIA = ?";
    $tipos .= 'i';
    $params[] = $categoriaId;
}

$sql .= " GROUP BY l.ID_LIBRO, l.CLAVE_LIBRO, l.ISBN, l.TITULO, l.DESCRIPCION, l.RUTA_PORTADA, c.NOMBRE_CATEGORIA
          ORDER BY l.ID_LIBRO ASC";

$stmt = mysqli_prepare($conexion, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('No se pudo preparar la consulta del catálogo.');
}

if ($tipos !== '') {
    mysqli_stmt_bind_param($stmt, $tipos, ...$params);
}

mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$libros = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $libros[] = $fila;
    }
    mysqli_free_result($resultado);
}

mysqli_stmt_close($stmt);

$hayFiltro = ($buscar !== '' || $categoriaId > 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Catálogo público</title>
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
        .navbar-bd .navbar-toggler {
            border-color: rgba(245, 239, 230, 0.5);
            padding: 0.35rem 0.6rem;
        }
        .navbar-bd .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(243, 234, 211, 0.25);
        }
        .navbar-bd .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(245, 239, 230, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2.2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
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
        .caja-busqueda-bd {
            background-color: #f3ead3;
            border-radius: 10px;
            padding: 1.35rem 1.5rem;
        }
        .form-control, .form-select {
            background-color: #ffffff;
            border-color: #e6decb;
            color: #2c241e;
        }
        .btn-guinda {
            background-color: #691b14;
            color: #ffffff;
            border: none;
            border-radius: 7px;
        }
        .btn-guinda:hover,
        .btn-guinda:focus,
        .btn-guinda:active {
            background-color: #51130e;
            color: #ffffff;
        }
        .btn-ver-libro {
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            border-radius: 6px;
            padding: 0.45rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-ver-libro:hover,
        .btn-ver-libro:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .tarjeta-libro-bd {
            background-color: #ffffff;
            border: 1px solid #ebe4d5;
            border-radius: 10px;
            padding: 1.1rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 8px rgba(44, 36, 30, 0.04);
        }
        .portada-wrap-bd {
            width: 100%;
            aspect-ratio: 4 / 3;
            background-color: #f7f2e7;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .portada-wrap-bd img {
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
    <nav class="navbar navbar-expand-lg navbar-dark navbar-bd px-3 px-md-5 py-3 sticky-top">
        <div class="container-fluid px-0">
            <a class="navbar-brand text-white fw-bold fs-4 mb-0" href="index.php">
                BiblioDesk
                <span class="d-block" style="font-size: 0.62rem; letter-spacing: 0.08em; color: #e8dccb; font-weight: 500;">
                    UN ESPACIO PARA DESCUBRIR
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipalBD" aria-controls="menuPrincipalBD"
                    aria-expanded="false" aria-label="Alternar navegación">
                <span class="navbar-toggler-icon"></span>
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
        <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
            BiblioDesk &middot; Biblioteca
        </div>
        <h1 class="font-serif-bd display-6 fw-bold mt-1 mb-1">Catálogo público</h1>
        <p class="text-muted mb-4">Busca por título, autor o ISBN y consulta la disponibilidad.</p>

        <form method="GET" action="catalogo.php" class="caja-busqueda-bd mb-5" autocomplete="off">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-7 col-lg-8">
                    <label for="buscar" class="form-label small fw-bold mb-1">Buscar libros</label>
                    <input type="text" name="buscar" id="buscar" class="form-control"
                           autocomplete="off"
                           value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="col-12 col-sm-7 col-md-3 col-lg-2">
                    <label for="categoria" class="form-label small fw-bold mb-1">Categoría</label>
                    <select name="categoria" id="categoria" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= (int)$cat['ID_CATEGORIA'] ?>"
                                <?= $categoriaId === (int)$cat['ID_CATEGORIA'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$cat['NOMBRE_CATEGORIA'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-sm-5 col-md-2 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-guinda fw-semibold py-2">Buscar</button>
                </div>
            </div>
        </form>

        <?php if ($libros !== []): ?>
            <div class="row g-4">
                <?php foreach ($libros as $libro): ?>
                    <?php
                    $disponibles = (int)($libro['EJEMPLARES_DISPONIBLES'] ?? 0);
                    $archivoPortada = basename(trim((string)($libro['RUTA_PORTADA'] ?? '')));
                    $rutaPortada = ($archivoPortada !== '' && is_file(__DIR__ . '/../uploads/galeria/' . $archivoPortada))
                        ? '../uploads/galeria/' . $archivoPortada
                        : '';
                    ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="tarjeta-libro-bd">
                            <div class="portada-wrap-bd">
                                <?php if ($rutaPortada !== ''): ?>
                                    <img src="<?= htmlspecialchars($rutaPortada, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <span class="text-muted small">Sin portada</span>
                                <?php endif; ?>
                            </div>

                            <h2 class="h6 fw-bold mb-1" style="color: #241911;">
                                <?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>

                            <p class="text-muted small mb-1">
                                <?= htmlspecialchars((string)$libro['AUTORES'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p class="text-muted small mb-3">
                                <?= $disponibles ?> <?= $disponibles === 1 ? 'ejemplar disponible' : 'ejemplares disponibles' ?>
                            </p>

                            <div class="mt-auto">
                                <a href="detalle_libro.php?id=<?= (int)$libro['ID_LIBRO'] ?>" class="btn-ver-libro">
                                    Ver libro
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white border rounded-3 p-5 text-center" style="border-color: #ebe4d5 !important;">
                <p class="text-muted mb-3">
                    <?= $hayFiltro
                        ? 'No se encontraron libros que coincidan con tu búsqueda.'
                        : 'No hay libros disponibles en el catálogo por el momento.' ?>
                </p>
                <?php if ($hayFiltro): ?>
                    <a href="catalogo.php" class="btn-ver-libro">Ver todos los libros</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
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