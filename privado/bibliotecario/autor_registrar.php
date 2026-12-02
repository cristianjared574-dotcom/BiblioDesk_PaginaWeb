<?php
session_start();

if (!isset($_SESSION['admin_id']) || ($_SESSION['rol'] ?? '') !== 'BIBLIOTECARIO') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion)) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombre = (string)($_SESSION['admin_nombre'] ?? 'Usuario');
$rol = strtoupper((string)($_SESSION['rol'] ?? 'BIBLIOTECARIO'));

$idAutor = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = ($idAutor > 0);

$claveAutor = '';
$nombreCompleto = '';
$nacionalidad = '';
$estado = 'ACTIVO';
$errores = [];

// Cargar nacionalidades ya registradas en la base de datos
$nacionalidadesBd = [];
$resNac = mysqli_query(
    $conexion,
    "SELECT DISTINCT TRIM(NACIONALIDAD) AS NACIONALIDAD
     FROM AUTOR
     WHERE NACIONALIDAD IS NOT NULL AND TRIM(NACIONALIDAD) <> ''
     ORDER BY TRIM(NACIONALIDAD) ASC"
);
if ($resNac) {
    while ($filaNac = mysqli_fetch_assoc($resNac)) {
        $nacLimpia = trim((string)($filaNac['NACIONALIDAD'] ?? ''));
        if ($nacLimpia !== '' && !in_array($nacLimpia, $nacionalidadesBd, true)) {
            $nacionalidadesBd[] = $nacLimpia;
        }
    }
    mysqli_free_result($resNac);
}

