<?php
session_start();

// Candado de seguridad: sesión activa y rol BIBLIOTECARIO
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

$idCategoria = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = ($idCategoria > 0);

$claveCategoria = '';
$nombreCategoria = '';
$descripcion = '';
$estado = 'ACTIVO';
$errores = [];

// 1. Si es edición y no viene de POST, consultar categoría actual
if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sqlConsulta = "SELECT CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO FROM CATEGORIA WHERE ID_CATEGORIA = ? LIMIT 1";
    $stmtConsulta = mysqli_prepare($conexion, $sqlConsulta);
    if ($stmtConsulta) {
        mysqli_stmt_bind_param($stmtConsulta, "i", $idCategoria);
        mysqli_stmt_execute($stmtConsulta);
        $resConsulta = mysqli_stmt_get_result($stmtConsulta);
        $fila = $resConsulta ? mysqli_fetch_assoc($resConsulta) : null;
        if ($resConsulta) {
            mysqli_free_result($resConsulta);
        }
        mysqli_stmt_close($stmtConsulta);

        if ($fila) {
            $claveCategoria = (string)($fila['CLAVE_CATEGORIA'] ?? '');
            $nombreCategoria = (string)($fila['NOMBRE_CATEGORIA'] ?? '');
            $descripcion = (string)($fila['DESCRIPCION'] ?? '');
            $estado = (string)($fila['ESTADO'] ?? 'ACTIVO');
        } else {
            header('Location: categorias.php');
            exit;
        }
    }
}

