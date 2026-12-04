<?php
session_start();

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombreAdmin = trim((string)($_SESSION['nombre'] ?? $_SESSION['usuario'] ?? $_SESSION['admin_nombre'] ?? 'Mariana Hernández'));
$rolAdmin = strtolower(trim((string)($_SESSION['rol'] ?? 'administrador')));
$paginaActual = 'politicas_contenido';

$tabPermitidas = ['preguntas', 'servicios', 'noticias', 'ubicacion', 'legal'];
$tabActiva = strtolower(trim((string)($_GET['tab'] ?? 'servicios')));
if (!in_array($tabActiva, $tabPermitidas, true)) {
    $tabActiva = 'servicios';
}

$errores = [];
$aviso = '';

$categoriasServiciosOpciones = [
    'Catálogo y préstamo',
    'Orientación y acervo',
    'Derechos de los usuarios',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'guardar_pregunta') {
        $tabActiva = 'preguntas';
        $idPregunta = (int)($_POST['id_pregunta'] ?? 0);
        $categoriaFaq = trim((string)($_POST['categoria_faq'] ?? ''));
        $preguntaTxt = trim((string)($_POST['pregunta_faq'] ?? ''));
        $respuestaTxt = trim((string)($_POST['respuesta_faq'] ?? ''));
        $estadoFaq = strtoupper(trim((string)($_POST['estado_faq'] ?? 'ACTIVO')));
        if (!in_array($estadoFaq, ['ACTIVO', 'INACTIVO'], true)) {
            $estadoFaq = 'ACTIVO';
        }

        if ($categoriaFaq === '') {
            $errores[] = 'La categoría de la pregunta es obligatoria.';
        }
        if ($preguntaTxt === '') {
            $errores[] = 'El texto de la pregunta es obligatorio.';
        }
        if ($respuestaTxt === '') {
            $errores[] = 'La respuesta es obligatoria.';
        }

        if (empty($errores)) {
            if ($idPregunta > 0) {
                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE PREGUNTAS
                     SET CATEGORIA = ?, PREGUNTA = ?, RESPUESTA = ?, ESTADO = ?
                     WHERE ID_PREGUNTA = ?"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssssi", $categoriaFaq, $preguntaTxt, $respuestaTxt, $estadoFaq, $idPregunta);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Pregunta frecuente actualizada correctamente.';
                    } else {
                        $errores[] = 'No se pudo actualizar la pregunta frecuente.';
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO PREGUNTAS (CATEGORIA, PREGUNTA, RESPUESTA, ORDEN, ESTADO)
                     VALUES (?, ?, ?, 1, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssss", $categoriaFaq, $preguntaTxt, $respuestaTxt, $estadoFaq);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Pregunta frecuente registrada correctamente.';
                    } else {
                        $errores[] = 'No se pudo registrar la pregunta frecuente.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    if ($accion === 'guardar_servicio') {
        $tabActiva = 'servicios';
        $idServicio = (int)($_POST['id_servicio'] ?? 0);
        $tituloSrv = trim((string)($_POST['titulo_srv'] ?? ''));
        $categoriaSrv = trim((string)($_POST['categoria_srv'] ?? ''));
        $estadoSrv = strtoupper(trim((string)($_POST['estado_srv'] ?? 'ACTIVO')));
        if (!in_array($estadoSrv, ['ACTIVO', 'INACTIVO'], true)) {
            $estadoSrv = 'ACTIVO';
        }
        $descripcionSrv = trim((string)($_POST['descripcion_srv'] ?? ''));

        if ($tituloSrv === '') {
            $errores[] = 'El título del servicio es obligatorio.';
        }
        if ($categoriaSrv === '') {
            $errores[] = 'Debes seleccionar una categoría para el servicio.';
        }
        if ($descripcionSrv === '') {
            $errores[] = 'La descripción del servicio es obligatoria.';
        }

        if (empty($errores)) {
            if ($idServicio > 0) {
                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE SERVICIO_BIBLIOTECA
                     SET TITULO = ?, CATEGORIA = ?, DESCRIPCION = ?, ESTADO = ?
                     WHERE ID_SERVICIO = ?"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssssi", $tituloSrv, $categoriaSrv, $descripcionSrv, $estadoSrv, $idServicio);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Servicio actualizado correctamente.';
                    } else {
                        $errores[] = 'No se pudo actualizar el servicio.';
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO SERVICIO_BIBLIOTECA (TITULO, CATEGORIA, DESCRIPCION, ORDEN, ESTADO)
                     VALUES (?, ?, ?, 1, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssss", $tituloSrv, $categoriaSrv, $descripcionSrv, $estadoSrv);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Servicio registrado correctamente.';
                    } else {
                        $errores[] = 'No se pudo registrar el servicio.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    // --- 3. GUARDAR NOTICIA ---
    if ($accion === 'guardar_noticia') {
        $tabActiva = 'noticias';
        $idNoticia = (int)($_POST['id_noticia'] ?? 0);
        $tituloNot = trim((string)($_POST['titulo_not'] ?? ''));
        $descripcionNot = trim((string)($_POST['descripcion_not'] ?? ''));
        $imagenActualNot = trim((string)($_POST['imagen_actual_not'] ?? ''));
        $estadoNot = strtoupper(trim((string)($_POST['estado_not'] ?? 'ACTIVO')));
        if (!in_array($estadoNot, ['ACTIVO', 'INACTIVO'], true)) {
            $estadoNot = 'ACTIVO';
        }

        if ($tituloNot === '') {
            $errores[] = 'El título de la noticia o actividad es obligatorio.';
        }
        if ($descripcionNot === '') {
            $errores[] = 'La descripción de la noticia es obligatoria.';
        }

        $rutaImagenFinal = $imagenActualNot;

        if (isset($_FILES['imagen_not']) && $_FILES['imagen_not']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen_not']['error'] !== UPLOAD_ERR_OK) {
                $errores[] = 'Error al subir la imagen de la noticia.';
            } else {
                $tamanoMax = 4 * 1024 * 1024; // 4 MB
                if ((int)$_FILES['imagen_not']['size'] > $tamanoMax) {
                    $errores[] = 'La imagen no debe superar los 4 MB.';
                }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeReal = $finfo ? finfo_file($finfo, $_FILES['imagen_not']['tmp_name']) : '';
                if ($finfo) {
                    finfo_close($finfo);
                }

                $extPermitidas = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($extPermitidas[$mimeReal])) {
                    $errores[] = 'Formato de imagen no válido. Usa JPG, PNG o WEBP.';
                } elseif (empty($errores)) {
                    $dirDestino = __DIR__ . '/../../uploads/noticias';
                    if (!is_dir($dirDestino)) {
                        mkdir($dirDestino, 0755, true);
                    }

                    $nombreArchivo = 'noticia_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extPermitidas[$mimeReal];
                    $rutaFisica = $dirDestino . '/' . $nombreArchivo;

                    if (move_uploaded_file($_FILES['imagen_not']['tmp_name'], $rutaFisica)) {
                        $rutaImagenFinal = 'uploads/noticias/' . $nombreArchivo;
                    } else {
                        $errores[] = 'No se pudo guardar la imagen en el servidor.';
                    }
                }
            }
        }

        if (empty($errores)) {
            if ($idNoticia > 0) {
                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE NOTICIA_BIBLIOTECA
                     SET TITULO = ?, DESCRIPCION = ?, IMAGEN = ?, ESTADO = ?
                     WHERE ID_NOTICIA = ?"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssssi", $tituloNot, $descripcionNot, $rutaImagenFinal, $estadoNot, $idNoticia);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Noticia actualizada correctamente.';
                    } else {
                        $errores[] = 'No se pudo actualizar la noticia.';
                    }
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO NOTICIA_BIBLIOTECA (TITULO, DESCRIPCION, IMAGEN, ESTADO)
                     VALUES (?, ?, ?, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssss", $tituloNot, $descripcionNot, $rutaImagenFinal, $estadoNot);
                    if (mysqli_stmt_execute($stmt)) {
                        $aviso = 'Noticia registrada correctamente.';
                    } else {
                        $errores[] = 'No se pudo registrar la noticia.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    if ($accion === 'guardar_ubicacion') {
        $tabActiva = 'ubicacion';
        $nombreBiblioteca = trim((string)($_POST['nombre_biblioteca'] ?? ''));
        $subtituloUbi = trim((string)($_POST['subtitulo_ubi'] ?? ''));
        $direccionUbi = trim((string)($_POST['direccion_ubi'] ?? ''));
        $municipioEstado = trim((string)($_POST['municipio_estado'] ?? ''));
        $telefonoUbi = trim((string)($_POST['telefono_ubi'] ?? ''));
        $correoUbi = trim((string)($_POST['correo_ubi'] ?? ''));
        $enlaceMapa = trim((string)($_POST['enlace_mapa'] ?? ''));
        $redesSociales = trim((string)($_POST['redes_sociales'] ?? ''));
        $estadoPub = strtoupper(trim((string)($_POST['estado_publicacion'] ?? 'PUBLICADO')));
        if (!in_array($estadoPub, ['BORRADOR', 'PUBLICADO'], true)) {
            $estadoPub = 'PUBLICADO';
        }

        if ($nombreBiblioteca === '') {
            $errores[] = 'El nombre de la biblioteca es obligatorio.';
        }
        if ($direccionUbi === '') {
            $errores[] = 'La dirección es obligatoria.';
        }

        if (empty($errores)) {
            $tituloUbi = 'Ubicación';
            $cuerpoUbi = trim((string)($_POST['cuerpo_ubi'] ?? 'Visita nuestras instalaciones y consulta el acervo disponible.'));

            $stmtUpd = mysqli_prepare(
                $conexion,
                "UPDATE contenido_institucional
                 SET TITULO = ?, SUBTITULO = ?, CUERPO = ?, NOMBRE_BIBLIOTECA = ?, DIRECCION = ?,
                     MUNICIPIO_ESTADO = ?, TELEFONO = ?, CORREO = ?, ENLACE_MAPA = ?, REDES_SOCIALES = ?,
                     ESTADO_PUBLICACION = ?
                 WHERE CLAVE_SECCION = 'ubicacion'"
            );
            if ($stmtUpd) {
                mysqli_stmt_bind_param(
                    $stmtUpd,
                    "sssssssssss",
                    $tituloUbi,
                    $subtituloUbi,
                    $cuerpoUbi,
                    $nombreBiblioteca,
                    $direccionUbi,
                    $municipioEstado,
                    $telefonoUbi,
                    $correoUbi,
                    $enlaceMapa,
                    $redesSociales,
                    $estadoPub
                );
                if (mysqli_stmt_execute($stmtUpd)) {
                    if (mysqli_stmt_affected_rows($stmtUpd) === 0) {
                        $stmtIns = mysqli_prepare(
                            $conexion,
                            "INSERT INTO contenido_institucional
                             (CLAVE_SECCION, TITULO, SUBTITULO, CUERPO, NOMBRE_BIBLIOTECA, DIRECCION,
                              MUNICIPIO_ESTADO, TELEFONO, CORREO, ENLACE_MAPA, REDES_SOCIALES, ESTADO_PUBLICACION)
                             VALUES ('ubicacion', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        if ($stmtIns) {
                            mysqli_stmt_bind_param(
                                $stmtIns,
                                "sssssssssss",
                                $tituloUbi,
                                $subtituloUbi,
                                $cuerpoUbi,
                                $nombreBiblioteca,
                                $direccionUbi,
                                $municipioEstado,
                                $telefonoUbi,
                                $correoUbi,
                                $enlaceMapa,
                                $redesSociales,
                                $estadoPub
                            );
                            mysqli_stmt_execute($stmtIns);
                            mysqli_stmt_close($stmtIns);
                        }
                    }
                    $aviso = 'Información de ubicación guardada correctamente.';
                } else {
                    $errores[] = 'No se pudo guardar la ubicación.';
                }
                mysqli_stmt_close($stmtUpd);
            }
        }
    }

    if ($accion === 'guardar_legal') {
        $tabActiva = 'legal';
        $claveLegal = strtolower(trim((string)($_POST['clave_legal'] ?? 'condiciones')));
        if (!in_array($claveLegal, ['condiciones', 'reglamento', 'privacidad'], true)) {
            $claveLegal = 'condiciones';
        }
        $tituloLegal = trim((string)($_POST['titulo_legal'] ?? ''));
        $subtituloLegal = trim((string)($_POST['subtitulo_legal'] ?? ''));
        $cuerpoLegal = trim((string)($_POST['cuerpo_legal'] ?? ''));
        $estadoLegal = strtoupper(trim((string)($_POST['estado_legal'] ?? 'PUBLICADO')));
        if (!in_array($estadoLegal, ['BORRADOR', 'PUBLICADO'], true)) {
            $estadoLegal = 'PUBLICADO';
        }

        if ($tituloLegal === '') {
            $errores[] = 'El título del documento es obligatorio.';
        }
        if ($cuerpoLegal === '') {
            $errores[] = 'El contenido del documento es obligatorio.';
        }

        if (empty($errores)) {
            $stmtLegal = mysqli_prepare(
                $conexion,
                "UPDATE contenido_institucional
                 SET TITULO = ?, SUBTITULO = ?, CUERPO = ?, ESTADO_PUBLICACION = ?
                 WHERE CLAVE_SECCION = ?"
            );
            if ($stmtLegal) {
                mysqli_stmt_bind_param($stmtLegal, "sssss", $tituloLegal, $subtituloLegal, $cuerpoLegal, $estadoLegal, $claveLegal);
                if (mysqli_stmt_execute($stmtLegal)) {
                    $aviso = 'Documento legal guardado correctamente.';
                } else {
                    $errores[] = 'No se pudo guardar el documento legal.';
                }
                mysqli_stmt_close($stmtLegal);
            }
        }
    }
}

// Preguntas frecuentes con paginación
$porPaginaFaq = 8;
$paginaFaq = max(1, (int)($_GET['pagina_faq'] ?? 1));

$totalPreguntasFaq = 0;
$resCountFaq = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM PREGUNTAS");
if ($resCountFaq && ($filaCountFaq = mysqli_fetch_assoc($resCountFaq))) {
    $totalPreguntasFaq = (int)($filaCountFaq['total'] ?? 0);
    mysqli_free_result($resCountFaq);
}

$totalPaginasFaq = max(1, (int)ceil($totalPreguntasFaq / $porPaginaFaq));
if ($paginaFaq > $totalPaginasFaq) {
    $paginaFaq = $totalPaginasFaq;
}
$offsetFaq = ($paginaFaq - 1) * $porPaginaFaq;

$preguntasLista = [];
$stmtPregPag = mysqli_prepare(
    $conexion,
    "SELECT ID_PREGUNTA, CATEGORIA, PREGUNTA, RESPUESTA, ESTADO
     FROM PREGUNTAS
     ORDER BY CATEGORIA ASC, ID_PREGUNTA ASC
     LIMIT ? OFFSET ?"
);
if ($stmtPregPag) {
    mysqli_stmt_bind_param($stmtPregPag, "ii", $porPaginaFaq, $offsetFaq);
    mysqli_stmt_execute($stmtPregPag);
    $resPreg = mysqli_stmt_get_result($stmtPregPag);
    if ($resPreg) {
        while ($fila = mysqli_fetch_assoc($resPreg)) {
            $preguntasLista[] = $fila;
        }
        mysqli_free_result($resPreg);
    }
    mysqli_stmt_close($stmtPregPag);
}

$idEditarFaq = (int)($_GET['editar_faq'] ?? 0);
$faqEditar = [
    'ID_PREGUNTA' => 0,
    'CATEGORIA'   => 'Acceso, ubicación y credencial',
    'PREGUNTA'    => '',
    'RESPUESTA'   => '',
    'ESTADO'      => 'ACTIVO',
];
if ($idEditarFaq > 0) {
    $stmtEditFaq = mysqli_prepare(
        $conexion,
        "SELECT ID_PREGUNTA, CATEGORIA, PREGUNTA, RESPUESTA, ESTADO
         FROM PREGUNTAS
         WHERE ID_PREGUNTA = ?
         LIMIT 1"
    );
    if ($stmtEditFaq) {
        mysqli_stmt_bind_param($stmtEditFaq, "i", $idEditarFaq);
        mysqli_stmt_execute($stmtEditFaq);
        $resEditFaq = mysqli_stmt_get_result($stmtEditFaq);
        if ($resEditFaq && ($filaEdit = mysqli_fetch_assoc($resEditFaq))) {
            $faqEditar = $filaEdit;
            mysqli_free_result($resEditFaq);
        }
        mysqli_stmt_close($stmtEditFaq);
    }
}

// Categorías existentes en SERVICIO_BIBLIOTECA para completar el selector
$resCatsSrv = mysqli_query($conexion, "SELECT DISTINCT CATEGORIA FROM SERVICIO_BIBLIOTECA");
if ($resCatsSrv) {
    while ($filaCatSrv = mysqli_fetch_assoc($resCatsSrv)) {
        $catGuardada = trim((string)($filaCatSrv['CATEGORIA'] ?? ''));
        if ($catGuardada !== '' && !in_array($catGuardada, $categoriasServiciosOpciones, true)) {
            $categoriasServiciosOpciones[] = $catGuardada;
        }
    }
    mysqli_free_result($resCatsSrv);
}

// Servicios con paginación
$porPaginaSrv = 4;
$paginaSrv = max(1, (int)($_GET['pagina_srv'] ?? 1));

$totalServicios = 0;
$resCountSrv = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM SERVICIO_BIBLIOTECA");
if ($resCountSrv && ($filaCountSrv = mysqli_fetch_assoc($resCountSrv))) {
    $totalServicios = (int)($filaCountSrv['total'] ?? 0);
    mysqli_free_result($resCountSrv);
}

$totalPaginasSrv = max(1, (int)ceil($totalServicios / $porPaginaSrv));
if ($paginaSrv > $totalPaginasSrv) {
    $paginaSrv = $totalPaginasSrv;
}
$offsetSrv = ($paginaSrv - 1) * $porPaginaSrv;

$serviciosLista = [];
$stmtSrvPag = mysqli_prepare(
    $conexion,
    "SELECT ID_SERVICIO, CATEGORIA, TITULO, DESCRIPCION, ESTADO
     FROM SERVICIO_BIBLIOTECA
     ORDER BY ID_SERVICIO ASC
     LIMIT ? OFFSET ?"
);
if ($stmtSrvPag) {
    mysqli_stmt_bind_param($stmtSrvPag, "ii", $porPaginaSrv, $offsetSrv);
    mysqli_stmt_execute($stmtSrvPag);
    $resSrv = mysqli_stmt_get_result($stmtSrvPag);
    if ($resSrv) {
        while ($fila = mysqli_fetch_assoc($resSrv)) {
            $serviciosLista[] = $fila;
        }
        mysqli_free_result($resSrv);
    }
    mysqli_stmt_close($stmtSrvPag);
}

$idEditarSrv = (int)($_GET['editar_srv'] ?? 0);
$srvEditar = [
    'ID_SERVICIO' => 0,
    'TITULO'      => '',
    'CATEGORIA'   => $categoriasServiciosOpciones[0] ?? 'Catálogo y préstamo',
    'DESCRIPCION' => '',
    'ESTADO'      => 'ACTIVO',
];
if ($idEditarSrv > 0) {
    $stmtEditSrv = mysqli_prepare(
        $conexion,
        "SELECT ID_SERVICIO, CATEGORIA, TITULO, DESCRIPCION, ESTADO
         FROM SERVICIO_BIBLIOTECA
         WHERE ID_SERVICIO = ?
         LIMIT 1"
    );
    if ($stmtEditSrv) {
        mysqli_stmt_bind_param($stmtEditSrv, "i", $idEditarSrv);
        mysqli_stmt_execute($stmtEditSrv);
        $resEditSrv = mysqli_stmt_get_result($stmtEditSrv);
        if ($resEditSrv && ($filaEditSrv = mysqli_fetch_assoc($resEditSrv))) {
            $srvEditar = $filaEditSrv;
            mysqli_free_result($resEditSrv);
        }
        mysqli_stmt_close($stmtEditSrv);
    }
}

// Noticias con paginación
$porPaginaNot = 3;
$paginaNot = max(1, (int)($_GET['pagina_not'] ?? 1));

$totalNoticias = 0;
$resCountNot = @mysqli_query($conexion, "SELECT COUNT(*) AS total FROM NOTICIA_BIBLIOTECA");
if ($resCountNot && ($filaCountNot = mysqli_fetch_assoc($resCountNot))) {
    $totalNoticias = (int)($filaCountNot['total'] ?? 0);
    mysqli_free_result($resCountNot);
}

$totalPaginasNot = max(1, (int)ceil($totalNoticias / $porPaginaNot));
if ($paginaNot > $totalPaginasNot) {
    $paginaNot = $totalPaginasNot;
}
$offsetNot = ($paginaNot - 1) * $porPaginaNot;

$noticiasLista = [];
$stmtNotPag = @mysqli_prepare(
    $conexion,
    "SELECT ID_NOTICIA, TITULO, DESCRIPCION, IMAGEN, ESTADO
     FROM NOTICIA_BIBLIOTECA
     ORDER BY ID_NOTICIA ASC
     LIMIT ? OFFSET ?"
);
if ($stmtNotPag) {
    mysqli_stmt_bind_param($stmtNotPag, "ii", $porPaginaNot, $offsetNot);
    mysqli_stmt_execute($stmtNotPag);
    $resNot = mysqli_stmt_get_result($stmtNotPag);
    if ($resNot) {
        while ($fila = mysqli_fetch_assoc($resNot)) {
            $noticiasLista[] = $fila;
        }
        mysqli_free_result($resNot);
    }
    mysqli_stmt_close($stmtNotPag);
}

$idEditarNot = (int)($_GET['editar_not'] ?? 0);
$notEditar = [
    'ID_NOTICIA'  => 0,
    'TITULO'      => '',
    'DESCRIPCION' => '',
    'IMAGEN'      => '',
    'ESTADO'      => 'ACTIVO',
];
if ($idEditarNot > 0) {
    $stmtEditNot = @mysqli_prepare(
        $conexion,
        "SELECT ID_NOTICIA, TITULO, DESCRIPCION, IMAGEN, ESTADO
         FROM NOTICIA_BIBLIOTECA
         WHERE ID_NOTICIA = ?
         LIMIT 1"
    );
    if ($stmtEditNot) {
        mysqli_stmt_bind_param($stmtEditNot, "i", $idEditarNot);
        mysqli_stmt_execute($stmtEditNot);
        $resEditNot = mysqli_stmt_get_result($stmtEditNot);
        if ($resEditNot && ($filaEditNot = mysqli_fetch_assoc($resEditNot))) {
            $notEditar = $filaEditNot;
            mysqli_free_result($resEditNot);
        }
        mysqli_stmt_close($stmtEditNot);
    }
}

// Ubicación
$ubicacionData = [
    'SUBTITULO'          => 'Lic. Benito Pablo Juárez García',
    'CUERPO'             => 'Visita nuestras instalaciones y consulta el acervo disponible.',
    'NOMBRE_BIBLIOTECA'  => 'Biblioteca Pública Regional',
    'DIRECCION'          => 'Avenida Nuevo León 144, C.P. 43000',
    'MUNICIPIO_ESTADO'   => 'Huejutla de Reyes, Hidalgo',
    'TELEFONO'           => '',
    'CORREO'             => '',
    'ENLACE_MAPA'        => '',
    'REDES_SOCIALES'     => '',
    'ESTADO_PUBLICACION' => 'PUBLICADO',
];
$resUbi = mysqli_query(
    $conexion,
    "SELECT SUBTITULO, CUERPO, NOMBRE_BIBLIOTECA, DIRECCION, MUNICIPIO_ESTADO,
            TELEFONO, CORREO, ENLACE_MAPA, REDES_SOCIALES, ESTADO_PUBLICACION
     FROM contenido_institucional
     WHERE CLAVE_SECCION = 'ubicacion'
     LIMIT 1"
);
if ($resUbi && ($filaUbi = mysqli_fetch_assoc($resUbi))) {
    $ubicacionData = array_merge($ubicacionData, $filaUbi);
    mysqli_free_result($resUbi);
}

// Legal
$docLegalClave = strtolower(trim((string)($_GET['doc'] ?? ($_POST['clave_legal'] ?? 'condiciones'))));
if (!in_array($docLegalClave, ['condiciones', 'reglamento', 'privacidad'], true)) {
    $docLegalClave = 'condiciones';
}

$legalData = [
    'CLAVE_SECCION'      => $docLegalClave,
    'TITULO'             => '',
    'SUBTITULO'          => '',
    'CUERPO'             => '',
    'ESTADO_PUBLICACION' => 'PUBLICADO',
];
$stmtLegalGet = mysqli_prepare(
    $conexion,
    "SELECT CLAVE_SECCION, TITULO, SUBTITULO, CUERPO, ESTADO_PUBLICACION
     FROM contenido_institucional
     WHERE CLAVE_SECCION = ?
     LIMIT 1"
);
if ($stmtLegalGet) {
    mysqli_stmt_bind_param($stmtLegalGet, "s", $docLegalClave);
    mysqli_stmt_execute($stmtLegalGet);
    $resLegalGet = mysqli_stmt_get_result($stmtLegalGet);
    if ($resLegalGet && ($filaLegal = mysqli_fetch_assoc($resLegalGet))) {
        $legalData = array_merge($legalData, $filaLegal);
        mysqli_free_result($resLegalGet);
    }
    mysqli_stmt_close($stmtLegalGet);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Políticas y contenido</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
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
        .sidebar-link:hover, .sidebar-link:focus {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #7c1d18;
            color: #ffffff;
            font-weight: 500;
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
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.88rem;
            color: #5a4636;
        }
        .content-bd {
            padding: 2rem 2.5rem;
            max-width: 1100px;
        }
        .kicker-bd {
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9c5a3c;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.2rem;
            color: #2c241e;
            margin-bottom: 0.25rem;
        }
        .barra-tabs {
            background-color: #f3ead3;
            border-radius: 10px;
            padding: 0.65rem 0.85rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .tab-bd {
            background-color: #ffffff;
            color: #2c241e;
            border: 1px solid #e2d5b8;
            border-radius: 7px;
            padding: 0.42rem 0.9rem;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
        }
        .tab-bd:hover, .tab-bd:focus {
            background-color: #e7d8b5;
            color: #2c241e;
        }
        .tab-bd.active {
            background-color: #691b14;
            color: #ffffff;
            border-color: #691b14;
        }
        .tarjeta-admin {
            background-color: #ffffff;
            border: 1px solid #ebe4d5;
            border-radius: 12px;
            padding: 1.5rem;
        }
        .btn-vino-bd {
            background-color: #6d1813;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.55rem 1.1rem;
            font-size: 0.88rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-vino-bd:hover, .btn-vino-bd:focus {
            background-color: #53110d;
            color: #ffffff;
        }
        .btn-crema-bd {
            background-color: #efe4c8;
            color: #3b2316;
            border: none;
            border-radius: 6px;
            padding: 0.55rem 1.1rem;
            font-size: 0.88rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-crema-bd:hover, .btn-crema-bd:focus {
            background-color: #e3d4b0;
            color: #2c241e;
        }
        .tabla-bd thead th {
            background-color: #f6f1e7;
            color: #3b2316;
            font-size: 0.85rem;
            font-weight: 700;
            border-bottom: 1px solid #e6decb;
        }
        .thumb-noticia {
            width: 300px;
            height: 200px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #e2d5b8;
        }
        .panel-form-bd {
            background-color: #fcfaf5;
            border: 1px solid #ebe4d5;
            border-left: 4px solid #7a2323;
            border-radius: 10px;
            padding: 1.25rem;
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
        @media (max-width: 767.98px) {
            .layout-panel { flex-direction: column; }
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
    <!-- Barra lateral -->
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

    <!-- Contenido principal -->
    <div class="main-bd">
        <header class="topbar-bd">
            <span>Políticas y contenido</span>
            <span><?= htmlspecialchars($nombreAdmin . ' · ' . $rolAdmin, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="kicker-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Políticas y contenido</h1>
            <p class="text-muted mb-4">Crea y edita preguntas frecuentes, servicios, noticias, ubicación e información legal para el portal público.</p>

            <div class="barra-tabs mb-4">
                <a href="politicas_contenido.php?tab=preguntas"
                   class="tab-bd <?= $tabActiva === 'preguntas' ? 'active' : '' ?>">Preguntas frecuentes</a>
                <a href="politicas_contenido.php?tab=servicios"
                   class="tab-bd <?= $tabActiva === 'servicios' ? 'active' : '' ?>">Servicios</a>
                <a href="politicas_contenido.php?tab=noticias"
                   class="tab-bd <?= $tabActiva === 'noticias' ? 'active' : '' ?>">Noticias</a>
                <a href="politicas_contenido.php?tab=ubicacion"
                   class="tab-bd <?= $tabActiva === 'ubicacion' ? 'active' : '' ?>">Ubicación</a>
                <a href="politicas_contenido.php?tab=legal"
                   class="tab-bd <?= $tabActiva === 'legal' ? 'active' : '' ?>">Información legal</a>
            </div>

            <?php if ($aviso !== ''): ?>
                <div class="alert alert-success py-2 small"><?= htmlspecialchars($aviso, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger py-2 small">
                    <?php foreach ($errores as $err): ?>
                        <div><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!--Preguntas frecuentes-->
            <?php if ($tabActiva === 'preguntas'): ?>
                <?php $formPreguntaAbierto = ($idEditarFaq > 0) || ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errores)); ?>

                <div class="tarjeta-admin">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h2 class="h5 fw-bold mb-0">Preguntas registradas</h2>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="small text-muted">
                            Página <?= $paginaFaq ?> de <?= $totalPaginasFaq ?> (<?= $totalPreguntasFaq ?> en total)
                        </span>
                            <button type="button" class="btn-vino-bd" data-bs-toggle="collapse" data-bs-target="#formPregunta" aria-expanded="<?= $formPreguntaAbierto ? 'true' : 'false' ?>" aria-controls="formPregunta">+ Nueva pregunta</button>
                        </div>
                    </div>
                <div class="collapse <?= $formPreguntaAbierto ? 'show' : '' ?>" id="formPregunta">
                    <div class="panel-form-bd mb-4">
                    <h2 class="h5 fw-bold mb-3">
                        <?= (int)$faqEditar['ID_PREGUNTA'] > 0 ? 'Editar pregunta frecuente' : 'Nueva pregunta frecuente' ?>
                    </h2>
                    <form method="post" action="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $paginaFaq ?>">
                        <input type="hidden" name="accion" value="guardar_pregunta">
                        <input type="hidden" name="id_pregunta" value="<?= (int)$faqEditar['ID_PREGUNTA'] ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label for="categoria_faq" class="form-label small fw-bold">Categoría *</label>
                                <input type="text" id="categoria_faq" name="categoria_faq" class="form-control"
                                       value="<?= htmlspecialchars((string)$faqEditar['CATEGORIA'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label for="pregunta_faq" class="form-label small fw-bold">Pregunta *</label>
                                <input type="text" id="pregunta_faq" name="pregunta_faq" class="form-control"
                                       value="<?= htmlspecialchars((string)$faqEditar['PREGUNTA'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-2">
                                <label for="estado_faq" class="form-label small fw-bold">Estado</label>
                                <select id="estado_faq" name="estado_faq" class="form-select">
                                    <option value="ACTIVO" <?= $faqEditar['ESTADO'] === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                    <option value="INACTIVO" <?= $faqEditar['ESTADO'] === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="respuesta_faq" class="form-label small fw-bold">Respuesta *</label>
                            <textarea id="respuesta_faq" name="respuesta_faq" rows="3" class="form-control" required><?= htmlspecialchars((string)$faqEditar['RESPUESTA'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-vino-bd">Guardar pregunta</button>
                            <button type="button" class="btn-crema-bd" data-bs-toggle="collapse" data-bs-target="#formPregunta">Cancelar</button>
                            <?php if ((int)$faqEditar['ID_PREGUNTA'] > 0): ?>
                                <a href="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $paginaFaq ?>" class="btn-crema-bd">Cancelar edición</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                </div>

                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Categoría</th>
                                    <th>Pregunta</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($preguntasLista)): ?>
                                    <?php foreach ($preguntasLista as $p): ?>
                                        <tr>
                                            <td class="small"><?= htmlspecialchars((string)$p['CATEGORIA'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <div class="fw-semibold small"><?= htmlspecialchars((string)$p['PREGUNTA'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars((string)$p['RESPUESTA'], ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td class="small"><?= htmlspecialchars((string)$p['ESTADO'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <a href="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $paginaFaq ?>&editar_faq=<?= (int)$p['ID_PREGUNTA'] ?>"
                                                   class="btn-crema-bd py-1 px-3 small">Editar</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted small py-3">No hay preguntas registradas.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPaginasFaq > 1): ?>
                        <nav aria-label="Paginación de preguntas frecuentes" class="mt-3 d-flex flex-wrap gap-2">
                            <?php if ($paginaFaq > 1): ?>
                                <a href="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $paginaFaq - 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPaginasFaq; $i++): ?>
                                <a href="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $i ?>"
                                   class="<?= $i === $paginaFaq ? 'btn-vino-bd' : 'btn-crema-bd' ?> py-1 px-3 small">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($paginaFaq < $totalPaginasFaq): ?>
                                <a href="politicas_contenido.php?tab=preguntas&pagina_faq=<?= $paginaFaq + 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Siguiente</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>

            <!--Servicios-->
            <?php elseif ($tabActiva === 'servicios'): ?>
                <?php $formServicioAbierto = ($idEditarSrv > 0) || ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errores)); ?>

                <div class="tarjeta-admin">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h2 class="h5 fw-bold mb-0">Servicios registrados</h2>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="small text-muted">
                            Página <?= $paginaSrv ?> de <?= $totalPaginasSrv ?> (<?= $totalServicios ?> en total)
                        </span>
                            <button type="button" class="btn-vino-bd" data-bs-toggle="collapse" data-bs-target="#formServicio" aria-expanded="<?= $formServicioAbierto ? 'true' : 'false' ?>" aria-controls="formServicio">+ Nuevo servicio</button>
                        </div>
                    </div>
                <div class="collapse <?= $formServicioAbierto ? 'show' : '' ?>" id="formServicio">
                    <div class="panel-form-bd mb-4">
                    <h2 class="h5 fw-bold mb-3">
                        <?= (int)$srvEditar['ID_SERVICIO'] > 0 ? 'Editar servicio' : 'Nuevo servicio' ?>
                    </h2>
                    <form method="post" action="politicas_contenido.php?tab=servicios&pagina_srv=<?= $paginaSrv ?>">
                        <input type="hidden" name="accion" value="guardar_servicio">
                        <input type="hidden" name="id_servicio" value="<?= (int)$srvEditar['ID_SERVICIO'] ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label for="titulo_srv" class="form-label small fw-bold">Título del servicio *</label>
                                <input type="text" id="titulo_srv" name="titulo_srv" class="form-control"
                                       value="<?= htmlspecialchars((string)$srvEditar['TITULO'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label for="categoria_srv" class="form-label small fw-bold">Categoría *</label>
                                <select id="categoria_srv" name="categoria_srv" class="form-select" required>
                                    <?php foreach ($categoriasServiciosOpciones as $opCat): ?>
                                        <option value="<?= htmlspecialchars($opCat, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= (string)$srvEditar['CATEGORIA'] === $opCat ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($opCat, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label for="estado_srv" class="form-label small fw-bold">Estado</label>
                                <select id="estado_srv" name="estado_srv" class="form-select">
                                    <option value="ACTIVO" <?= $srvEditar['ESTADO'] === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                    <option value="INACTIVO" <?= $srvEditar['ESTADO'] === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="descripcion_srv" class="form-label small fw-bold">Descripción *</label>
                            <textarea id="descripcion_srv" name="descripcion_srv" rows="3" class="form-control" required><?= htmlspecialchars((string)$srvEditar['DESCRIPCION'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-vino-bd">Guardar servicio</button>
                            <button type="button" class="btn-crema-bd" data-bs-toggle="collapse" data-bs-target="#formServicio">Cancelar</button>
                            <?php if ((int)$srvEditar['ID_SERVICIO'] > 0): ?>
                                <a href="politicas_contenido.php?tab=servicios&pagina_srv=<?= $paginaSrv ?>" class="btn-crema-bd">Cancelar edición</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                </div>

                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Servicio</th>
                                    <th>Categoría</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($serviciosLista)): ?>
                                    <?php foreach ($serviciosLista as $s): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold small"><?= htmlspecialchars((string)$s['TITULO'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars((string)$s['DESCRIPCION'], ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td class="small"><?= htmlspecialchars((string)$s['CATEGORIA'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="small"><?= htmlspecialchars((string)$s['ESTADO'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <a href="politicas_contenido.php?tab=servicios&pagina_srv=<?= $paginaSrv ?>&editar_srv=<?= (int)$s['ID_SERVICIO'] ?>"
                                                   class="btn-crema-bd py-1 px-3 small">Editar</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted small py-3">No hay servicios registrados.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPaginasSrv > 1): ?>
                        <nav aria-label="Paginación de servicios" class="mt-3 d-flex flex-wrap gap-2">
                            <?php if ($paginaSrv > 1): ?>
                                <a href="politicas_contenido.php?tab=servicios&pagina_srv=<?= $paginaSrv - 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPaginasSrv; $i++): ?>
                                <a href="politicas_contenido.php?tab=servicios&pagina_srv=<?= $i ?>"
                                   class="<?= $i === $paginaSrv ? 'btn-vino-bd' : 'btn-crema-bd' ?> py-1 px-3 small">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($paginaSrv < $totalPaginasSrv): ?>
                                <a href="politicas_contenido.php?tab=servicios&pagina_srv=<?= $paginaSrv + 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Siguiente</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>

            <!--noticias-->
            <?php elseif ($tabActiva === 'noticias'): ?>
                <?php $formNoticiaAbierto = ($idEditarNot > 0) || ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errores)); ?>

                <div class="tarjeta-admin">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h2 class="h5 fw-bold mb-0">Noticias y actividades registradas</h2>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="small text-muted">
                            Página <?= $paginaNot ?> de <?= $totalPaginasNot ?> (<?= $totalNoticias ?> en total)
                        </span>
                            <button type="button" class="btn-vino-bd" data-bs-toggle="collapse" data-bs-target="#formNoticia" aria-expanded="<?= $formNoticiaAbierto ? 'true' : 'false' ?>" aria-controls="formNoticia">+ Nueva noticia</button>
                        </div>
                    </div>
                <div class="collapse <?= $formNoticiaAbierto ? 'show' : '' ?>" id="formNoticia">
                    <div class="panel-form-bd mb-4">
                    <h2 class="h5 fw-bold mb-3">
                        <?= (int)$notEditar['ID_NOTICIA'] > 0 ? 'Editar noticia o actividad' : 'Nueva noticia o actividad' ?>
                    </h2>
                    <form method="post" action="politicas_contenido.php?tab=noticias&pagina_not=<?= $paginaNot ?>" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="guardar_noticia">
                        <input type="hidden" name="id_noticia" value="<?= (int)$notEditar['ID_NOTICIA'] ?>">
                        <input type="hidden" name="imagen_actual_not" value="<?= htmlspecialchars((string)$notEditar['IMAGEN'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="titulo_not" class="form-label small fw-bold">Título de la noticia o actividad *</label>
                                <input type="text" id="titulo_not" name="titulo_not" class="form-control"
                                       placeholder="Ej. Charlas y actividades culturales"
                                       value="<?= htmlspecialchars((string)$notEditar['TITULO'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="imagen_not" class="form-label small fw-bold">Fotografía (JPG, PNG o WEBP)</label>
                                <input type="file" id="imagen_not" name="imagen_not" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            </div>
                            <div class="col-12 col-md-2">
                                <label for="estado_not" class="form-label small fw-bold">Estado</label>
                                <select id="estado_not" name="estado_not" class="form-select">
                                    <option value="ACTIVO" <?= $notEditar['ESTADO'] === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                    <option value="INACTIVO" <?= $notEditar['ESTADO'] === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                                </select>
                            </div>
                        </div>

                        <?php if (!empty($notEditar['IMAGEN'])): ?>
                            <div class="mb-3 d-flex align-items-center gap-3">
                                <img src="../../<?= htmlspecialchars((string)$notEditar['IMAGEN'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="Vista previa" class="thumb-noticia">
                                <span class="small text-muted">Imagen actual guardada. Sube otra solo si deseas reemplazarla.</span>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="descripcion_not" class="form-label small fw-bold">Descripción *</label>
                            <textarea id="descripcion_not" name="descripcion_not" rows="3" class="form-control"
                                      placeholder="Redacta el texto que aparecerá en la tarjeta pública..." required><?= htmlspecialchars((string)$notEditar['DESCRIPCION'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-vino-bd">Guardar noticia</button>
                            <button type="button" class="btn-crema-bd" data-bs-toggle="collapse" data-bs-target="#formNoticia">Cancelar</button>
                            <?php if ((int)$notEditar['ID_NOTICIA'] > 0): ?>
                                <a href="politicas_contenido.php?tab=noticias&pagina_not=<?= $paginaNot ?>" class="btn-crema-bd">Cancelar edición</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                </div>

                    <div class="table-responsive">
                        <table class="table tabla-bd align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Imagen</th>
                                    <th>Noticia / Actividad</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($noticiasLista)): ?>
                                    <?php foreach ($noticiasLista as $n): ?>
                                        <tr>
                                            <td style="width: 105px;">
                                                <?php if (!empty($n['IMAGEN'])): ?>
                                                    <img src="../../<?= htmlspecialchars((string)$n['IMAGEN'], ENT_QUOTES, 'UTF-8') ?>"
                                                         alt="<?= htmlspecialchars((string)$n['TITULO'], ENT_QUOTES, 'UTF-8') ?>"
                                                         class="thumb-noticia">
                                                <?php else: ?>
                                                    <div class="thumb-noticia d-flex align-items-center justify-content-center bg-light text-muted small">
                                                        Sin foto
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold small"><?= htmlspecialchars((string)$n['TITULO'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted small"><?= htmlspecialchars((string)$n['DESCRIPCION'], ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td class="small"><?= htmlspecialchars((string)$n['ESTADO'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <a href="politicas_contenido.php?tab=noticias&pagina_not=<?= $paginaNot ?>&editar_not=<?= (int)$n['ID_NOTICIA'] ?>"
                                                   class="btn-crema-bd py-1 px-3 small">Editar</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted small py-3">No hay noticias registradas.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPaginasNot > 1): ?>
                        <nav aria-label="Paginación de noticias" class="mt-3 d-flex flex-wrap gap-2">
                            <?php if ($paginaNot > 1): ?>
                                <a href="politicas_contenido.php?tab=noticias&pagina_not=<?= $paginaNot - 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Anterior</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPaginasNot; $i++): ?>
                                <a href="politicas_contenido.php?tab=noticias&pagina_not=<?= $i ?>"
                                   class="<?= $i === $paginaNot ? 'btn-vino-bd' : 'btn-crema-bd' ?> py-1 px-3 small">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($paginaNot < $totalPaginasNot): ?>
                                <a href="politicas_contenido.php?tab=noticias&pagina_not=<?= $paginaNot + 1 ?>"
                                   class="btn-crema-bd py-1 px-3 small">Siguiente</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>

            <!-- ============================================================= -->
            <!-- PESTAÑA 4: UBICACIÓN                                          -->
            <!-- ============================================================= -->
            <?php elseif ($tabActiva === 'ubicacion'): ?>
                <div class="tarjeta-admin">
                    <h2 class="h5 fw-bold mb-3">Editar ubicación</h2>
                    <form method="post" action="politicas_contenido.php?tab=ubicacion">
                        <input type="hidden" name="accion" value="guardar_ubicacion">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="nombre_biblioteca" class="form-label small fw-bold">Nombre de la biblioteca *</label>
                                <input type="text" id="nombre_biblioteca" name="nombre_biblioteca" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['NOMBRE_BIBLIOTECA'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="subtitulo_ubi" class="form-label small fw-bold">Subtítulo / denominación</label>
                                <input type="text" id="subtitulo_ubi" name="subtitulo_ubi" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['SUBTITULO'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="direccion_ubi" class="form-label small fw-bold">Dirección *</label>
                                <input type="text" id="direccion_ubi" name="direccion_ubi" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['DIRECCION'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="municipio_estado" class="form-label small fw-bold">Municipio y estado</label>
                                <input type="text" id="municipio_estado" name="municipio_estado" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['MUNICIPIO_ESTADO'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label for="telefono_ubi" class="form-label small fw-bold">Teléfono</label>
                                <input type="text" id="telefono_ubi" name="telefono_ubi" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['TELEFONO'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="correo_ubi" class="form-label small fw-bold">Correo electrónico</label>
                                <input type="text" id="correo_ubi" name="correo_ubi" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['CORREO'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="estado_publicacion" class="form-label small fw-bold">Estado de publicación</label>
                                <select id="estado_publicacion" name="estado_publicacion" class="form-select">
                                    <option value="PUBLICADO" <?= $ubicacionData['ESTADO_PUBLICACION'] === 'PUBLICADO' ? 'selected' : '' ?>>Publicado</option>
                                    <option value="BORRADOR" <?= $ubicacionData['ESTADO_PUBLICACION'] === 'BORRADOR' ? 'selected' : '' ?>>Borrador</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="enlace_mapa" class="form-label small fw-bold">Enlace del mapa</label>
                                <input type="text" id="enlace_mapa" name="enlace_mapa" class="form-control"
                                       placeholder="Pega la URL larga de Google Maps o coordenadas (ej. 21.1419, -98.4193)"
                                       value="<?= htmlspecialchars((string)$ubicacionData['ENLACE_MAPA'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="redes_sociales" class="form-label small fw-bold">Redes sociales</label>
                                <input type="text" id="redes_sociales" name="redes_sociales" class="form-control"
                                       value="<?= htmlspecialchars((string)$ubicacionData['REDES_SOCIALES'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold d-block">Vista previa en el mapa</label>
                            <div id="mapaPreviewUbicacion" style="height: 290px; width: 100%; border-radius: 10px; border: 1px solid #e2d5b8; overflow: hidden;"></div>
                            <div id="estadoMapaPreview" class="form-text small text-muted mt-1">
                                Pega la URL completa de Google Maps, escribe coordenadas o haz clic en el mapa para fijar el punto exacto.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="cuerpo_ubi" class="form-label small fw-bold">Descripción / mensaje</label>
                            <textarea id="cuerpo_ubi" name="cuerpo_ubi" rows="2" class="form-control"><?= htmlspecialchars((string)$ubicacionData['CUERPO'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <button type="submit" class="btn-vino-bd">Guardar ubicación</button>
                    </form>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const mapEl = document.getElementById('mapaPreviewUbicacion');
                    const inputEnlace = document.getElementById('enlace_mapa');
                    const inputDireccion = document.getElementById('direccion_ubi');
                    const inputMunicipio = document.getElementById('municipio_estado');
                    const estadoEl = document.getElementById('estadoMapaPreview');

                    if (!mapEl || !inputEnlace || typeof L === 'undefined') return;

                    const latInicial = 21.1419;
                    const lngInicial = -98.4193;

                    const mapa = L.map('mapaPreviewUbicacion').setView([latInicial, lngInicial], 15);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(mapa);

                    const marcador = L.marker([latInicial, lngInicial], { draggable: true }).addTo(mapa);
                    let timerBusqueda = null;

                    function extraerCoordenadas(texto) {
                        if (!texto) return null;

                        let limpio = texto;
                        try {
                            limpio = decodeURIComponent(texto);
                        } catch (e) {
                            limpio = texto;
                        }

                        const patrones = [
                            /@(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/,
                            /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/,
                            /[?&](?:q|query|ll|center|sll)=(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/i,
                            /mlat=(-?\d+\.\d+).*?mlon=(-?\d+\.\d+)/i,
                            /#map=\d+\/(-?\d+\.\d+)\/(-?\d+\.\d+)/i,
                            /(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/
                        ];

                        for (const patron of patrones) {
                            const match = limpio.match(patron);
                            if (match) {
                                const lat = parseFloat(match[1]);
                                const lng = parseFloat(match[2]);
                                if (!Number.isNaN(lat) && !Number.isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                                    return { lat, lng };
                                }
                            }
                        }
                        return null;
                    }

                    function actualizarCoordenadas(lat, lng, mensaje, actualizarInput) {
                        marcador.setLatLng([lat, lng]);
                        mapa.setView([lat, lng], 16);
                        if (actualizarInput) {
                            inputEnlace.value = 'https://www.google.com/maps?q=' + lat.toFixed(6) + ',' + lng.toFixed(6);
                        }
                        if (estadoEl && mensaje) {
                            estadoEl.textContent = mensaje;
                        }
                    }

                    function buscarPorTexto(texto) {
                        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(texto))
                            .then(function (resp) { return resp.ok ? resp.json() : []; })
                            .then(function (datos) {
                                if (Array.isArray(datos) && datos.length > 0) {
                                    const lat = parseFloat(datos[0].lat);
                                    const lon = parseFloat(datos[0].lon);
                                    if (!Number.isNaN(lat) && !Number.isNaN(lon)) {
                                        actualizarCoordenadas(lat, lon, 'Ubicación encontrada: ' + (datos[0].display_name || texto), false);
                                        return;
                                    }
                                }
                                if (estadoEl) {
                                    estadoEl.textContent = 'No se encontraron coordenadas automáticas. Pega la URL completa de Google Maps (con @lat,lng) o haz clic directo en el mapa.';
                                }
                            })
                            .catch(function () {
                                if (estadoEl) {
                                    estadoEl.textContent = 'Haz clic directo en el mapa o arrastra el marcador para elegir el punto exacto.';
                                }
                            });
                    }

                    function sincronizarMapa() {
                        const enlaceVal = (inputEnlace.value || '').trim();
                        const coordsEnlace = extraerCoordenadas(enlaceVal);

                        if (coordsEnlace) {
                            actualizarCoordenadas(
                                coordsEnlace.lat,
                                coordsEnlace.lng,
                                'Coordenadas detectadas: ' + coordsEnlace.lat.toFixed(6) + ', ' + coordsEnlace.lng.toFixed(6),
                                false
                            );
                            return;
                        }

                        if (/maps\.app\.goo\.gl|goo\.gl\/maps/i.test(enlaceVal)) {
                            if (estadoEl) {
                                estadoEl.textContent = 'Detectado enlace corto de Google Maps: ábrelo en el navegador y pega la URL larga de la barra de direcciones (la que tiene @lat,lng) o haz clic en el mapa.';
                            }
                            return;
                        }

                        const dirVal = (inputDireccion ? inputDireccion.value : '').trim();
                        const munVal = (inputMunicipio ? inputMunicipio.value : '').trim();
                        const consulta = (enlaceVal !== '' && !/^https?:\/\//i.test(enlaceVal))
                            ? enlaceVal
                            : [dirVal, munVal].filter(Boolean).join(', ');

                        if (consulta !== '') {
                            clearTimeout(timerBusqueda);
                            timerBusqueda = setTimeout(function () {
                                buscarPorTexto(consulta);
                            }, 500);
                        }
                    }

                    mapa.on('click', function (e) {
                        actualizarCoordenadas(
                            e.latlng.lat,
                            e.latlng.lng,
                            'Punto seleccionado manualmente: ' + e.latlng.lat.toFixed(6) + ', ' + e.latlng.lng.toFixed(6),
                            true
                        );
                    });

                    marcador.on('dragend', function () {
                        const pos = marcador.getLatLng();
                        actualizarCoordenadas(
                            pos.lat,
                            pos.lng,
                            'Marcador movido a: ' + pos.lat.toFixed(6) + ', ' + pos.lng.toFixed(6),
                            true
                        );
                    });

                    inputEnlace.addEventListener('input', sincronizarMapa);
                    inputEnlace.addEventListener('paste', function () {
                        setTimeout(sincronizarMapa, 50);
                    });
                    inputEnlace.addEventListener('change', sincronizarMapa);
                    if (inputDireccion) inputDireccion.addEventListener('change', sincronizarMapa);
                    if (inputMunicipio) inputMunicipio.addEventListener('change', sincronizarMapa);

                    if ((inputEnlace.value || '').trim() !== '') {
                        sincronizarMapa();
                    }
                });
                </script>

            <!--Informacion ilegal-->
            <?php else: ?>
                <div class="tarjeta-admin">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <a href="politicas_contenido.php?tab=legal&doc=condiciones"
                           class="btn-crema-bd <?= $docLegalClave === 'condiciones' ? 'bg-dark text-white' : '' ?>">Condiciones de uso</a>
                        <a href="politicas_contenido.php?tab=legal&doc=reglamento"
                           class="btn-crema-bd <?= $docLegalClave === 'reglamento' ? 'bg-dark text-white' : '' ?>">Reglamento</a>
                        <a href="politicas_contenido.php?tab=legal&doc=privacidad"
                           class="btn-crema-bd <?= $docLegalClave === 'privacidad' ? 'bg-dark text-white' : '' ?>">Aviso de privacidad</a>
                    </div>

                    <form method="post" action="politicas_contenido.php?tab=legal&doc=<?= urlencode($docLegalClave) ?>">
                        <input type="hidden" name="accion" value="guardar_legal">
                        <input type="hidden" name="clave_legal" value="<?= htmlspecialchars($docLegalClave, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label for="titulo_legal" class="form-label small fw-bold">Título *</label>
                                <input type="text" id="titulo_legal" name="titulo_legal" class="form-control"
                                       value="<?= htmlspecialchars((string)$legalData['TITULO'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label for="subtitulo_legal" class="form-label small fw-bold">Subtítulo</label>
                                <input type="text" id="subtitulo_legal" name="subtitulo_legal" class="form-control"
                                       value="<?= htmlspecialchars((string)$legalData['SUBTITULO'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-12 col-md-2">
                                <label for="estado_legal" class="form-label small fw-bold">Estado</label>
                                <select id="estado_legal" name="estado_legal" class="form-select">
                                    <option value="PUBLICADO" <?= $legalData['ESTADO_PUBLICACION'] === 'PUBLICADO' ? 'selected' : '' ?>>Publicado</option>
                                    <option value="BORRADOR" <?= $legalData['ESTADO_PUBLICACION'] === 'BORRADOR' ? 'selected' : '' ?>>Borrador</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="cuerpo_legal" class="form-label small fw-bold">Contenido *</label>
                            <textarea id="cuerpo_legal" name="cuerpo_legal" rows="10" class="form-control" required><?= htmlspecialchars((string)$legalData['CUERPO'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <button type="submit" class="btn-vino-bd">Guardar documento</button>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</body>
</html>