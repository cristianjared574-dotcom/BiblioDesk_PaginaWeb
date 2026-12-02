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
$idAdminActual = (int)$_SESSION['admin_id'];
$paginaActual = 'cuentas_personal';

$mensajeExito = '';
$mensajeError = '';

$mapaMensajes = [
    'registrado'  => 'Cuenta del personal registrada correctamente.',
    'actualizado' => 'Datos de la cuenta actualizados correctamente.',
];
if (isset($_GET['msg']) && isset($mapaMensajes[$_GET['msg']])) {
    $mensajeExito = $mapaMensajes[$_GET['msg']];
}

// Roles disponibles (se completan dinámicamente con los registrados en EMPLEADO)
$rolesOpciones = ['ADMINISTRADOR', 'BIBLIOTECARIO'];
$resRoles = mysqli_query($conexion, "SELECT DISTINCT ROL FROM EMPLEADO WHERE ROL IS NOT NULL AND TRIM(ROL) <> '' ORDER BY ROL ASC");
if ($resRoles) {
    while ($filaRol = mysqli_fetch_assoc($resRoles)) {
        $rolLimpiar = strtoupper(trim((string)($filaRol['ROL'] ?? '')));
        if ($rolLimpiar !== '' && !in_array($rolLimpiar, $rolesOpciones, true)) {
            $rolesOpciones[] = $rolLimpiar;
        }
    }
    mysqli_free_result($resRoles);
}

// Filtros de búsqueda (GET)
$busqueda = trim((string)($_GET['buscar'] ?? ''));
$filtroRol = strtoupper(trim((string)($_GET['rol'] ?? '')));
if (!in_array($filtroRol, $rolesOpciones, true)) {
    $filtroRol = '';
}
$filtroEstado = strtoupper(trim((string)($_GET['estado'] ?? '')));

// Construcción de condiciones compartidas (COUNT y SELECT)
$whereSql = " WHERE 1=1";
$tiposFiltro = "";
$paramsFiltro = [];

if ($busqueda !== '') {
    $whereSql .= " AND (
        MATRICULA_EMPLEADO LIKE ? OR
        NOMBRE LIKE ? OR
        APELLIDOP LIKE ? OR
        APELLIDOM LIKE ? OR
        CORREO LIKE ? OR
        TELEFONO LIKE ? OR
        ROL LIKE ? OR
        ESTADO LIKE ?
    )";
    $like = '%' . $busqueda . '%';
    $tiposFiltro .= "ssssssss";
    array_push($paramsFiltro, $like, $like, $like, $like, $like, $like, $like, $like);
}

if ($filtroRol !== '') {
    $whereSql .= " AND UPPER(TRIM(ROL)) = ?";
    $tiposFiltro .= "s";
    $paramsFiltro[] = $filtroRol;
}

if (in_array($filtroEstado, ['ACTIVO', 'BAJA'], true)) {
    $whereSql .= " AND ESTADO = ?";
    $tiposFiltro .= "s";
    $paramsFiltro[] = $filtroEstado;
}

// Total de registros y paginación
$porPagina = 8;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$totalRegistros = 0;

$sqlCount = "SELECT COUNT(*) AS total FROM EMPLEADO" . $whereSql;
$stmtCount = mysqli_prepare($conexion, $sqlCount);
if ($stmtCount) {
    if ($tiposFiltro !== "") {
        mysqli_stmt_bind_param($stmtCount, $tiposFiltro, ...$paramsFiltro);
    }
    mysqli_stmt_execute($stmtCount);
    $resCount = mysqli_stmt_get_result($stmtCount);
    if ($resCount && ($filaCount = mysqli_fetch_assoc($resCount))) {
        $totalRegistros = (int)($filaCount['total'] ?? 0);
        mysqli_free_result($resCount);
    }
    mysqli_stmt_close($stmtCount);
} else {
    $mensajeError = 'Error al consultar las cuentas del personal.';
}

$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;

// Helper para construir URLs de paginación conservando filtros
function construirUrlPaginacion(int $numPagina, string $busqueda, string $filtroRol, string $filtroEstado): string {
    $params = ['pagina' => $numPagina];
    if ($busqueda !== '') {
        $params['buscar'] = $busqueda;
    }
    if ($filtroRol !== '') {
        $params['rol'] = $filtroRol;
    }
    if ($filtroEstado !== '') {
        $params['estado'] = $filtroEstado;
    }
    return 'cuentas_personal.php?' . http_build_query($params);
}

// Consulta de página actual
$empleados = [];
$sql = "SELECT ID_EMPLEADO, MATRICULA_EMPLEADO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, ROL, ESTADO
        FROM EMPLEADO" . $whereSql . "
        ORDER BY ID_EMPLEADO ASC
        LIMIT ? OFFSET ?";

$tiposSelect = $tiposFiltro . "ii";
$paramsSelect = array_merge($paramsFiltro, [$porPagina, $offset]);

