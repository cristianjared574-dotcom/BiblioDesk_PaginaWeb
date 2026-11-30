<?php
require __DIR__ . '/_acceso.php';
require_once __DIR__ . '/_circulacion.php';

bd_vencer_reservas($conexion);
$pagina = 'solicitudes.php';
$titulo = 'Solicitudes';
$descripcion = 'Revisa el estado de las solicitudes y los plazos de recogida.';
$rutaDetalle = 'solicitud_detalle.php';
$filtros = ['todas' => 'Todas', 'revision' => 'En revisión', 'recoger' => 'Listas para recoger', 'finalizadas' => 'Finalizadas'];
$condiciones = [
    'todas' => '',
    'revision' => " AND s.ESTADO = 'PENDIENTE'",
    'recoger' => " AND s.ESTADO = 'APROBADA'",
    'finalizadas' => " AND s.ESTADO IN ('ATENDIDA', 'RECHAZADA', 'CANCELADA', 'VENCIDA')",
];
$estadoEtiquetas = [
    'PENDIENTE' => 'En revisión', 'APROBADA' => 'Lista para recoger', 'ATENDIDA' => 'Atendida',
    'RECHAZADA' => 'Rechazada', 'CANCELADA' => 'Cancelada', 'VENCIDA' => 'Vencida',
];
$columnas = [
    'FOLIO' => 'Folio', 'LECTOR' => 'Lector / matrícula', 'LIBRO' => 'Libro / ejemplar',
    'FECHA' => 'Fecha de solicitud', 'LIMITE' => 'Límite de recogida', 'ESTADO' => 'Estado',
];
$buscar = bd_texto($_GET, 'buscar');
$estado = bd_texto($_GET, 'estado');
$estado = isset($filtros[$estado]) ? $estado : 'todas';

$str = "SELECT s.ID_SOLICITUD AS ID, s.FOLIO_SOLICITUD AS FOLIO, s.ESTADO,
               CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
               CONCAT_WS(' · ', l.TITULO, e.CODIGO_EJEMPLAR) AS LIBRO,
               s.FECHA_SOLICITUD AS FECHA, s.FECHA_LIMITE_RECOGIDA AS LIMITE
        FROM SOLICITUD_PRESTAMO s
        INNER JOIN USUARIO u ON u.ID_USUARIO = s.ID_USUARIO
        INNER JOIN LIBRO l ON l.ID_LIBRO = s.ID_LIBRO
        LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = s.ID_EJEMPLAR
        WHERE 1=1" . $condiciones[$estado];
$tipos = '';
$parametros = [];
if ($buscar !== '') {
    $str .= " AND (s.FOLIO_SOLICITUD LIKE ? OR u.MATRICULA_USUARIO LIKE ? OR l.TITULO LIKE ?)";
    $patron = '%' . $buscar . '%';
    $tipos = 'sss';
    $parametros = [$patron, $patron, $patron];
}
$str .= " ORDER BY s.FECHA_SOLICITUD DESC, s.ID_SOLICITUD DESC";
$resultado = bd_consulta($conexion, $str, $tipos, ...$parametros);
require __DIR__ . '/_encabezado.php';
require __DIR__ . '/_filtros_circulacion.php';
require __DIR__ . '/_listado_circulacion.php';
require __DIR__ . '/_pie.php';
