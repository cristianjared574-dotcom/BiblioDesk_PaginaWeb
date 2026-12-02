<?php
session_start();

// Candado de seguridad: sesión activa y rol BIBLIOTECARIO
if (!isset($_SESSION['admin_id']) || ($_SESSION['rol'] ?? '') !== 'BIBLIOTECARIO') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion)) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombre = (string)($_SESSION['admin_nombre'] ?? 'Usuario');
$rol = strtoupper((string)($_SESSION['rol'] ?? 'BIBLIOTECARIO'));

// Cargar catálogos para los filtros
$autoresFiltro = [];
$resAut = mysqli_query($conexion, "SELECT ID_AUTOR, NOMBRE_COMPLETO FROM AUTOR ORDER BY NOMBRE_COMPLETO ASC");
if ($resAut) {
    while ($fila = mysqli_fetch_assoc($resAut)) {
        $autoresFiltro[] = $fila;
    }
    mysqli_free_result($resAut);
}

$categoriasFiltro = [];
$resCat = mysqli_query($conexion, "SELECT ID_CATEGORIA, NOMBRE_CATEGORIA FROM CATEGORIA ORDER BY NOMBRE_CATEGORIA ASC");
if ($resCat) {
    while ($fila = mysqli_fetch_assoc($resCat)) {
        $categoriasFiltro[] = $fila;
    }
    mysqli_free_result($resCat);
}

$editorialesFiltro = [];
$resEd = mysqli_query($conexion, "SELECT ID_EDITORIAL, NOMBRE_EDITORIAL FROM EDITORIAL ORDER BY NOMBRE_EDITORIAL ASC");
if ($resEd) {
    while ($fila = mysqli_fetch_assoc($resEd)) {
        $editorialesFiltro[] = $fila;
    }
    mysqli_free_result($resEd);
}

$buscar = trim((string)($_GET['buscar'] ?? ''));
$idAutorFiltro = isset($_GET['id_autor']) && ctype_digit((string)$_GET['id_autor']) ? (int)$_GET['id_autor'] : 0;
$idCategoriaFiltro = isset($_GET['id_categoria']) && ctype_digit((string)$_GET['id_categoria']) ? (int)$_GET['id_categoria'] : 0;
$idEditorialFiltro = isset($_GET['id_editorial']) && ctype_digit((string)$_GET['id_editorial']) ? (int)$_GET['id_editorial'] : 0;
$estado = strtoupper(trim((string)($_GET['estado'] ?? '')));
$estadoValido = in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : '';

$hayFiltro = ($buscar !== '' || $idAutorFiltro > 0 || $idCategoriaFiltro > 0 || $idEditorialFiltro > 0 || $estadoValido !== '');

$mensajes = [
    'registrado'  => ['tipo' => 'success', 'texto' => 'El libro se registró correctamente.'],
    'actualizado' => ['tipo' => 'success', 'texto' => 'El libro se actualizó correctamente.'],
    'eliminado'   => ['tipo' => 'warning', 'texto' => 'El estado del libro se actualizó.'],
];
$alerta = $mensajes[$_GET['mensaje'] ?? ''] ?? null;

$sqlBase = "SELECT
                L.ID_LIBRO,
                L.CLAVE_LIBRO,
                L.TITULO,
                L.ESTADO,
                C.NOMBRE_CATEGORIA,
                E.NOMBRE_EDITORIAL,
                GROUP_CONCAT(DISTINCT A.NOMBRE_COMPLETO ORDER BY A.NOMBRE_COMPLETO SEPARATOR ', ') AS AUTORES
            FROM LIBRO L
            INNER JOIN CATEGORIA C ON L.ID_CATEGORIA = C.ID_CATEGORIA
            INNER JOIN EDITORIAL E ON L.ID_EDITORIAL = E.ID_EDITORIAL
            LEFT JOIN LIBRO_AUTOR LA ON L.ID_LIBRO = LA.ID_LIBRO
            LEFT JOIN AUTOR A ON LA.ID_AUTOR = A.ID_AUTOR
            WHERE 1=1";

