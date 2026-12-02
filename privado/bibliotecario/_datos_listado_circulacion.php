<?php
require_once __DIR__ . '/_circulacion.php';
bd_vencer_reservas($conexion);

$pagina = 'solicitudes.php';
$titulo = 'Solicitudes, préstamos y devoluciones';
$descripcion = 'Revisa las solicitudes, confirma la entrega y registra la devolución del ejemplar.';
$vista = ($vistaInicial ?? bd_texto($_GET, 'vista')) === 'prestamos' ? 'prestamos' : 'solicitudes';
$buscar = bd_texto($_GET, 'buscar');
$periodos = ['todos' => 'Cualquier fecha', '7' => 'Últimos 7 días', '30' => 'Últimos 30 días', 'rango' => 'Rango personalizado'];
$periodo = bd_texto($_GET, 'periodo');
$periodo = isset($periodos[$periodo]) ? $periodo : 'todos';
$desde = bd_texto($_GET, 'desde');
$hasta = bd_texto($_GET, 'hasta');
$error = '';
if ($periodo === '7' || $periodo === '30') {
    $hoy = new DateTimeImmutable(bd_fila($conexion, "SELECT CURDATE() AS HOY")['HOY']);
    $hasta = $hoy->format('Y-m-d');
    $desde = $hoy->modify('-' . ((int) $periodo - 1) . ' days')->format('Y-m-d');
} elseif ($periodo === 'todos') {
    $desde = $hasta = '';
}
if ($periodo !== 'todos' && (!bd_fecha_valida($desde) || !bd_fecha_valida($hasta) || $desde > $hasta)) {
    $error = 'Especifica un rango válido de fechas.';
}

if ($vista === 'prestamos') {
    require __DIR__ . '/_datos_prestamos.php';
    $filtros = ['todos' => 'Todos', 'abiertos' => 'Por devolver', 'curso' => 'En curso', 'atrasados' => 'Atrasados', 'devueltos' => 'Devueltos'];
    $rutaDetalle = 'prestamo_detalle.php';
    $rutaAccion = 'prestamo_registrar.php';
    $textoAccion = '+ Préstamo de mostrador';
    $fecha = 'p.FECHA_INICIO';
    $orden = 'p.ID_PRESTAMO';
    $coincidencia = 'p.FOLIO_PRESTAMO LIKE ? OR s.FOLIO_SOLICITUD LIKE ? OR u.MATRICULA_USUARIO LIKE ? OR l.TITULO LIKE ?';
    $str = $strPrestamos;
} else {
    $filtros = ['todas' => 'Todas', 'revision' => 'En revisión', 'recoger' => 'Listas para recoger', 'finalizadas' => 'Finalizadas'];
    $condicionesEstado = [
        'todas' => '',
        'revision' => " AND s.ESTADO = 'PENDIENTE'",
        'recoger' => " AND s.ESTADO = 'APROBADA'",
        'finalizadas' => " AND s.ESTADO IN ('ATENDIDA', 'RECHAZADA', 'CANCELADA', 'VENCIDA')",
    ];
    $estadoEtiquetas = bd_estados_solicitud();
    $columnas = [
        'FOLIO' => 'Folio', 'LECTOR' => 'Lector / matrícula', 'LIBRO' => 'Libro / ejemplar',
        'FECHA' => 'Fecha de solicitud', 'LIMITE' => 'Límite de recogida', 'ESTADO' => 'Estado',
    ];
    $rutaDetalle = 'solicitud_detalle.php';
    $fecha = 's.FECHA_SOLICITUD';
    $orden = 's.ID_SOLICITUD';
    $coincidencia = 's.FOLIO_SOLICITUD LIKE ? OR u.MATRICULA_USUARIO LIKE ? OR l.TITULO LIKE ?';
    $str = "SELECT s.ID_SOLICITUD AS ID, s.FOLIO_SOLICITUD AS FOLIO, s.ESTADO,
                   CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
                   CONCAT_WS(' · ', l.TITULO, e.CODIGO_EJEMPLAR) AS LIBRO,
                   s.FECHA_SOLICITUD AS FECHA, s.FECHA_LIMITE_RECOGIDA AS LIMITE
            FROM SOLICITUD_PRESTAMO s
            JOIN USUARIO u ON u.ID_USUARIO = s.ID_USUARIO
            JOIN LIBRO l ON l.ID_LIBRO = s.ID_LIBRO
            LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = s.ID_EJEMPLAR
            WHERE 1=1";
}
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : array_key_first($filtros);
$parametrosFiltro = ['buscar' => $buscar, 'periodo' => $periodo, 'desde' => $desde, 'hasta' => $hasta];

if ($error === '') {
    $str .= $condicionesEstado[$estado];
    $tipos = '';
    $parametros = [];
    if ($buscar !== '') {
        $str .= " AND ($coincidencia)";
        $cantidad = substr_count($coincidencia, '?');
        $tipos = str_repeat('s', $cantidad);
        $parametros = array_fill(0, $cantidad, '%' . $buscar . '%');
    }
    if ($periodo !== 'todos') {
        $str .= " AND $fecha >= ? AND $fecha < DATE_ADD(?, INTERVAL 1 DAY)";
        $tipos .= 'ss';
        array_push($parametros, $desde, $hasta);
    }
    $str .= " ORDER BY $fecha DESC, $orden DESC";
    $resultado = bd_consulta($conexion, $str, $tipos, ...$parametros);
}
