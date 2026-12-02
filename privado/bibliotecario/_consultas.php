<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function bd_consulta(mysqli $conexion, string $str, string $tipos = '', ...$parametros): mysqli_result|bool|int {
    if ($tipos === '') {
        return mysqli_query($conexion, $str);
    }

    $sentencia = mysqli_prepare($conexion, $str);
    try {
        mysqli_stmt_bind_param($sentencia, $tipos, ...$parametros);
        mysqli_stmt_execute($sentencia);
        if (mysqli_stmt_field_count($sentencia) === 0) {
            return mysqli_stmt_affected_rows($sentencia);
        }
        return mysqli_stmt_get_result($sentencia);
    } finally {
        mysqli_stmt_close($sentencia);
    }
}

function bd_fila(mysqli $conexion, string $str, string $tipos = '', ...$parametros): ?array {
    $resultado = bd_consulta($conexion, $str, $tipos, ...$parametros);
    $fila = mysqli_fetch_assoc($resultado);
    mysqli_free_result($resultado);
    return $fila;
}

function bd_e(string|int|null $valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bd_texto(array $datos, string $campo): string {
    return is_string($datos[$campo] ?? null) ? trim($datos[$campo]) : '';
}

function bd_id(array $datos, string $campo): int {
    $valor = $datos[$campo] ?? null;
    return is_scalar($valor) ? (int) filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 0;
}

function bd_longitud(string $valor): int {
    return preg_match_all('/./us', $valor) ?: strlen($valor);
}

function bd_aviso(string $mensaje, string $ruta): never {
    $_SESSION['bd_aviso'] = $mensaje;
    header('Location: ' . $ruta, true, 303);
    exit;
}

function bd_error(mysqli_sql_exception $error): string {
    error_log($error->getMessage());
    return 'No se pudo completar la operación. Inténtalo de nuevo.';
}

function bd_fecha_valida(string $fecha): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)) {
        return false;
    }
    $fechaConvertida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    return $fechaConvertida !== false && $fechaConvertida->format('Y-m-d') === $fecha
        && $fecha >= '1000-01-01' && $fecha < '9999-12-31';
}

function bd_estados_solicitud(): array {
    return [
        'PENDIENTE' => 'En revisión', 'APROBADA' => 'Lista para recoger', 'ATENDIDA' => 'Atendida',
        'RECHAZADA' => 'Rechazada', 'CANCELADA' => 'Cancelada', 'VENCIDA' => 'Vencida',
    ];
}