$tipos = '';
$params = [];

if ($buscar !== '') {
    $sqlBase .= " AND (L.CLAVE_LIBRO LIKE ? OR L.TITULO LIKE ? OR C.NOMBRE_CATEGORIA LIKE ? OR E.NOMBRE_EDITORIAL LIKE ? OR A.NOMBRE_COMPLETO LIKE ?)";
    $like = "%{$buscar}%";
    $tipos .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($idCategoriaFiltro > 0) {
    $sqlBase .= " AND L.ID_CATEGORIA = ?";
    $tipos .= 'i';
    $params[] = $idCategoriaFiltro;
}

if ($idEditorialFiltro > 0) {
    $sqlBase .= " AND L.ID_EDITORIAL = ?";
    $tipos .= 'i';
    $params[] = $idEditorialFiltro;
}

if ($idAutorFiltro > 0) {
    $sqlBase .= " AND EXISTS (
                    SELECT 1 FROM LIBRO_AUTOR LA_FILTRO
                    WHERE LA_FILTRO.ID_LIBRO = L.ID_LIBRO
                      AND LA_FILTRO.ID_AUTOR = ?
                  )";
    $tipos .= 'i';
    $params[] = $idAutorFiltro;
}

if ($estadoValido !== '') {
    $sqlBase .= " AND L.ESTADO = ?";
    $tipos .= 's';
    $params[] = $estadoValido;
}

$sqlBase .= " GROUP BY L.ID_LIBRO, L.CLAVE_LIBRO, L.TITULO, L.ESTADO, C.NOMBRE_CATEGORIA, E.NOMBRE_EDITORIAL";

// Total de registros y paginación
$porPagina = 8;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$totalRegistros = 0;

$sqlCount = "SELECT COUNT(*) AS total FROM (" . $sqlBase . ") AS sub_libros";
$stmtCount = mysqli_prepare($conexion, $sqlCount);
if (!$stmtCount) {
    http_response_code(500);
    exit('No se pudo preparar el conteo de libros.');
}

if ($tipos !== '') {
    mysqli_stmt_bind_param($stmtCount, $tipos, ...$params);
}

mysqli_stmt_execute($stmtCount);
$resCount = mysqli_stmt_get_result($stmtCount);
if ($resCount && ($filaCount = mysqli_fetch_assoc($resCount))) {
    $totalRegistros = (int)($filaCount['total'] ?? 0);
    mysqli_free_result($resCount);
}
mysqli_stmt_close($stmtCount);

$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;

function construirUrlPaginacionLibros(
    int $numPagina,
    string $buscar,
    int $idAutorFiltro,
    int $idCategoriaFiltro,
    int $idEditorialFiltro,
    string $estadoValido
): string {
    $queryParams = ['pagina' => $numPagina];
    if ($buscar !== '') {
        $queryParams['buscar'] = $buscar;
    }
    if ($idAutorFiltro > 0) {
        $queryParams['id_autor'] = $idAutorFiltro;
    }
    if ($idCategoriaFiltro > 0) {
        $queryParams['id_categoria'] = $idCategoriaFiltro;
    }
    if ($idEditorialFiltro > 0) {
        $queryParams['id_editorial'] = $idEditorialFiltro;
    }
    if ($estadoValido !== '') {
        $queryParams['estado'] = $estadoValido;
    }
    return 'registros_libros.php?' . http_build_query($queryParams);
}

$sql = $sqlBase . " ORDER BY L.ID_LIBRO DESC LIMIT ? OFFSET ?";
$tiposSelect = $tipos . 'ii';
$paramsSelect = array_merge($params, [$porPagina, $offset]);

$stmt = mysqli_prepare($conexion, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('No se pudo preparar la consulta de libros.');
}