if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sqlConsulta = "SELECT CLAVE_AUTOR, NOMBRE_COMPLETO, NACIONALIDAD, ESTADO FROM AUTOR WHERE ID_AUTOR = ? LIMIT 1";
    $stmtConsulta = mysqli_prepare($conexion, $sqlConsulta);
    if ($stmtConsulta) {
        mysqli_stmt_bind_param($stmtConsulta, "i", $idAutor);
        mysqli_stmt_execute($stmtConsulta);
        $resConsulta = mysqli_stmt_get_result($stmtConsulta);
        $fila = $resConsulta ? mysqli_fetch_assoc($resConsulta) : null;
        if ($resConsulta) {
            mysqli_free_result($resConsulta);
        }
        mysqli_stmt_close($stmtConsulta);

        if ($fila) {
            $claveAutor = (string)($fila['CLAVE_AUTOR'] ?? '');
            $nombreCompleto = (string)($fila['NOMBRE_COMPLETO'] ?? '');
            $nacionalidad = trim((string)($fila['NACIONALIDAD'] ?? ''));
            $estado = (string)($fila['ESTADO'] ?? 'ACTIVO');
        } else {
            header('Location: autores.php');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = isset($_POST['id_autor']) && ctype_digit((string)$_POST['id_autor']) ? (int)$_POST['id_autor'] : 0;
    if ($idPost > 0) {
        $idAutor = $idPost;
        $esEdicion = true;
    }

    $nombreCompleto = trim((string)($_POST['nombre_completo'] ?? ''));
    $nacionalidad = trim((string)($_POST['nacionalidad'] ?? ''));
    $estado = strtoupper(trim((string)($_POST['estado'] ?? 'ACTIVO')));

    if ($nombreCompleto === '') {
        $errores[] = 'El campo Nombre completo es obligatorio.';
    } elseif (mb_strlen($nombreCompleto, 'UTF-8') > 180) {
        $errores[] = 'El nombre completo no puede exceder los 180 caracteres.';
    }

    if (mb_strlen($nacionalidad, 'UTF-8') > 80) {
        $errores[] = 'La nacionalidad no puede exceder los 80 caracteres.';
    }

    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $errores[] = 'Debes seleccionar un Estado válido.';
    }

    if (empty($errores)) {
        if ($esEdicion) {
            $sqlDup = "SELECT ID_AUTOR FROM AUTOR WHERE NOMBRE_COMPLETO = ? AND ID_AUTOR <> ? LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "si", $nombreCompleto, $idAutor);
            }
        } else {
            $sqlDup = "SELECT ID_AUTOR FROM AUTOR WHERE NOMBRE_COMPLETO = ? LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "s", $nombreCompleto);
            }
        }

        if (!empty($stmtDup)) {
            mysqli_stmt_execute($stmtDup);
            $resDup = mysqli_stmt_get_result($stmtDup);
            if ($resDup && mysqli_fetch_assoc($resDup)) {
                $errores[] = 'Ya existe un autor registrado con ese nombre completo.';
            }
            if ($resDup) {
                mysqli_free_result($resDup);
            }
            mysqli_stmt_close($stmtDup);
        }
    }

    // 4. Insertar o actualizar registro
    if (empty($errores)) {
        $nacionalidadParam = ($nacionalidad !== '') ? $nacionalidad : null;

        if ($esEdicion) {
            $sqlGuardar = "UPDATE AUTOR SET NOMBRE_COMPLETO = ?, NACIONALIDAD = ?, ESTADO = ? WHERE ID_AUTOR = ?";
            $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
            if ($stmtGuardar) {
                mysqli_stmt_bind_param($stmtGuardar, "sssi", $nombreCompleto, $nacionalidadParam, $estado, $idAutor);
                if (mysqli_stmt_execute($stmtGuardar)) {
                    mysqli_stmt_close($stmtGuardar);
                    header('Location: autores.php?mensaje=actualizado');
                    exit;
                }
                $errores[] = 'No se pudo actualizar el autor: ' . mysqli_error($conexion);
                mysqli_stmt_close($stmtGuardar);
            }
        } else {
            // Generar clave automática AUT001, AUT002...
            $siguienteNum = 1;
            $resMax = mysqli_query($conexion, "SELECT MAX(ID_AUTOR) AS ultimo_id FROM AUTOR");
            if ($resMax) {
                $filaMax = mysqli_fetch_assoc($resMax);
                if ($filaMax && $filaMax['ultimo_id'] !== null) {
                    $siguienteNum = (int)$filaMax['ultimo_id'] + 1;
                }
                mysqli_free_result($resMax);
            }

            $claveGenerada = 'AUT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
            $stmtClave = mysqli_prepare($conexion, "SELECT ID_AUTOR FROM AUTOR WHERE CLAVE_AUTOR = ? LIMIT 1");
            if ($stmtClave) {
                while (true) {
                    mysqli_stmt_bind_param($stmtClave, "s", $claveGenerada);
                    mysqli_stmt_execute($stmtClave);
                    $resClave = mysqli_stmt_get_result($stmtClave);
                    $existeClave = ($resClave && mysqli_fetch_assoc($resClave));
                    if ($resClave) {
                        mysqli_free_result($resClave);
                    }
                    if (!$existeClave) {
                        break;
                    }
                    $siguienteNum++;
                    $claveGenerada = 'AUT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                }
                mysqli_stmt_close($stmtClave);
            }

            $sqlGuardar = "INSERT INTO AUTOR (CLAVE_AUTOR, NOMBRE_COMPLETO, NACIONALIDAD, ESTADO) VALUES (?, ?, ?, ?)";
            $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
            if ($stmtGuardar) {
                mysqli_stmt_bind_param($stmtGuardar, "ssss", $claveGenerada, $nombreCompleto, $nacionalidadParam, $estado);
                if (mysqli_stmt_execute($stmtGuardar)) {
                    mysqli_stmt_close($stmtGuardar);
                    header('Location: autores.php?mensaje=registrado');
                    exit;
                }
                $errores[] = 'No se pudo registrar el autor: ' . mysqli_error($conexion);
                mysqli_stmt_close($stmtGuardar);
            }
        }
    }
}

