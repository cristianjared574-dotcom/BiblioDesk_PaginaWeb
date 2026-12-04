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

function admin_e(string|int|null $valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_texto(array $fuente, string $clave): string {
    return isset($fuente[$clave]) ? trim((string) $fuente[$clave]) : '';
}

$nombreUsuario = (string)($_SESSION['admin_nombre'] ?? 'Administrador');
$rolEtiqueta = strtolower((string)($_SESSION['rol'] ?? 'administrador'));
$paginaActual = 'reportes';

$tiposReporte = [
    'prestamos' => 'Préstamos',
    'entregados' => 'Entregados',
    'devoluciones' => 'Devoluciones',
];
$tipo = admin_texto($_GET, 'tipo');
$tipo = isset($tiposReporte[$tipo]) ? $tipo : 'prestamos';

$sqlRango = "SELECT
                COALESCE(DATE(MIN(FECHA_INICIO)), DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS INICIO_BD,
                COALESCE(GREATEST(CURDATE(), DATE(MAX(FECHA_INICIO))), CURDATE()) AS FIN_BD
             FROM PRESTAMO";
$resFechas = mysqli_query($conexion, $sqlRango);
$filaFechas = $resFechas ? mysqli_fetch_assoc($resFechas) : null;
if ($resFechas) {
    mysqli_free_result($resFechas);
}
$inicioMesDefecto = $filaFechas['INICIO_BD'] ?? date('Y-m-01');
$hoyDefecto = $filaFechas['FIN_BD'] ?? date('Y-m-d');

$desde = isset($_GET['desde']) ? admin_texto($_GET, 'desde') : $inicioMesDefecto;
$hasta = isset($_GET['hasta']) ? admin_texto($_GET, 'hasta') : $hoyDefecto;

$filtros = [
    'todos' => 'Todos',
    'curso' => 'En curso',
    'atrasados' => 'Atrasados',
    'devueltos' => 'Devueltos',
];
$estado = strtolower(admin_texto($_GET, 'estado'));
if ($estado === 'en_curso') {
    $estado = 'curso';
} elseif ($estado === 'vencido') {
    $estado = 'atrasados';
} elseif ($estado === 'devuelto') {
    $estado = 'devueltos';
}
$estado = isset($filtros[$estado]) ? $estado : 'todos';

$condicionesEstado = [
    'todos' => '',
    'curso' => ' AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION >= NOW()',
    'atrasados' => ' AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION < NOW()',
    'devueltos' => ' AND p.FECHA_DEVOLUCION_REAL IS NOT NULL',
];

$columnas = [
    'FOLIO' => 'Folio de préstamo',
    'LECTOR' => 'Lector / matrícula',
    'LIBRO' => 'Libro / ejemplar',
];
$campoFecha = $tipo === 'devoluciones' ? 'p.FECHA_DEVOLUCION_REAL' : 'p.FECHA_INICIO';

$select = "SELECT p.ID_PRESTAMO AS ID,
                 COALESCE(p.FOLIO_PRESTAMO, CONCAT('PRE', LPAD(p.ID_PRESTAMO, 4, '0'))) AS FOLIO,
                 CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
                 CONCAT_WS(' · ', l.TITULO, e.CODIGO_EJEMPLAR) AS LIBRO";

$joins = " FROM PRESTAMO p
           LEFT JOIN USUARIO u ON u.ID_USUARIO = p.ID_USUARIO
           LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = p.ID_EJEMPLAR
           LEFT JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO";

$condicion = '';

if ($tipo === 'entregados') {
    $columnas += [
        'ENTREGA' => 'Fecha de entrega',
        'SOLICITUD' => 'Folio de solicitud',
        'PERSONAL' => 'Quién entregó',
        'ESTADO_FISICO' => 'Estado físico al entregar',
    ];
    $select .= ", p.FECHA_INICIO AS ENTREGA,
                  s.FOLIO_SOLICITUD AS SOLICITUD,
                  CONCAT_WS(' ', em.NOMBRE, em.APELLIDOP, NULLIF(em.APELLIDOM, '')) AS PERSONAL,
                  p.ESTADO_FISICO_ENTREGA AS ESTADO_FISICO";
    $joins .= " LEFT JOIN SOLICITUD_PRESTAMO s ON s.ID_SOLICITUD = p.ID_SOLICITUD
                LEFT JOIN EMPLEADO em ON em.ID_EMPLEADO = p.ID_EMPLEADO_ENTREGA";
} elseif ($tipo === 'devoluciones') {
    $columnas += [
        'ENTREGA' => 'Fecha de entrega',
        'DEVOLUCION' => 'Devolución real',
        'PERSONAL' => 'Quién recibió',
        'ESTADO_FISICO' => 'Estado físico al recibir',
    ];
    $select .= ", p.FECHA_INICIO AS ENTREGA,
                  p.FECHA_DEVOLUCION_REAL AS DEVOLUCION,
                  CONCAT_WS(' ', em.NOMBRE, em.APELLIDOP, NULLIF(em.APELLIDOM, '')) AS PERSONAL,
                  p.ESTADO_FISICO_DEVOLUCION AS ESTADO_FISICO";
    $joins .= " LEFT JOIN EMPLEADO em ON em.ID_EMPLEADO = p.ID_EMPLEADO_RECIBE";
} else {
    $columnas += [
        'ENTREGA' => 'Fecha de préstamo',
        'LIMITE' => 'Fecha límite',
        'ESTADO' => 'Estado',
    ];
    $select .= ", p.FECHA_INICIO AS ENTREGA,
                  p.FECHA_LIMITE_DEVOLUCION AS LIMITE,
                  CASE WHEN p.FECHA_DEVOLUCION_REAL IS NOT NULL THEN 'Devuelto'
                       WHEN p.FECHA_LIMITE_DEVOLUCION < NOW() THEN 'Atrasado'
                       ELSE 'En curso' END AS ESTADO";
    $condicion = $condicionesEstado[$estado];
}

$mensajeError = '';
$registros = [];
$formatoFecha = '/^\d{4}-\d{2}-\d{2}$/D';
$inicio = preg_match($formatoFecha, $desde) ? DateTimeImmutable::createFromFormat('!Y-m-d', $desde) : false;
$fin = preg_match($formatoFecha, $hasta) ? DateTimeImmutable::createFromFormat('!Y-m-d', $hasta) : false;

if (!$inicio || !$fin || $inicio->format('Y-m-d') !== $desde || $fin->format('Y-m-d') !== $hasta || $inicio > $fin) {
    $mensajeError = 'Selecciona un intervalo válido. La fecha inicial debe ser anterior o igual a la final.';
} else {
    $sql = $select . $joins
        . " WHERE $campoFecha >= ? AND $campoFecha < DATE_ADD(?, INTERVAL 1 DAY)"
        . $condicion
        . " ORDER BY $campoFecha DESC, p.ID_PRESTAMO DESC";

    try {
        $stmt = mysqli_prepare($conexion, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $desde, $hasta);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res) {
                while ($fila = mysqli_fetch_assoc($res)) {
                    $registros[] = $fila;
                }
                mysqli_free_result($res);
            }
            mysqli_stmt_close($stmt);
        } else {
            $mensajeError = 'No se pudo consultar el reporte.';
        }
    } catch (mysqli_sql_exception $e) {
        $mensajeError = 'Error al consultar la base de datos: ' . $e->getMessage();
    }

    if ($mensajeError === '' && admin_texto($_GET, 'accion') === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $tipo . '-bibliodesk.csv"');
        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, array_values($columnas), ',', '"', '');
        foreach ($registros as $fila) {
            $valores = [];
            foreach (array_keys($columnas) as $campo) {
                $valor = (string) ($fila[$campo] ?? '');
                $valores[] = preg_match('/^[\s\p{Cc}]*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]|^[\t\r\n]/u', $valor) ? "'" . $valor : $valor;
            }
            fputcsv($salida, $valores, ',', '"', '');
        }
        fclose($salida);
        exit;
    }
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
            <span><?= admin_e($nombreUsuario) ?> · <?= admin_e($rolEtiqueta) ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Reportes</h1>
            <p class="subtitle-bd">Consulta y exporta préstamos, entregas y devoluciones.</p>

            <?php if ($mensajeError !== ''): ?>
                <div class="alert alert-danger py-2"><?= admin_e($mensajeError) ?></div>
            <?php endif; ?>

            <form method="get" action="reportes.php" class="filter-card">
                <div class="row g-3 align-items-end">
                    <div class="col-md">
                        <label class="filter-label" for="tipo">Tipo de reporte</label>
                        <select class="filter-select" id="tipo" name="tipo">
                            <?php foreach ($tiposReporte as $valor => $etiqueta): ?>
                                <option value="<?= admin_e($valor) ?>" <?= $valor === $tipo ? 'selected' : '' ?>><?= admin_e($etiqueta) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md">
                        <label class="filter-label" for="desde">Desde *</label>
                        <input class="filter-input" type="date" id="desde" name="desde" value="<?= admin_e($desde) ?>" required>
                    </div>
                    <div class="col-md">
                        <label class="filter-label" for="hasta">Hasta *</label>
                        <input class="filter-input" type="date" id="hasta" name="hasta" value="<?= admin_e($hasta) ?>" required>
                    </div>
                    <div id="filtro-estado" class="col-md<?= $tipo === 'prestamos' ? '' : ' d-none' ?>">
                        <label class="filter-label" for="estado">Estado</label>
                        <select class="filter-select" id="estado" name="estado" <?= $tipo === 'prestamos' ? '' : 'disabled' ?>>
                            <?php foreach ($filtros as $valor => $etiqueta): ?>
                                <option value="<?= admin_e($valor) ?>" <?= $valor === $estado ? 'selected' : '' ?>><?= admin_e($etiqueta) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-auto d-flex flex-wrap gap-2">
                        <button class="btn-vino" type="submit">Consultar</button>
                        <button class="btn-exportar" type="submit" name="accion" value="csv">Exportar CSV</button>
                    </div>
                </div>
            </form>

            <script>
                const tipoReporte = document.getElementById('tipo');
                const filtroEstado = document.getElementById('filtro-estado');
                const estadoReporte = document.getElementById('estado');
                function mostrarEstadoReporte() {
                    const activo = tipoReporte.value === 'prestamos';
                    filtroEstado.classList.toggle('d-none', !activo);
                    estadoReporte.disabled = !activo;
                }
                tipoReporte.addEventListener('change', mostrarEstadoReporte);
                window.addEventListener('pageshow', mostrarEstadoReporte);
            </script>

            <?php if ($mensajeError === ''): ?>
                <div class="count-text"><?= count($registros) ?> registros en el periodo seleccionado.</div>

                <div class="table-card">
                    <div class="table-responsive">
                        <table class="table table-bd">
                            <thead>
                                <tr>
                                    <?php foreach ($columnas as $etiqueta): ?>
                                        <th scope="col"><?= admin_e($etiqueta) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($registros as $fila): ?>
                                    <tr>
                                        <?php foreach (array_keys($columnas) as $campo): ?>
                                            <td><?= admin_e(($fila[$campo] ?? '') !== '' ? $fila[$campo] : '—') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($registros)): ?>
                                    <tr>
                                        <td colspan="<?= count($columnas) ?>" class="text-center text-muted py-4">No se encontraron registros en el periodo seleccionado.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>