mysqli_stmt_bind_param($stmt, $tiposSelect, ...$paramsSelect);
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

$enlacesMenu = [
    ['href' => 'inicio.php', 'label' => 'Inicio'],
    ['href' => 'registros_libros.php', 'label' => 'Gestión de libros', 'activo' => true],
    ['href' => 'ejemplares.php', 'label' => 'Gestión de ejemplares'],
    ['href' => 'lectores.php', 'label' => 'Gestión de lectores'],
    ['href' => 'categorias.php', 'label' => 'Categorías'],
    ['href' => 'autores.php', 'label' => 'Autores'],
    ['href' => 'editoriales.php', 'label' => 'Editoriales'],
    ['href' => 'solicitudes.php', 'label' => 'Solicitudes'],
    ['href' => 'prestamos.php', 'label' => 'Préstamos y devoluciones'],
    ['href' => 'reportes.php', 'label' => 'Reportes'],
    ['href' => 'perfil.php', 'label' => 'Mi perfil'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Gestión de libros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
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
            color: #2c241e;
            font-weight: 600;
            border: none;
            padding: 12px 14px;
        }
        .tabla-bibliodesk tbody td {
            color: #2c241e;
            padding: 14px;
            border-color: #f0e9d8;
            vertical-align: middle;
        }
        .form-control, .form-select {
            background-color: #fcfaf5;
            border-color: #e6decb;
        }
        .btn-guinda {
            background-color: #691b14;
            color: #ffffff;
            border: none;
        }
        .btn-guinda:hover,
        .btn-guinda:focus,
        .btn-guinda:active {
            background-color: #51130e;
            color: #ffffff;
        }
        .btn-crema-pag {
            background-color: #f3ead3;
            color: #2c241e;
            border: 1px solid #e6decb;
            padding: 0.35rem 0.75rem;
            border-radius: 7px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema-pag:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .btn-guinda-pag {
            background-color: #691b14;
            color: #ffffff;
            border: 1px solid #691b14;
            padding: 0.35rem 0.75rem;
            border-radius: 7px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-guinda-pag:hover {
            background-color: #51130e;
            color: #ffffff;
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
    </style>
</head>
<body>

<div class="layout-panel">
    <aside class="sidebar-bd">
        <a href="../../publico/index.php" class="text-decoration-none text-white d-block px-2">
            <div class="fw-bold fs-4 titulo-serif text-white">BiblioDesk</div>
            <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #e8dccb;">UN ESPACIO PARA DESCUBRIR</div>
        </a>

        <div class="sidebar-subtitulo"><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></div>

        <nav aria-label="Navegación de bibliotecario">
            <?php foreach ($enlacesMenu as $item): ?>
                <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                   class="sidebar-link <?= !empty($item['activo']) ? 'activo' : '' ?>">
                    <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <a href="../logout.php" class="btn-cerrar-bd">Cerrar sesión</a>
    </aside>

    <div class="contenido-derecho">
        <header class="topbar-crema">
            <span class="small text-muted">Gestión de libros</span>
            <span class="topbar-usuario">
                <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(strtolower($rol), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </header>

        <main class="main-panel">
            <small class="text-uppercase fw-bold" style="color: #a66a4e; letter-spacing: 1px;">
                BIBLIODESK &middot; BIBLIOTECA
            </small>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-1">
                <h1 class="mb-0 titulo-serif">Gestión de libros</h1>
                <a href="libro_registrar.php" class="btn btn-guinda px-3 py-2">Registrar nuevo libro</a>
            </div>
            <p class="text-muted mb-4">Consulta y organiza los registros de la biblioteca.</p>

            <?php if ($alerta !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> py-2">
                    <?= htmlspecialchars($alerta['texto'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="GET" action="registros_libros.php" class="panel-filtro mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="buscar" class="form-label fw-semibold small">
                            Buscar por clave, título o datos
                        </label>
                        <input type="text" name="buscar" id="buscar" class="form-control"
                               value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                        <label for="id_autor" class="form-label fw-semibold small">Autor</label>
                        <select name="id_autor" id="id_autor" class="form-select">
                            <option value="">Todos</option>
                            <?php foreach ($autoresFiltro as $aut): ?>
                                <option value="<?= (int)$aut['ID_AUTOR'] ?>"
                                    <?= $idAutorFiltro === (int)$aut['ID_AUTOR'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$aut['NOMBRE_COMPLETO'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                        <label for="id_categoria" class="form-label fw-semibold small">Categoría</label>
                        <select name="id_categoria" id="id_categoria" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($categoriasFiltro as $cat): ?>
                                <option value="<?= (int)$cat['ID_CATEGORIA'] ?>"
                                    <?= $idCategoriaFiltro === (int)$cat['ID_CATEGORIA'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$cat['NOMBRE_CATEGORIA'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                        <label for="id_editorial" class="form-label fw-semibold small">Editorial</label>
                        <select name="id_editorial" id="id_editorial" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($editorialesFiltro as $ed): ?>
                                <option value="<?= (int)$ed['ID_EDITORIAL'] ?>"
                                    <?= $idEditorialFiltro === (int)$ed['ID_EDITORIAL'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$ed['NOMBRE_EDITORIAL'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                        <label for="estado" class="form-label fw-semibold small">Estado</label>
                        <select name="estado" id="estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="ACTIVO" <?= $estadoValido === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                            <option value="INACTIVO" <?= $estadoValido === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>

                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                        <?php if ($hayFiltro): ?>
                            <a href="registros_libros.php" class="btn btn-outline-secondary">Limpiar filtros</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-guinda px-4">Buscar</button>
                    </div>
                </div>
            </form>

            <div class="tarjeta-tabla">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <span class="small text-muted">
                        Mostrando <?= count($libros) ?> de <?= $totalRegistros ?> libro<?= $totalRegistros === 1 ? '' : 's' ?>
                    </span>
                    <span class="small text-muted">
                        Página <?= $pagina ?> de <?= $totalPaginas ?>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table tabla-bibliodesk mb-0">
                        <thead>
                            <tr>
                                <th>Clave</th>
                                <th>Libro</th>
                                <th>Autores</th>
                                <th>Categoría</th>
                                <th>Editorial</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($libros !== []): ?>
                                <?php foreach ($libros as $libro): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string)$libro['CLAVE_LIBRO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)$libro['TITULO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)($libro['AUTORES'] ?? 'Sin autor'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)$libro['NOMBRE_CATEGORIA'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)$libro['NOMBRE_EDITORIAL'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars(ucfirst(strtolower((string)$libro['ESTADO'])), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-nowrap">
                                            <a href="libro_registrar.php?id=<?= (int)$libro['ID_LIBRO'] ?>"
                                               class="text-decoration-none text-dark">Ver / editar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <?= $hayFiltro
                                            ? 'No se encontraron libros que coincidan con el filtro.'
                                            : 'No hay libros registrados todavía.' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav aria-label="Paginación de libros" class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small text-muted">
                            Página <?= $pagina ?> de <?= $totalPaginas ?>
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($pagina > 1): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLibros($pagina - 1, $buscar, $idAutorFiltro, $idCategoriaFiltro, $idEditorialFiltro, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn-crema-pag">Anterior</a>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLibros($p, $buscar, $idAutorFiltro, $idCategoriaFiltro, $idEditorialFiltro, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
                                   class="<?= $p === $pagina ? 'btn-guinda-pag' : 'btn-crema-pag' ?>">
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($pagina < $totalPaginas): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLibros($pagina + 1, $buscar, $idAutorFiltro, $idCategoriaFiltro, $idEditorialFiltro, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn-crema-pag">Siguiente</a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>