// 2. Procesar formulario enviado por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = isset($_POST['id_categoria']) && ctype_digit((string)$_POST['id_categoria']) ? (int)$_POST['id_categoria'] : 0;
    if ($idPost > 0) {
        $idCategoria = $idPost;
        $esEdicion = true;
    }

    $nombreCategoria = trim((string)($_POST['nombre_categoria'] ?? ''));
    $descripcion = trim((string)($_POST['descripcion'] ?? ''));
    $estado = strtoupper(trim((string)($_POST['estado'] ?? 'ACTIVO')));

    if ($nombreCategoria === '') {
        $errores[] = 'El campo Nombre de categoría es obligatorio.';
    } elseif (mb_strlen($nombreCategoria, 'UTF-8') > 80) {
        $errores[] = 'El nombre de categoría no puede exceder los 80 caracteres.';
    }

    if (mb_strlen($descripcion, 'UTF-8') > 250) {
        $errores[] = 'La descripción no puede exceder los 250 caracteres.';
    }

    if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
        $errores[] = 'Debes seleccionar un Estado válido.';
    }

    // 3. Validar duplicado por nombre de categoría
    if (empty($errores)) {
        if ($esEdicion) {
            $sqlDup = "SELECT ID_CATEGORIA FROM CATEGORIA WHERE NOMBRE_CATEGORIA = ? AND ID_CATEGORIA <> ? LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "si", $nombreCategoria, $idCategoria);
            }
        } else {
            $sqlDup = "SELECT ID_CATEGORIA FROM CATEGORIA WHERE NOMBRE_CATEGORIA = ? LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "s", $nombreCategoria);
            }
        }

        if (!empty($stmtDup)) {
            mysqli_stmt_execute($stmtDup);
            $resDup = mysqli_stmt_get_result($stmtDup);
            if ($resDup && mysqli_fetch_assoc($resDup)) {
                $errores[] = 'Ya existe una categoría registrada con ese nombre.';
            }
            if ($resDup) {
                mysqli_free_result($resDup);
            }
            mysqli_stmt_close($stmtDup);
        }
    }

    // 4. Insertar o actualizar registro
    if (empty($errores)) {
        $descripcionParam = ($descripcion !== '') ? $descripcion : null;

        if ($esEdicion) {
            $sqlGuardar = "UPDATE CATEGORIA SET NOMBRE_CATEGORIA = ?, DESCRIPCION = ?, ESTADO = ? WHERE ID_CATEGORIA = ?";
            $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
            if ($stmtGuardar) {
                mysqli_stmt_bind_param($stmtGuardar, "sssi", $nombreCategoria, $descripcionParam, $estado, $idCategoria);
                if (mysqli_stmt_execute($stmtGuardar)) {
                    mysqli_stmt_close($stmtGuardar);
                    header('Location: categorias.php?mensaje=actualizado');
                    exit;
                }
                $errores[] = 'No se pudo actualizar la categoría: ' . mysqli_error($conexion);
                mysqli_stmt_close($stmtGuardar);
            }
        } else {
            // Generar clave automática CAT001, CAT002...
            $siguienteNum = 1;
            $resMax = mysqli_query($conexion, "SELECT MAX(ID_CATEGORIA) AS ultimo_id FROM CATEGORIA");
            if ($resMax) {
                $filaMax = mysqli_fetch_assoc($resMax);
                if ($filaMax && $filaMax['ultimo_id'] !== null) {
                    $siguienteNum = (int)$filaMax['ultimo_id'] + 1;
                }
                mysqli_free_result($resMax);
            }

            $claveGenerada = 'CAT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
            $stmtClave = mysqli_prepare($conexion, "SELECT ID_CATEGORIA FROM CATEGORIA WHERE CLAVE_CATEGORIA = ? LIMIT 1");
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
                    $claveGenerada = 'CAT' . str_pad((string)$siguienteNum, 3, '0', STR_PAD_LEFT);
                }
                mysqli_stmt_close($stmtClave);
            }

            $sqlGuardar = "INSERT INTO CATEGORIA (CLAVE_CATEGORIA, NOMBRE_CATEGORIA, DESCRIPCION, ESTADO) VALUES (?, ?, ?, ?)";
            $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
            if ($stmtGuardar) {
                mysqli_stmt_bind_param($stmtGuardar, "ssss", $claveGenerada, $nombreCategoria, $descripcionParam, $estado);
                if (mysqli_stmt_execute($stmtGuardar)) {
                    mysqli_stmt_close($stmtGuardar);
                    header('Location: categorias.php?mensaje=registrado');
                    exit;
                }
                $errores[] = 'No se pudo registrar la categoría: ' . mysqli_error($conexion);
                mysqli_stmt_close($stmtGuardar);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de categorías - BiblioDesk</title>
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
            <a href="categorias.php" class="sidebar-link activo">Categorías</a>
            <a href="autores.php" class="sidebar-link">Autores</a>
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
            <span class="small fw-semibold">Gestión de categorías</span>
            <span class="small ms-auto text-nowrap">
                <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(strtolower($rol), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
                BiblioDesk &middot; Biblioteca
            </div>
            <h1 class="font-serif-bd mt-1 mb-1">Gestión de categorías</h1>
            <p class="text-muted mb-4">Consulta y organiza los registros de la biblioteca.</p>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <h2 class="h4 font-serif-bd mb-1"><?= $esEdicion ? 'Editar categoría' : 'Registro' ?></h2>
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

                <form method="POST" action="categoria_registrar.php<?= $esEdicion ? '?id=' . (int)$idCategoria : '' ?>" autocomplete="off">
                    <input type="hidden" name="id_categoria" value="<?= (int)$idCategoria ?>">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="nombre_categoria" class="form-label small fw-bold">Nombre de categoría *</label>
                            <input type="text" name="nombre_categoria" id="nombre_categoria" class="form-control"
                                   maxlength="80" autocomplete="off"
                                   value="<?= htmlspecialchars($nombreCategoria, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <?php if ($esEdicion && $claveCategoria !== ''): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Clave asignada</label>
                                <input type="text" class="form-control"
                                       value="<?= htmlspecialchars($claveCategoria, ENT_QUOTES, 'UTF-8') ?>" readonly>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label for="descripcion" class="form-label small fw-bold">Descripción</label>
                            <input type="text" name="descripcion" id="descripcion" class="form-control"
                                   maxlength="250" autocomplete="off" placeholder="Escribe aquí"
                                   value="<?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="estado" class="form-label small fw-bold">Estado *</label>
                            <select name="estado" id="estado" class="form-select" required>
                                <option value="ACTIVO" <?= $estado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                <option value="INACTIVO" <?= $estado === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-guinda fw-semibold px-4">Guardar</button>
                        <a href="categorias.php" class="btn bg-crema-bd fw-semibold px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>