if ($nacionalidad !== '' && !in_array($nacionalidad, $nacionalidadesBd, true)) {
    array_unshift($nacionalidadesBd, $nacionalidad);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de autores - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            background-color: #fcfaf5;
            color: #2c241e;
            margin: 0;
            width: 100%;
            min-height: 100vh;
        }
        .layout-panel {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Barra lateral izquierda */
        .sidebar-bd {
            width: 230px;
            min-width: 230px;
            background-color: #3b2316;
            color: #f5efe6;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
        }
        .sidebar-subtitulo {
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            color: #d7b26d;
            font-weight: 700;
            margin: 1.25rem 0 0.6rem 0.5rem;
        }
        .sidebar-link {
            display: block;
            color: #f5efe6;
            text-decoration: none;
            padding: 0.55rem 0.75rem;
            border-radius: 7px;
            font-size: 0.88rem;
            margin-bottom: 0.2rem;
        }
        .sidebar-link:hover,
        .sidebar-link:focus {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.activo {
            background-color: #691b14;
            color: #ffffff;
            font-weight: 600;
        }
        .btn-cerrar-bd {
            background-color: #f3ead3;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.45rem 0.9rem;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 1.25rem;
            width: fit-content;
        }
        .btn-cerrar-bd:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }

        /* Contenedor derecho a pantalla completa */
        .contenido-derecho {
            flex: 1;
            width: 100%;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .font-serif-bd { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .topbar-bd { background-color: #f3ead3; border-bottom: 1px solid #e5dcc8; color: #3b2316; }
        .bg-crema-bd { background-color: #f3ead3; color: #2c241e; }
        .bg-crema-bd:hover { background-color: #e7d8b5; color: #2c241e; }
        .btn-guinda { background-color: #691b14; color: #ffffff; border: none; }
        .btn-guinda:hover,
        .btn-guinda:focus,
        .btn-guinda:active { background-color: #51130e; color: #ffffff; }
        .form-control, .form-select { background-color: #fcfaf5; border-color: #e6decb; }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                width: 100%;
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="layout-panel">
    <!-- Menú lateral -->
    <aside class="sidebar-bd">
        <a href="../../publico/index.php" class="text-decoration-none text-white d-block px-2">
            <div class="fw-bold fs-4 titulo-serif text-white">BiblioDesk</div>
            <div style="font-size: 0.65rem; letter-spacing: 0.08em; color: #e8dccb;">UN ESPACIO PARA DESCUBRIR</div>
        </a>

        <div class="sidebar-subtitulo"><?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?></div>

        <nav aria-label="Navegación de bibliotecario">
            <a href="inicio.php" class="sidebar-link">Inicio</a>
            <a href="registros_libros.php" class="sidebar-link">Gestión de libros</a>
            <a href="ejemplares.php" class="sidebar-link">Gestión de ejemplares</a>
            <a href="lectores.php" class="sidebar-link">Gestión de lectores</a>
            <a href="categorias.php" class="sidebar-link">Categorías</a>
            <a href="autores.php" class="sidebar-link activo">Autores</a>
            <a href="editoriales.php" class="sidebar-link">Editoriales</a>
            <a href="solicitudes.php" class="sidebar-link">Solicitudes</a>
            <a href="prestamos.php" class="sidebar-link">Préstamos y devoluciones</a>
            <a href="reportes.php" class="sidebar-link">Reportes</a>
            <a href="perfil.php" class="sidebar-link">Mi perfil</a>
        </nav>

        <a href="../logout.php" class="btn-cerrar-bd">Cerrar sesión</a>
    </aside>

    <div class="contenido-derecho">
        <header class="topbar-bd sticky-top w-100 px-4 py-2 d-flex align-items-center">
            <span class="small fw-semibold">Gestión de autores</span>
            <span class="small ms-auto text-nowrap">
                <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(strtolower($rol), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
                BiblioDesk &middot; Biblioteca
            </div>
            <h1 class="font-serif-bd mt-1 mb-1">Gestión de autores</h1>
            <p class="text-muted mb-4">Consulta y organiza los registros de la biblioteca.</p>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <h2 class="h4 font-serif-bd mb-1"><?= $esEdicion ? 'Editar autor' : 'Registro' ?></h2>
                <p class="text-muted small mb-4">Los campos con * son obligatorios.</p>

                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger small" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="autor_registrar.php<?= $esEdicion ? '?id=' . (int)$idAutor : '' ?>" autocomplete="off">
                    <input type="hidden" name="id_autor" value="<?= (int)$idAutor ?>">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="nombre_completo" class="form-label small fw-bold">Nombre completo *</label>
                            <input type="text" name="nombre_completo" id="nombre_completo" class="form-control"
                                   maxlength="180" autocomplete="off"
                                   value="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="nacionalidad" class="form-label small fw-bold">Nacionalidad</label>
                            <select name="nacionalidad" id="nacionalidad" class="form-select">
                                <option value="">Selecciona una opción</option>
                                <?php foreach ($nacionalidadesBd as $nacOp): ?>
                                    <option value="<?= htmlspecialchars($nacOp, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $nacionalidad === $nacOp ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nacOp, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="estado" class="form-label small fw-bold">Estado *</label>
                            <select name="estado" id="estado" class="form-select" required>
                                <option value="ACTIVO" <?= $estado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                <option value="INACTIVO" <?= $estado === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>

                        <?php if ($esEdicion && $claveAutor !== ''): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Clave asignada</label>
                                <input type="text" class="form-control"
                                       value="<?= htmlspecialchars($claveAutor, ENT_QUOTES, 'UTF-8') ?>" readonly>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-guinda fw-semibold px-4">Guardar</button>
                        <a href="autores.php" class="btn bg-crema-bd fw-semibold px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>