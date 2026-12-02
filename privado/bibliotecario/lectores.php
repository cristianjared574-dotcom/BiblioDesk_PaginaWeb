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

$buscar = trim((string)($_GET['buscar'] ?? ''));
$estado = strtoupper(trim((string)($_GET['estado'] ?? '')));
$estadoValido = in_array($estado, ['ACTIVO', 'BAJA'], true) ? $estado : '';

$hayFiltro = ($buscar !== '' || $estadoValido !== '');

$mensajes = [
    'registrado'  => ['tipo' => 'success', 'texto' => 'El lector se registró correctamente.'],
    'actualizado' => ['tipo' => 'success', 'texto' => 'Los datos del lector se actualizaron correctamente.'],
];
$alerta = $mensajes[$_GET['mensaje'] ?? ''] ?? null;

$whereSql = " FROM USUARIO WHERE 1=1";
$tipos = '';
$params = [];

if ($buscar !== '') {
    $whereSql .= " AND (
                MATRICULA_USUARIO LIKE ?
                OR NOMBRE LIKE ?
                OR APELLIDOP LIKE ?
                OR APELLIDOM LIKE ?
                OR CORREO LIKE ?
                OR TELEFONO LIKE ?
                OR CONCAT_WS(' ', NOMBRE, APELLIDOP, APELLIDOM) LIKE ?
              )";
    $like = "%{$buscar}%";
    $tipos .= 'sssssss';
    array_push($params, $like, $like, $like, $like, $like, $like, $like);
}

if ($estadoValido !== '') {
    $whereSql .= " AND ESTADO = ?";
    $tipos .= 's';
    $params[] = $estadoValido;
}

// Conteo total y paginación
$porPagina = 8;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$totalRegistros = 0;

$sqlCount = "SELECT COUNT(*) AS total" . $whereSql;
$stmtCount = mysqli_prepare($conexion, $sqlCount);
if (!$stmtCount) {
    http_response_code(500);
    exit('No se pudo preparar el conteo de lectores.');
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

function construirUrlPaginacionLectores(int $numPagina, string $buscar, string $estadoValido): string {
    $queryParams = ['pagina' => $numPagina];
    if ($buscar !== '') {
        $queryParams['buscar'] = $buscar;
    }
    if ($estadoValido !== '') {
        $queryParams['estado'] = $estadoValido;
    }
    return 'lectores.php?' . http_build_query($queryParams);
}

$sql = "SELECT ID_USUARIO, MATRICULA_USUARIO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, ESTADO"
     . $whereSql
     . " ORDER BY ID_USUARIO DESC LIMIT ? OFFSET ?";

$tiposSelect = $tipos . 'ii';
$paramsSelect = array_merge($params, [$porPagina, $offset]);

$stmt = mysqli_prepare($conexion, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('No se pudo preparar la consulta de lectores.');
}

mysqli_stmt_bind_param($stmt, $tiposSelect, ...$paramsSelect);

mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$lectores = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $lectores[] = $fila;
    }
    mysqli_free_result($resultado);
}

mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de lectores - BiblioDesk</title>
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

        /* Barra lateral izquierda */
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

        /* Contenedor derecho a pantalla completa */
        .contenido-derecho {
            flex: 1;
            width: 100%;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .font-serif-bd { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .topbar-bd { background-color: #f3ead3; border-bottom: 1px solid #e5dcc8; color: #3b2316; }
        .bg-crema-bd { background-color: #f3ead3; color: #2c241e; }
        .btn-guinda { background-color: #691b14; color: #ffffff; border: none; }
        .btn-guinda:hover,
        .btn-guinda:focus,
        .btn-guinda:active { background-color: #51130e; color: #ffffff; }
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
        .form-control, .form-select { background-color: #fcfaf5; border-color: #e6decb; }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                width: 100%;
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="layout-panel">
    <!-- Menú lateral -->
    <aside class="sidebar-bd">
        <a href="../../publico/index.php" class="text-decoration-none text-white d-block px-2">
            <div class="fw-bold fs-4 titulo-serif text-white">BiblioDesk</div>
            <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #e8dccb;">UN ESPACIO PARA DESCUBRIR</div>
        </a>

        <div class="sidebar-subtitulo"><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></div>

        <nav aria-label="Navegación de bibliotecario">
            <a href="inicio.php" class="sidebar-link">Inicio</a>
            <a href="registros_libros.php" class="sidebar-link">Gestión de libros</a>
            <a href="ejemplares.php" class="sidebar-link">Gestión de ejemplares</a>
            <a href="lectores.php" class="sidebar-link activo">Gestión de lectores</a>
            <a href="categorias.php" class="sidebar-link">Categorías</a>
            <a href="autores.php" class="sidebar-link">Autores</a>
            <a href="editoriales.php" class="sidebar-link">Editoriales</a>
            <a href="solicitudes.php" class="sidebar-link">Solicitudes</a>
            <a href="prestamos.php" class="sidebar-link">Préstamos y devoluciones</a>
            <a href="reportes.php" class="sidebar-link">Reportes</a>
            <a href="perfil.php" class="sidebar-link">Mi perfil</a>
        </nav>

        <a href="../logout.php" class="btn-cerrar-bd">Cerrar sesión</a>
    </aside>

    <div class="contenido-derecho">
        <header class="topbar-bd sticky-top w-100 px-4 py-2 d-flex align-items-center">
            <span class="small fw-semibold">Gestión de lectores</span>
            <span class="small ms-auto text-nowrap">
                <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(strtolower($rol), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
                BiblioDesk &middot; Biblioteca
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-1">
                <h1 class="font-serif-bd mb-0">Gestión de lectores</h1>
                <a href="lector_registrar.php" class="btn btn-guinda fw-semibold px-3 py-2">+ Registrar</a>
            </div>
            <p class="text-muted mb-4">Consulta y organiza los registros de la biblioteca.</p>

            <?php if ($alerta !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> py-2">
                    <?= htmlspecialchars($alerta['texto'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="GET" action="lectores.php" class="bg-crema-bd rounded-3 p-3 p-md-4 mb-4 w-100">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-7 col-lg-8">
                        <label for="buscar" class="form-label small fw-bold">Buscar por nombre, código o datos del registro</label>
                        <input type="text" name="buscar" id="buscar" class="form-control"
                               value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                        <label for="estado" class="form-label small fw-bold">Estado</label>
                        <select name="estado" id="estado" class="form-select">
                            <option value="">Todos</option>
                            <option value="ACTIVO" <?= $estadoValido === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                            <option value="BAJA" <?= $estadoValido === 'BAJA' ? 'selected' : '' ?>>Baja</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-2 col-lg-2 d-grid">
                        <button type="submit" class="btn btn-guinda fw-semibold">Buscar</button>
                    </div>
                </div>
            </form>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <span class="small text-muted">
                        Mostrando <?= count($lectores) ?> de <?= $totalRegistros ?> lector<?= $totalRegistros === 1 ? '' : 'es' ?>
                    </span>
                    <span class="small text-muted">
                        Página <?= $pagina ?> de <?= $totalPaginas ?>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="bg-crema-bd">
                            <tr>
                                <th class="py-3 px-3 border-0">Matrícula</th>
                                <th class="py-3 px-3 border-0">Nombre</th>
                                <th class="py-3 px-3 border-0">Correo</th>
                                <th class="py-3 px-3 border-0">Teléfono</th>
                                <th class="py-3 px-3 border-0">Estado</th>
                                <th class="py-3 px-3 border-0">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($lectores !== []): ?>
                                <?php foreach ($lectores as $lector): ?>
                                    <?php
                                    $nombreCompleto = trim(
                                        (string)$lector['NOMBRE'] . ' ' .
                                        (string)$lector['APELLIDOP'] . ' ' .
                                        (string)($lector['APELLIDOM'] ?? '')
                                    );
                                    ?>
                                    <tr>
                                        <td class="py-3 px-3"><?= htmlspecialchars((string)$lector['MATRICULA_USUARIO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-3 px-3"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-3 px-3"><?= htmlspecialchars((string)$lector['CORREO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-3 px-3"><?= htmlspecialchars((string)($lector['TELEFONO'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-3 px-3"><?= htmlspecialchars(ucfirst(strtolower((string)$lector['ESTADO'])), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="py-3 px-3 text-nowrap">
                                            <a href="lector_registrar.php?id=<?= (int)$lector['ID_USUARIO'] ?>"
                                               class="text-decoration-none text-dark">Ver / editar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <?= $hayFiltro
                                            ? 'No se encontraron lectores que coincidan con el filtro.'
                                            : 'No hay lectores registrados todavía.' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav aria-label="Paginación de lectores" class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small text-muted">
                            Página <?= $pagina ?> de <?= $totalPaginas ?>
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($pagina > 1): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLectores($pagina - 1, $buscar, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn-crema-pag">Anterior</a>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLectores($p, $buscar, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
                                   class="<?= $p === $pagina ? 'btn-guinda-pag' : 'btn-crema-pag' ?>">
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($pagina < $totalPaginas): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacionLectores($pagina + 1, $buscar, $estadoValido), ENT_QUOTES, 'UTF-8') ?>"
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