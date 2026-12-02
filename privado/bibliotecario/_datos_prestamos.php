<?php
$estadoEtiquetas = ['CURSO' => 'En curso', 'ATRASADO' => 'Atrasado', 'DEVUELTO' => 'Devuelto'];
$columnas = [
    'FOLIO' => 'Préstamo', 'SOLICITUD' => 'Solicitud', 'LECTOR' => 'Lector / matrícula', 'LIBRO' => 'Libro / ejemplar',
    'FECHA' => 'Entrega', 'LIMITE' => 'Fecha límite', 'DEVOLUCION' => 'Devolución', 'ESTADO' => 'Estado',
];
$condicionesEstado = [
    'curso' => " AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION >= NOW()",
    'atrasados' => " AND p.FECHA_DEVOLUCION_REAL IS NULL AND p.FECHA_LIMITE_DEVOLUCION < NOW()",
    'devueltos' => " AND p.FECHA_DEVOLUCION_REAL IS NOT NULL",
    'abiertos' => " AND p.FECHA_DEVOLUCION_REAL IS NULL",
    'todos' => '',
];
$strPrestamos = "SELECT p.ID_PRESTAMO AS ID, p.FOLIO_PRESTAMO AS FOLIO,
                         p.ID_SOLICITUD, COALESCE(s.FOLIO_SOLICITUD, 'Mostrador') AS SOLICITUD,
                         CONCAT_WS(' ', u.NOMBRE, u.APELLIDOP, NULLIF(u.APELLIDOM, ''), '·', u.MATRICULA_USUARIO) AS LECTOR,
                         CONCAT_WS(' · ', l.TITULO, e.CODIGO_EJEMPLAR) AS LIBRO,
                         p.FECHA_INICIO AS FECHA, p.FECHA_LIMITE_DEVOLUCION AS LIMITE,
                         p.FECHA_DEVOLUCION_REAL AS DEVOLUCION,
                         CASE WHEN p.FECHA_DEVOLUCION_REAL IS NOT NULL THEN 'DEVUELTO'
                              WHEN p.FECHA_LIMITE_DEVOLUCION < NOW() THEN 'ATRASADO'
                              ELSE 'CURSO' END AS ESTADO
                  FROM PRESTAMO p JOIN USUARIO u ON u.ID_USUARIO = p.ID_USUARIO
                  JOIN EJEMPLAR e ON e.ID_EJEMPLAR = p.ID_EJEMPLAR
                  JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
                  LEFT JOIN SOLICITUD_PRESTAMO s ON s.ID_SOLICITUD = p.ID_SOLICITUD
                  WHERE 1=1";
