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
$paginaActual = 'ejemplares_supervision';

$mensajeError = '';
$ejemplares = [];

$sql = "SELECT
            e.ID_EJEMPLAR,
            e.CODIGO_EJEMPLAR,
            e.ID_LIBRO,
            COALESCE(l.TITULO, '') AS TITULO_LIBRO,
            COALESCE(e.LOCALIZACION, '') AS LOCALIZACION,
            COALESCE(e.ESTADO_FISICO, '') AS ESTADO_FISICO,
            COALESCE(e.DISPONIBILIDAD, '') AS DISPONIBILIDAD
        FROM ejemplar e
        LEFT JOIN libro l ON e.ID_LIBRO = l.ID_LIBRO
        ORDER BY e.ID_EJEMPLAR ASC";

try {
    $stmt = mysqli_prepare($conexion, $sql);
    if ($stmt) {
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($fila = mysqli_fetch_assoc($res)) {
                $ejemplares[] = $fila;
            }
            mysqli_free_result($res);
        }
        mysqli_stmt_close($stmt);
    } else {
        $mensajeError = 'No se pudo consultar el listado de ejemplares.';
    }
} catch (mysqli_sql_exception $e) {
    $mensajeError = 'Revisa las tablas ejemplar / libro: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ejemplares · supervisión - BiblioDesk</title>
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
            margin-bottom: 1.5rem;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.5rem 1.15rem;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 500;
        }
        .btn-vino:hover {
            background-color: #56100c;
            color: #ffffff;
        }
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
        .link-detalle {
            color: #2c241e;
            text-decoration: none;
            font-size: 0.86rem;
        }
        .link-detalle:hover {
            color: #721712;
            text-decoration: underline;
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
            <span>Gestión de ejemplares</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Gestión de ejemplares</h1>
            <p class="subtitle-bd">Cada copia física tiene su propia ubicación y condición.</p>

            <?php if ($mensajeError !== ''): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="GET" action="ejemplares_supervision.php" id="formFiltros" class="filter-card">
                <div class="row g-3 align-items-end">
                    <div class="col-md-7">
                        <label for="buscar" class="filter-label">Buscar por nombre, código o datos del registro</label>
                        <input
                            type="text"
                            id="buscar"
                            name="buscar"
                            class="filter-input"
                            placeholder="Ej. EJE260001, libro, ubicación o estado..."
                            autocomplete="off"
                        >
                    </div>
                    <div class="col-md-3">
                        <label for="estado" class="filter-label">Estado</label>
                        <select id="estado" name="estado" class="filter-select">
                            <option value="">Todos</option>
                            <option value="DISPONIBLE">Disponible</option>
                            <option value="PRESTADO">Prestado</option>
                            <option value="RESERVADO">Reservado</option>
                            <option value="MANTENIMIENTO">Mantenimiento</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-vino w-100">Buscar</button>
                    </div>
                </div>
            </form>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-bd" id="tablaEjemplares">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Libro</th>
                                <th>Ubicación</th>
                                <th>Estado físico</th>
                                <th>Disponibilidad</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ejemplares)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No hay ejemplares registrados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ejemplares as $eje): ?>
                                    <?php
                                    $dispRaw = strtoupper(trim((string)($eje['DISPONIBILIDAD'] ?? '')));
                                    $dispTexto = $dispRaw !== '' ? ucfirst(strtolower($dispRaw)) : '';
                                    $fisicoRaw = trim((string)($eje['ESTADO_FISICO'] ?? ''));
                                    $fisicoTexto = $fisicoRaw !== '' ? ucfirst(strtolower($fisicoRaw)) : '';
                                    ?>
                                    <tr class="fila-ejemplar" data-disponibilidad="<?= htmlspecialchars($dispRaw, ENT_QUOTES, 'UTF-8') ?>">
                                        <td><?= htmlspecialchars($eje['CODIGO_EJEMPLAR'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($eje['TITULO_LIBRO'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($eje['LOCALIZACION'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($fisicoTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($dispTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <a href="detalle_ejemplar.php?id=<?= (int)$eje['ID_EJEMPLAR'] ?>" class="link-detalle">
                                                Ver detalle
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr id="filaSinResultados" style="display: none;">
                                <td colspan="6" class="text-center text-muted py-4">No se encontraron registros con ese criterio.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formFiltros = document.getElementById('formFiltros');
    const inputBuscar = document.getElementById('buscar');
    const selectEstado = document.getElementById('estado');
    const filas = Array.from(document.querySelectorAll('#tablaEjemplares tbody tr.fila-ejemplar'));
    const filaSinResultados = document.getElementById('filaSinResultados');

    function normalizar(texto) {
        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function filtrarEjemplares() {
        if (!filas.length) return;
        const texto = normalizar(inputBuscar ? inputBuscar.value : '');
        const estado = String(selectEstado ? selectEstado.value : '').toUpperCase().trim();
        let visibles = 0;

        filas.forEach(function (fila) {
            const dispFila = String(fila.getAttribute('data-disponibilidad') || '').toUpperCase().trim();
            const celdasTexto = normalizar(
                Array.from(fila.cells || []).slice(0, 5).map(function (td) {
                    return td.textContent;
                }).join(' ')
            );

            const pasaEstado = (estado === '' || dispFila === estado);
            const pasaTexto = (texto === '' || celdasTexto.indexOf(texto) !== -1);

            if (pasaEstado && pasaTexto) {
                fila.style.removeProperty('display');
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        if (filaSinResultados) {
            filaSinResultados.style.display = (visibles === 0) ? 'table-row' : 'none';
        }
    }

    if (inputBuscar) {
        inputBuscar.addEventListener('input', filtrarEjemplares);
        inputBuscar.addEventListener('keyup', filtrarEjemplares);
    }
    if (selectEstado) {
        selectEstado.addEventListener('change', filtrarEjemplares);
    }
    if (formFiltros) {
        formFiltros.addEventListener('submit', function (e) {
            e.preventDefault();
            filtrarEjemplares();
        });
    }
});
</script>
</body>
</html>