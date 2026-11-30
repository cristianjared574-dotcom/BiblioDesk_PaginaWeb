<?php

function inicio_e(string|int|null $valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inicio_listar_libros(mysqli $conexion, array $titulos = [], ?int $id = null): array {
    $str = "SELECT l.ID_LIBRO, l.TITULO, l.DESCRIPCION, l.RUTA_PORTADA,
                   (SELECT GROUP_CONCAT(a.NOMBRE_COMPLETO ORDER BY a.NOMBRE_COMPLETO SEPARATOR ', ')
                    FROM LIBRO_AUTOR la
                    JOIN AUTOR a ON a.ID_AUTOR = la.ID_AUTOR
                    WHERE la.ID_LIBRO = l.ID_LIBRO) AS AUTORES,
                   (SELECT COUNT(*) FROM EJEMPLAR e
                    WHERE e.ID_LIBRO = l.ID_LIBRO AND e.DISPONIBILIDAD = 'DISPONIBLE') AS DISPONIBLES
            FROM LIBRO l
            WHERE l.ESTADO = 'ACTIVO'";

    $tipos = '';
    $parametros = [];
    if ($id !== null) {
        $str .= ' AND l.ID_LIBRO = ?';
        $tipos = 'i';
        $parametros = [$id];
    } elseif ($titulos !== []) {
        $str .= ' AND l.TITULO IN (' . implode(', ', array_fill(0, count($titulos), '?')) . ')';
        $tipos = str_repeat('s', count($titulos));
        $parametros = $titulos;
    }
    $str .= ' ORDER BY l.TITULO, l.ID_LIBRO';

    $sentencia = mysqli_prepare($conexion, $str);
    try {
        if ($tipos !== '') {
            mysqli_stmt_bind_param($sentencia, $tipos, ...$parametros);
        }
        mysqli_stmt_execute($sentencia);
        $resultado = mysqli_stmt_get_result($sentencia);
        return mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    } finally {
        mysqli_stmt_close($sentencia);
    }
}

function inicio_portada_catalogo(?string $ruta): ?string {
    if ($ruta === null || !preg_match('~^(?:uploads/(?:galeria/)?)?[\p{L}\p{N}_. -]+\.(?:jpe?g|png|webp|avif)$~iuD', $ruta)) {
        return null;
    }
    $archivo = basename($ruta);
    $carpeta = str_starts_with($ruta, 'uploads/') && !str_starts_with($ruta, 'uploads/galeria/')
        ? 'uploads/' : 'uploads/galeria/';
    return is_file(__DIR__ . '/../' . $carpeta . $archivo) ? '../' . $carpeta . rawurlencode($archivo) : null;
}

function inicio_disponibilidad(?int $disponibles): string {
    return match ($disponibles) {
        null => 'Disponibilidad por confirmar',
        0 => 'Sin ejemplares disponibles',
        1 => '1 ejemplar disponible',
        default => $disponibles . ' ejemplares disponibles',
    };
}

$destacados = [
    'el-codigo-da-vinci' => [
        'titulo' => 'El código Da Vinci',
        'autor' => 'Dan Brown',
        'portada' => '../uploads/galeria/el_codigo_da_vinci.jpg',
    ],
    'pinocho' => [
        'titulo' => 'Las aventuras de Pinocho',
        'autor' => 'Carlo Collodi',
        'portada' => '../uploads/galeria/las_aventuras_de_pinocho.jpg',
    ],
    'romeo-y-julieta' => [
        'titulo' => 'Romeo y Julieta',
        'autor' => 'William Shakespeare',
        'portada' => '../uploads/galeria/romeo_y_julieta.jpg',
    ],
];

$verCatalogo = ($_GET['catalogo'] ?? '') === '1';
$verLibro = isset($_GET['libro']);
$claveLibro = is_string($_GET['libro'] ?? null) ? $_GET['libro'] : '';
$idLibro = filter_var($claveLibro, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sinBase = !extension_loaded('mysqli');
$filas = [];

if (!$sinBase) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/../config/conexion.php';

        if ($verLibro) {
            if ($idLibro !== false) {
                $filas = inicio_listar_libros($conexion, [], $idLibro);
            } elseif (isset($destacados[$claveLibro])) {
                $filas = inicio_listar_libros($conexion, [$destacados[$claveLibro]['titulo']]);
            }
        } else {
            $titulos = $verCatalogo ? [] : array_column($destacados, 'titulo');
            $filas = inicio_listar_libros($conexion, $titulos);
        }
    } catch (mysqli_sql_exception $excepcion) {
        error_log('Inicio BiblioDesk: ' . $excepcion->getMessage());
        $sinBase = true;
    }
}

$catalogo = [];
foreach ($destacados as $clave => &$destacado) {
    $destacado['url'] = 'index.php?libro=' . rawurlencode($clave);
    $destacado['disponibles'] = null;
    $destacado['descripcion'] = null;
}
unset($destacado);

foreach ($filas as $fila) {
    $libro = [
        'titulo' => $fila['TITULO'],
        'autor' => $fila['AUTORES'] ?: 'Autor sin registrar',
        'portada' => inicio_portada_catalogo($fila['RUTA_PORTADA']),
        'disponibles' => (int) $fila['DISPONIBLES'],
        'descripcion' => $fila['DESCRIPCION'],
        'url' => 'index.php?libro=' . (int) $fila['ID_LIBRO'],
    ];
    foreach ($destacados as &$destacado) {
        if (strcasecmp($libro['titulo'], $destacado['titulo']) === 0) {
            $libro['portada'] = $destacado['portada'];
            if ($destacado['disponibles'] === null) {
                $destacado['disponibles'] = $libro['disponibles'];
                $destacado['descripcion'] = $libro['descripcion'];
            }
            break;
        }
    }
    unset($destacado);
    $catalogo[] = $libro;
}

$libroDetalle = $idLibro !== false ? ($catalogo[0] ?? null) : ($destacados[$claveLibro] ?? null);
if ($verLibro && !$libroDetalle) {
    http_response_code($sinBase && $idLibro !== false ? 503 : 404);
}
$tarjetas = $verCatalogo && !$sinBase ? $catalogo : $destacados;
