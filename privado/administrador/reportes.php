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
$paginaActual = 'reportes';

$desde = trim((string)($_GET['desde'] ?? '2026-11-01'));
$hasta = trim((string)($_GET['hasta'] ?? '2026-11-19'));
$estadoFiltro = strtoupper(trim((string)($_GET['estado'] ?? '')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
    $desde = '2026-11-01';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    $hasta = '2026-11-19';
}

$mensajeError = '';
$prestamos = [];

$sql = "SELECT
            p.ID_PRESTAMO,
            COALESCE(p.FOLIO_PRESTAMO, CONCAT('PRE', LPAD(p.ID_PRESTAMO, 4, '0'))) AS FOLIO,
            TRIM(CONCAT(COALESCE(u.NOMBRE, ''), ' ', COALESCE(u.APELLIDOP, ''), ' ', COALESCE(u.APELLIDOM, ''))) AS LECTOR_NOMBRE,
            COALESCE(u.MATRICULA_USUARIO, '') AS LECTOR_MATRICULA,
            COALESCE(l.TITULO, '') AS TITULO_LIBRO,
            COALESCE(ej.CODIGO_EJEMPLAR, '') AS CODIGO_EJEMPLAR,
            COALESCE(p.FECHA_INICIO, '') AS FECHA_ENTREGA,
            COALESCE(p.FECHA_LIMITE_DEVOLUCION, '') AS FECHA_LIMITE,
            COALESCE(p.FECHA_DEVOLUCION_REAL, '') AS FECHA_DEVOLUCION
        FROM prestamo p
        LEFT JOIN usuario u ON p.ID_USUARIO = u.ID_USUARIO
        LEFT JOIN ejemplar ej ON p.ID_EJEMPLAR = ej.ID_EJEMPLAR
        LEFT JOIN libro l ON ej.ID_LIBRO = l.ID_LIBRO
        WHERE DATE(p.FECHA_INICIO) BETWEEN ? AND ?
        ORDER BY p.ID_PRESTAMO ASC";

try {
    $stmt = mysqli_prepare($conexion, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $desde, $hasta);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $ahora = date('Y-m-d H:i:s');
            while ($fila = mysqli_fetch_assoc($res)) {
                $devolucion = trim((string)($fila['FECHA_DEVOLUCION'] ?? ''));
                $limite = trim((string)($fila['FECHA_LIMITE'] ?? ''));

                if ($devolucion !== '') {
                    $estadoEtiqueta = 'Devuelto';
                    $estadoClave = 'DEVUELTO';
                } elseif ($limite !== '' && $limite < $ahora) {
                    $estadoEtiqueta = 'Vencido';
                    $estadoClave = 'VENCIDO';
                } else {
                    $estadoEtiqueta = 'En curso';
                    $estadoClave = 'EN_CURSO';
                }

                $fila['ESTADO_ETIQUETA'] = $estadoEtiqueta;
                $fila['ESTADO_CLAVE'] = $estadoClave;
                $prestamos[] = $fila;
            }
            mysqli_free_result($res);
        }
        mysqli_stmt_close($stmt);
    } else {
        $mensajeError = 'No se pudo consultar el reporte de préstamos.';
    }
} catch (mysqli_sql_exception $e) {
    $mensajeError = 'Revisa las tablas prestamo / usuario / ejemplar / libro: ' . $e->getMessage();
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reporte_prestamos_' . $desde . '_' . $hasta . '.csv"');
    $salida = fopen('php://output', 'w');
    fprintf($salida, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($salida, ['Folio', 'Lector', 'Matrícula', 'Libro', 'Ejemplar', 'Entrega', 'Límite', 'Estado']);
    foreach ($prestamos as $row) {
        if ($estadoFiltro !== '' && $estadoFiltro !== 'TODOS' && $row['ESTADO_CLAVE'] !== $estadoFiltro) {
            continue;
        }
        fputcsv($salida, [
            $row['FOLIO'],
            $row['LECTOR_NOMBRE'],
            $row['LECTOR_MATRICULA'],
            $row['TITULO_LIBRO'],
            $row['CODIGO_EJEMPLAR'],
            $row['FECHA_ENTREGA'],
            $row['FECHA_LIMITE'],
            $row['ESTADO_ETIQUETA'],
        ]);
    }
    fclose($salida);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - BiblioDesk</title>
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
            margin-bottom: 1.4rem;
        }
        .filter-card {
            background-color: #f3e8cf;
            border-radius: 8px;
            padding: 1.15rem 1.35rem;
            margin-bottom: 1.15rem;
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
            font-size: 0.88rem;
            color: #2c241e;
            width: 100%;
        }
        .btn-vino {
            background-color: #721712;
            color: #ffffff;
            border: none;
            padding: 0.5rem 1.05rem;
            border-radius: 6px;
            font-size: 0.86rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-vino:hover {
            background-color: #56100c;
            color: #ffffff;
        }
        .btn-exportar {
            background-color: #efe4c8;
            color: #2c241e;
            border: none;
            padding: 0.5rem 1.05rem;
            border-radius: 6px;
            font-size: 0.86rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-exportar:hover {
            background-color: #e4d4ad;
            color: #2c241e;
        }
        .count-text {
            font-size: 0.88rem;
            color: #5c4d40;
            margin-bottom: 0.9rem;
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
            font-size: 0.86rem;
            color: #2c241e;
            border-bottom: 1px solid #f2eadb;
            vertical-align: top;
        }
        .table-bd tbody tr:last-child td {
            border-bottom: none;
        }
        .lector-sub {
            display: block;
            color: #7c6d5e;
            font-size: 0.8rem;
            margin-top: 0.1rem;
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
            <span>Reportes</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Reportes</h1>
            <p class="subtitle-bd">Consulta préstamos por fecha de entrega y exporta el resultado.</p>

            <?php if ($mensajeError !== ''): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="GET" action="reportes.php" id="formReportes" class="filter-card">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="desde" class="filter-label">Desde *</label>
                        <input type="date" id="desde" name="desde" class="filter-input" value="<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="hasta" class="filter-label">Hasta *</label>
                        <input type="date" id="hasta" name="hasta" class="filter-input" value="<?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label for="estado" class="filter-label">Estado</label>
                        <select id="estado" name="estado" class="filter-select">
                            <option value="" <?= $estadoFiltro === '' ? 'selected' : '' ?>>Todos</option>
                            <option value="EN_CURSO" <?= $estadoFiltro === 'EN_CURSO' ? 'selected' : '' ?>>En curso</option>
                            <option value="DEVUELTO" <?= $estadoFiltro === 'DEVUELTO' ? 'selected' : '' ?>>Devuelto</option>
                            <option value="VENCIDO" <?= $estadoFiltro === 'VENCIDO' ? 'selected' : '' ?>>Vencido</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-vino w-100">Consultar</button>
                    </div>
                    <div class="col-md-2">
                        <a href="reportes.php?desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&estado=<?= urlencode($estadoFiltro) ?>&export=csv" class="btn-exportar w-100">Exportar CSV</a>
                    </div>
                </div>
            </form>

            <div class="count-text" id="contadorRegistros">
                <?= count($prestamos) ?> registros en el periodo seleccionado.
            </div>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-bd" id="tablaReportes">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Lector</th>
                                <th>Libro / ejemplar</th>
                                <th>Entrega</th>
                                <th>Límite</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($prestamos)): ?>
                                <tr id="filaVaciaServidor">
                                    <td colspan="6" class="text-center text-muted py-4">No hay préstamos en el rango de fechas seleccionado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($prestamos as $p): ?>
                                    <?php
                                    $libroEjemplar = trim(($p['TITULO_LIBRO'] ?? '') . (!empty($p['CODIGO_EJEMPLAR']) ? ' · ' . $p['CODIGO_EJEMPLAR'] : ''));
                                    ?>
                                    <tr class="fila-reporte" data-estado="<?= htmlspecialchars($p['ESTADO_CLAVE'], ENT_QUOTES, 'UTF-8') ?>">
                                        <td><?= htmlspecialchars($p['FOLIO'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= htmlspecialchars(trim($p['LECTOR_NOMBRE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (!empty($p['LECTOR_MATRICULA'])): ?>
                                                <span class="lector-sub">· <?= htmlspecialchars($p['LECTOR_MATRICULA'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($libroEjemplar, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($p['FECHA_ENTREGA'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($p['FECHA_LIMITE'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($p['ESTADO_ETIQUETA'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr id="filaSinEstado" style="display: none;">
                                <td colspan="6" class="text-center text-muted py-4">No hay registros para el estado seleccionado.</td>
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
    const selectEstado = document.getElementById('estado');
    const filas = Array.from(document.querySelectorAll('#tablaReportes tbody tr.fila-reporte'));
    const filaSinEstado = document.getElementById('filaSinEstado');
    const contador = document.getElementById('contadorRegistros');

    function filtrarEstado() {
        if (!filas.length) return;
        const estado = String(selectEstado ? selectEstado.value : '').toUpperCase().trim();
        let visibles = 0;

        filas.forEach(function (fila) {
            const estadoFila = String(fila.getAttribute('data-estado') || '').toUpperCase().trim();
            if (estado === '' || estadoFila === estado) {
                fila.style.removeProperty('display');
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        if (filaSinEstado) {
            filaSinEstado.style.display = (visibles === 0) ? 'table-row' : 'none';
        }
        if (contador) {
            contador.textContent = visibles + ' registros en el periodo seleccionado.';
        }
    }

    if (selectEstado) {
        selectEstado.addEventListener('change', filtrarEstado);
    }
    filtrarEstado();
});
</script>
</body>
</html>