$stmtSelect = mysqli_prepare($conexion, $sql);
if ($stmtSelect) {
    mysqli_stmt_bind_param($stmtSelect, $tiposSelect, ...$paramsSelect);
    mysqli_stmt_execute($stmtSelect);
    $resultado = mysqli_stmt_get_result($stmtSelect);
    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $empleados[] = $fila;
        }
        mysqli_free_result($resultado);
    }
    mysqli_stmt_close($stmtSelect);
} elseif ($mensajeError === '') {
    $mensajeError = 'Error al consultar las cuentas del personal.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuentas del personal - BiblioDesk</title>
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
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.35rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.25rem;
            color: #2c241e;
            margin: 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.5rem;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.52rem 1.15rem;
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
        .btn-crema-pag {
            background-color: #f3e8cf;
            color: #2c241e;
            border: 1px solid #e2d5bc;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema-pag:hover {
            background-color: #e6d7b5;
            color: #2c241e;
        }
        .btn-vino-pag {
            background-color: #721712;
            color: #ffffff;
            border: 1px solid #721712;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-vino-pag:hover {
            background-color: #56100c;
            color: #ffffff;
        }

        /* Bloque de búsqueda */
        .filter-card {
            background-color: #f3e8cf;
            border-radius: 8px;
            padding: 1.15rem 1.35rem;
            margin-bottom: 1.4rem;
        }
        .filter-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #3b281c;
            margin-bottom: 0.35rem;
            display: block;
        }
        .filter-input, .filter-select {
            background-color: #ffffff;
            border: 1px solid #e2d5bc;
            border-radius: 6px;
            padding: 0.45rem 0.75rem;
            font-size: 0.9rem;
            color: #2c241e;
            width: 100%;
        }
        .filter-input::placeholder {
            color: #9c9186;
        }

        /* Contenedor de tabla */
        .table-card {
            background-color: #fdfbf7;
            border: 1px solid #eee5d4;
            border-radius: 8px;
            padding: 1rem 1.25rem;
        }
        .table-bd {
            margin-bottom: 0;
        }
        .table-bd thead th {
            background-color: #f3e8cf;
            color: #8c4a27;
            font-size: 0.82rem;
            font-weight: 600;
            border: none;
            padding: 0.7rem 0.9rem;
        }
        .table-bd thead th:first-child {
            border-top-left-radius: 6px;
            border-bottom-left-radius: 6px;
        }
        .table-bd thead th:last-child {
            border-top-right-radius: 6px;
            border-bottom-right-radius: 6px;
        }
        .table-bd tbody td {
            padding: 0.85rem 0.9rem;
            font-size: 0.88rem;
            color: #2c241e;
            border-bottom: 1px solid #f2eadb;
            vertical-align: middle;
        }
        .table-bd tbody tr:last-child td {
            border-bottom: none;
        }
        .link-editar {
            color: #2c241e;
            text-decoration: none;
            font-size: 0.86rem;
            background: none;
            border: none;
            padding: 0;
            display: inline-block;
        }
        .link-editar:hover {
            color: #721712;
            text-decoration: underline;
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
            <span>Cuentas del personal</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>

            <div class="header-row">
                <h1 class="title-bd">Cuentas del personal</h1>
                <a href="registro_personal.php" class="btn-vino">
                    + Registrar
                </a>
            </div>

            <p class="subtitle-bd">Consulta y organiza los registros de la biblioteca.</p>

            <?php if ($mensajeExito !== ''): ?>
                <div class="alert alert-success py-2"><?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($mensajeError !== ''): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="GET" action="cuentas_personal.php" id="formFiltros" class="filter-card">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="buscar" class="filter-label">Buscar por nombre, código o datos del registro</label>
                        <input
                            type="text"
                            id="buscar"
                            name="buscar"
                            class="filter-input"
                            value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Ej. EMP260001, Mariana, correo o cargo..."
                            autocomplete="off"
                        >
                    </div>
                    <div class="col-md-3">
                        <label for="rol" class="filter-label">Rol</label>
                        <select id="rol" name="rol" class="filter-select">
                            <option value="" <?= $filtroRol === '' ? 'selected' : '' ?>>Todos</option>
                            <?php foreach ($rolesOpciones as $rolOp): ?>
                                <?php $etiquetaRol = ucfirst(mb_strtolower($rolOp, 'UTF-8')); ?>
                                <option value="<?= htmlspecialchars($rolOp, ENT_QUOTES, 'UTF-8') ?>" <?= $filtroRol === $rolOp ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($etiquetaRol, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="estado" class="filter-label">Estado</label>
                        <select id="estado" name="estado" class="filter-select">
                            <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos</option>
                            <option value="ACTIVO" <?= $filtroEstado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                            <option value="BAJA" <?= $filtroEstado === 'BAJA' ? 'selected' : '' ?>>Baja</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-vino w-100">Buscar</button>
                    </div>
                </div>
            </form>

            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <span class="small text-muted">
                        Mostrando <?= count($empleados) ?> de <?= $totalRegistros ?> registro<?= $totalRegistros === 1 ? '' : 's' ?>
                    </span>
                    <span class="small text-muted">
                        Página <?= $pagina ?> de <?= $totalPaginas ?>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bd" id="tablaPersonal">
                        <thead>
                            <tr>
                                <th>Matrícula</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Cargo</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoPersonal">
                            <?php if (empty($empleados)): ?>
                                <tr id="filaVaciaServidor">
                                    <td colspan="6" class="text-center text-muted py-4">No se encontraron registros con ese criterio.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($empleados as $emp): ?>
                                    <?php
                                    $nombreCompleto = trim(
                                        ($emp['NOMBRE'] ?? '') . ' ' .
                                        ($emp['APELLIDOP'] ?? '') . ' ' .
                                        ($emp['APELLIDOM'] ?? '')
                                    );
                                    $rolRaw = strtoupper(trim((string)($emp['ROL'] ?? '')));
                                    $estadoRaw = strtoupper((string)($emp['ESTADO'] ?? 'ACTIVO'));
                                    $estadoTexto = ($estadoRaw === 'ACTIVO') ? 'Activo' : 'Baja';
                                    $textoBusqueda = mb_strtolower(trim(
                                        ($emp['MATRICULA_EMPLEADO'] ?? '') . ' ' .
                                        $nombreCompleto . ' ' .
                                        ($emp['CORREO'] ?? '') . ' ' .
                                        ($emp['TELEFONO'] ?? '') . ' ' .
                                        ($emp['ROL'] ?? '') . ' ' .
                                        $estadoTexto . ' ' .
                                        $estadoRaw
                                    ), 'UTF-8');
                                    ?>
                                    <tr class="fila-empleado"
                                        data-rol="<?= htmlspecialchars($rolRaw, ENT_QUOTES, 'UTF-8') ?>"
                                        data-estado="<?= htmlspecialchars($estadoRaw, ENT_QUOTES, 'UTF-8') ?>"
                                        data-busqueda="<?= htmlspecialchars($textoBusqueda, ENT_QUOTES, 'UTF-8') ?>">
                                        <td><?= htmlspecialchars($emp['MATRICULA_EMPLEADO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($emp['CORREO'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($emp['ROL'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <a href="registro_personal.php?id=<?= (int)$emp['ID_EMPLEADO'] ?>" class="link-editar">
                                                Ver / editar
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr id="filaSinCoincidenciasVivo" style="display: none;">
                                <td colspan="6" class="text-center text-muted py-4">No hay coincidencias con la búsqueda actual.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav aria-label="Paginación de cuentas del personal" class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small text-muted">
                            Página <?= $pagina ?> de <?= $totalPaginas ?>
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($pagina > 1): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacion($pagina - 1, $busqueda, $filtroRol, $filtroEstado), ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn-crema-pag">Anterior</a>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacion($p, $busqueda, $filtroRol, $filtroEstado), ENT_QUOTES, 'UTF-8') ?>"
                                   class="<?= $p === $pagina ? 'btn-vino-pag' : 'btn-crema-pag' ?>">
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($pagina < $totalPaginas): ?>
                                <a href="<?= htmlspecialchars(construirUrlPaginacion($pagina + 1, $busqueda, $filtroRol, $filtroEstado), ENT_QUOTES, 'UTF-8') ?>"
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
<script>
const inputBuscar = document.getElementById('buscar');
const selectRol = document.getElementById('rol');
const selectEstado = document.getElementById('estado');
const filasEmpleados = Array.from(document.querySelectorAll('.fila-empleado'));
const filaSinCoincidencias = document.getElementById('filaSinCoincidenciasVivo');

function normalizar(str) {
    return (str || '')
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

function aplicarFiltros() {
    if (!filasEmpleados.length) return;

    const texto = normalizar(inputBuscar ? inputBuscar.value : '');
    const rol = (selectRol ? selectRol.value : '').toUpperCase().trim();
    const estado = (selectEstado ? selectEstado.value : '').toUpperCase().trim();
    let visibles = 0;

    filasEmpleados.forEach(function (fila) {
        const rolFila = (fila.dataset.rol || '').toUpperCase().trim();
        const estadoFila = (fila.dataset.estado || '').toUpperCase().trim();
        const datosFila = normalizar(fila.dataset.busqueda || fila.textContent);

        const pasaRol = (rol === '' || rolFila === rol);
        const pasaEstado = (estado === '' || estadoFila === estado);
        const pasaTexto = (texto.length === 0 || datosFila.indexOf(texto) !== -1);

        if (pasaRol && pasaEstado && pasaTexto) {
            fila.style.display = '';
            visibles++;
        } else {
            fila.style.display = 'none';
        }
    });

    if (filaSinCoincidencias) {
        filaSinCoincidencias.style.display = (visibles === 0) ? '' : 'none';
    }
}

if (inputBuscar) {
    inputBuscar.addEventListener('input', aplicarFiltros);
    inputBuscar.addEventListener('keyup', aplicarFiltros);
}
if (selectRol) {
    selectRol.addEventListener('change', aplicarFiltros);
}
if (selectEstado) {
    selectEstado.addEventListener('change', aplicarFiltros);
}

aplicarFiltros();
</script>
</body>
</html>