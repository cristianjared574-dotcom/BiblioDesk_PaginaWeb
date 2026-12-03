<?php

const BD_DIAS_PRESTAMO = 14;

function bd_plazos(mysqli $conexion): array {
    $str = "SELECT MAX_PRESTAMOS_SIMULTANEOS, DIAS_RECOGIDA
            FROM CONFIGURACION_PRESTAMO WHERE ID_CONFIGURACION = 1";
    $config = bd_fila($conexion, $str);
    $diasRecogida = max(1, (int) ($config['DIAS_RECOGIDA'] ?? 2));
    $maximo = max(1, (int) ($config['MAX_PRESTAMOS_SIMULTANEOS'] ?? 3));
    $str = "SELECT CURDATE() AS HOY, NOW() AS AHORA,
                   DATE(DATE_ADD(CURDATE(), INTERVAL ? DAY)) AS DEVOLUCION,
                   DATE(DATE_ADD(CURDATE(), INTERVAL ? DAY)) AS RECOGIDA";
    return bd_fila($conexion, $str, 'ii', BD_DIAS_PRESTAMO, $diasRecogida) + ['MAXIMO' => $maximo];
}

function bd_vencer_reservas(mysqli $conexion): void {
    // Una sentencia InnoDB actualiza la solicitud y libera su ejemplar juntos.
    $str = "UPDATE SOLICITUD_PRESTAMO s
            LEFT JOIN EJEMPLAR e ON e.ID_EJEMPLAR = s.ID_EJEMPLAR AND e.DISPONIBILIDAD = 'RESERVADO'
            SET s.ESTADO = 'VENCIDA', s.FECHA_CIERRE = NOW(), e.DISPONIBILIDAD = 'DISPONIBLE'
            WHERE s.ESTADO = 'APROBADA' AND s.FECHA_LIMITE_RECOGIDA < NOW()";
    bd_consulta($conexion, $str);
}

function bd_ejemplar_disponible(mysqli $conexion, int $idEjemplar): ?array {
    $str = "SELECT ID_LIBRO, ESTADO_FISICO FROM EJEMPLAR
            WHERE ID_EJEMPLAR = ? AND DISPONIBILIDAD = 'DISPONIBLE' FOR UPDATE";
    return bd_fila($conexion, $str, 'i', $idEjemplar);
}

function bd_registrar_entrega(mysqli $conexion, int $idUsuario, int $idEjemplar, int $idEmpleado,
                             string $observaciones, ?int $idSolicitud = null, ?string $fechaPrestamo = null): int {
    // Quien llama abre la transacción y bloquea antes la solicitud, si existe.
    $plazos = bd_plazos($conexion);
    $fechaPrestamo ??= $plazos['HOY'];
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fechaPrestamo)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaPrestamo) : false;
    if (!$fecha || $fecha->format('Y-m-d') !== $fechaPrestamo || $fechaPrestamo < '1000-01-01' || $fechaPrestamo > $plazos['HOY']) {
        throw new DomainException('Elige una fecha de préstamo válida, de hoy o anterior.');
    }
    $fechaInicio = $fechaPrestamo === $plazos['HOY'] ? $plazos['AHORA'] : $fechaPrestamo . ' 00:00:00';
    $limite = $fecha->modify('+' . BD_DIAS_PRESTAMO . ' days')->format('Y-m-d') . ' 23:59:59';

    $str = "SELECT ESTADO FROM USUARIO WHERE ID_USUARIO = ? FOR UPDATE";
    $lector = bd_fila($conexion, $str, 'i', $idUsuario);
    if (!$lector || $lector['ESTADO'] !== 'ACTIVO') {
        throw new DomainException('Selecciona un lector activo.');
    }
    $str = "SELECT COUNT(*) AS TOTAL FROM PRESTAMO WHERE ID_USUARIO = ? AND FECHA_DEVOLUCION_REAL IS NULL";
    if ((int) bd_fila($conexion, $str, 'i', $idUsuario)['TOTAL'] >= $plazos['MAXIMO']) {
        throw new DomainException('El lector ya alcanzó el máximo de préstamos simultáneos.');
    }

    $estadoRequerido = $idSolicitud === null ? 'DISPONIBLE' : 'RESERVADO';
    $str = "SELECT e.ESTADO_FISICO, l.ESTADO AS ESTADO_LIBRO
            FROM EJEMPLAR e INNER JOIN LIBRO l ON l.ID_LIBRO = e.ID_LIBRO
            WHERE e.ID_EJEMPLAR = ? AND e.DISPONIBILIDAD = ? FOR UPDATE";
    $ejemplar = bd_fila($conexion, $str, 'is', $idEjemplar, $estadoRequerido);
    if (!$ejemplar || $ejemplar['ESTADO_LIBRO'] !== 'ACTIVO') {
        throw new DomainException('El ejemplar ya no está disponible para esta entrega.');
    }
    if ($fechaPrestamo < $plazos['HOY']) {
        $str = "SELECT ID_PRESTAMO FROM PRESTAMO
                WHERE ID_EJEMPLAR = ? AND (FECHA_DEVOLUCION_REAL IS NULL OR FECHA_DEVOLUCION_REAL > ?)
                LIMIT 1";
        if (bd_fila($conexion, $str, 'is', $idEjemplar, $fechaInicio)) {
            throw new DomainException('La fecha se cruza con otro préstamo de este ejemplar.');
        }
    }
    if (bd_longitud($observaciones) > 500) {
        throw new DomainException('Las observaciones admiten hasta 500 caracteres.');
    }

    $folio = 'PRE-' . strtoupper(bin2hex(random_bytes(8)));
    $str = "INSERT INTO PRESTAMO (FOLIO_PRESTAMO, ID_SOLICITUD, ID_USUARIO, ID_EJEMPLAR,
                ID_EMPLEADO_ENTREGA, FECHA_INICIO, FECHA_LIMITE_DEVOLUCION, ESTADO_FISICO_ENTREGA, OBSERVACIONES_ENTREGA)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''))";
    bd_consulta($conexion, $str, 'siiiissss', $folio, $idSolicitud, $idUsuario,
        $idEjemplar, $idEmpleado, $fechaInicio, $limite, $ejemplar['ESTADO_FISICO'], $observaciones);
    $idPrestamo = mysqli_insert_id($conexion);

    $str = "UPDATE EJEMPLAR SET DISPONIBILIDAD = 'PRESTADO' WHERE ID_EJEMPLAR = ?";
    bd_consulta($conexion, $str, 'i', $idEjemplar);
    if ($idSolicitud !== null) {
        $str = "UPDATE SOLICITUD_PRESTAMO SET ESTADO = 'ATENDIDA', FECHA_CIERRE = NOW()
                WHERE ID_SOLICITUD = ?";
        bd_consulta($conexion, $str, 'i', $idSolicitud);
    }

    return (int) $idPrestamo;
}
