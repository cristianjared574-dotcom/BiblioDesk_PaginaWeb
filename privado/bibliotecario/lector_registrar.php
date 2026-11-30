<?php
session_start();

// Candado de seguridad: sesión activa y rol BIBLIOTECARIO
if (empty($_SESSION['admin_id']) || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'BIBLIOTECARIO') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombre = (string)($_SESSION['admin_nombre'] ?? 'Alex');
$rol = strtoupper((string)($_SESSION['rol'] ?? 'BIBLIOTECARIO'));

$idUsuario = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = ($idUsuario > 0);

$matricula = '';
$nombreLector = '';
$apellidoP = '';
$apellidoM = '';
$correo = '';
$telefono = '';
$estado = 'ACTIVO';
$errores = [];

// 1. Si es edición y no viene de POST, consultar datos actuales del lector
if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sqlConsulta = "SELECT MATRICULA_USUARIO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, ESTADO
                    FROM USUARIO
                    WHERE ID_USUARIO = ?
                    LIMIT 1";
    $stmtConsulta = mysqli_prepare($conexion, $sqlConsulta);
    if ($stmtConsulta) {
        mysqli_stmt_bind_param($stmtConsulta, "i", $idUsuario);
        mysqli_stmt_execute($stmtConsulta);
        $resConsulta = mysqli_stmt_get_result($stmtConsulta);
        $fila = $resConsulta ? mysqli_fetch_assoc($resConsulta) : null;
        if ($resConsulta) {
            mysqli_free_result($resConsulta);
        }
        mysqli_stmt_close($stmtConsulta);

        if ($fila) {
            $matricula = (string)($fila['MATRICULA_USUARIO'] ?? '');
            $nombreLector = (string)($fila['NOMBRE'] ?? '');
            $apellidoP = (string)($fila['APELLIDOP'] ?? '');
            $apellidoM = (string)($fila['APELLIDOM'] ?? '');
            $correo = (string)($fila['CORREO'] ?? '');
            $telefono = (string)($fila['TELEFONO'] ?? '');
            $estado = (string)($fila['ESTADO'] ?? 'ACTIVO');
        } else {
            header('Location: lectores.php');
            exit;
        }
    }
}

// 2. Procesar formulario enviado por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = isset($_POST['id_usuario']) && ctype_digit((string)$_POST['id_usuario']) ? (int)$_POST['id_usuario'] : 0;
    if ($idPost > 0) {
        $idUsuario = $idPost;
        $esEdicion = true;
    }

    $matricula = trim((string)($_POST['matricula'] ?? ''));
    $nombreLector = trim((string)($_POST['nombre'] ?? ''));
    $apellidoP = trim((string)($_POST['apellidop'] ?? ''));
    $apellidoM = trim((string)($_POST['apellidom'] ?? ''));
    $correo = trim((string)($_POST['correo'] ?? ''));
    $telefono = trim((string)($_POST['telefono_lector'] ?? ''));
    $estado = strtoupper(trim((string)($_POST['estado'] ?? 'ACTIVO')));

    $password = (string)($_POST['password'] ?? '');
    $confirmarPassword = (string)($_POST['confirmar_password'] ?? '');

    if ($matricula === '') {
        $errores[] = 'El campo Matrícula es obligatorio.';
    }
    if ($nombreLector === '') {
        $errores[] = 'El campo Nombre(s) es obligatorio.';
    }
    if ($apellidoP === '') {
        $errores[] = 'El campo Apellido paterno es obligatorio.';
    }
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }

    // Validación de número de teléfono (opcional, pero si se escribe debe ser válido)
    $digitosTelefono = preg_replace('/\D+/', '', $telefono);
    if ($telefono !== '') {
        if (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $telefono) || strlen($digitosTelefono) < 7 || strlen($digitosTelefono) > 15) {
            $errores[] = 'Ingresa un número de teléfono válido (entre 7 y 15 dígitos).';
        }
    }

    if (!in_array($estado, ['ACTIVO', 'BAJA'], true)) {
        $errores[] = 'Debes seleccionar un Estado válido.';
    }

    if (!$esEdicion) {
        if ($password === '') {
            $errores[] = 'La contraseña temporal es obligatoria.';
        } elseif (strlen($password) < 6) {
            $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
        }
        if ($password !== $confirmarPassword) {
            $errores[] = 'Las contraseñas no coinciden.';
        }
    } elseif ($password !== '' || $confirmarPassword !== '') {
        if (strlen($password) < 6) {
            $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($password !== $confirmarPassword) {
            $errores[] = 'Las contraseñas no coinciden.';
        }
    }

    // 3. Validar duplicados en matrícula o correo
    if (empty($errores)) {
        if ($esEdicion) {
            $sqlDup = "SELECT ID_USUARIO
                       FROM USUARIO
                       WHERE (MATRICULA_USUARIO = ? OR CORREO = ?) AND ID_USUARIO <> ?
                       LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "ssi", $matricula, $correo, $idUsuario);
            }
        } else {
            $sqlDup = "SELECT ID_USUARIO
                       FROM USUARIO
                       WHERE MATRICULA_USUARIO = ? OR CORREO = ?
                       LIMIT 1";
            $stmtDup = mysqli_prepare($conexion, $sqlDup);
            if ($stmtDup) {
                mysqli_stmt_bind_param($stmtDup, "ss", $matricula, $correo);
            }
        }

        if (!empty($stmtDup)) {
            mysqli_stmt_execute($stmtDup);
            $resDup = mysqli_stmt_get_result($stmtDup);
            if ($resDup && mysqli_fetch_assoc($resDup)) {
                $errores[] = 'Ya existe un lector registrado con esa matrícula o correo electrónico.';
            }
            if ($resDup) {
                mysqli_free_result($resDup);
            }
            mysqli_stmt_close($stmtDup);
        }
    }

    // 4. Insertar o actualizar registro
    if (empty($errores)) {
        $apellidoMParam = ($apellidoM !== '') ? $apellidoM : null;
        $telefonoParam = ($telefono !== '') ? $telefono : null;

        if ($esEdicion) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $sqlGuardar = "UPDATE USUARIO
                               SET MATRICULA_USUARIO = ?, NOMBRE = ?, APELLIDOP = ?, APELLIDOM = ?,
                                   CORREO = ?, TELEFONO = ?, PASSWORD_HASH = ?, ESTADO = ?
                               WHERE ID_USUARIO = ?";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param(
                        $stmtGuardar,
                        "ssssssssi",
                        $matricula,
                        $nombreLector,
                        $apellidoP,
                        $apellidoMParam,
                        $correo,
                        $telefonoParam,
                        $hash,
                        $estado,
                        $idUsuario
                    );
                }
            } else {
                $sqlGuardar = "UPDATE USUARIO
                               SET MATRICULA_USUARIO = ?, NOMBRE = ?, APELLIDOP = ?, APELLIDOM = ?,
                                   CORREO = ?, TELEFONO = ?, ESTADO = ?
                               WHERE ID_USUARIO = ?";
                $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
                if ($stmtGuardar) {
                    mysqli_stmt_bind_param(
                        $stmtGuardar,
                        "sssssssi",
                        $matricula,
                        $nombreLector,
                        $apellidoP,
                        $apellidoMParam,
                        $correo,
                        $telefonoParam,
                        $estado,
                        $idUsuario
                    );
                }
            }

            if (!empty($stmtGuardar) && mysqli_stmt_execute($stmtGuardar)) {
                mysqli_stmt_close($stmtGuardar);
                header('Location: lectores.php?mensaje=actualizado');
                exit;
            }

            $errores[] = 'No se pudo actualizar el lector: ' . mysqli_error($conexion);
            if (!empty($stmtGuardar)) {
                mysqli_stmt_close($stmtGuardar);
            }
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sqlGuardar = "INSERT INTO USUARIO
                               (MATRICULA_USUARIO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, PASSWORD_HASH, ESTADO)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtGuardar = mysqli_prepare($conexion, $sqlGuardar);
            if ($stmtGuardar) {
                mysqli_stmt_bind_param(
                    $stmtGuardar,
                    "ssssssss",
                    $matricula,
                    $nombreLector,
                    $apellidoP,
                    $apellidoMParam,
                    $correo,
                    $telefonoParam,
                    $hash,
                    $estado
                );
                if (mysqli_stmt_execute($stmtGuardar)) {
                    mysqli_stmt_close($stmtGuardar);
                    header('Location: lectores.php?mensaje=registrado');
                    exit;
                }

                $errores[] = 'No se pudo registrar el lector: ' . mysqli_error($conexion);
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
    <title>Gestión de lectores - BiblioDesk</title>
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
            <a href="lectores.php" class="sidebar-link activo">Gestión de lectores</a>
            <a href="categorias.php" class="sidebar-link">Categorías</a>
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
            <span class="small fw-semibold">Gestión de lectores</span>
            <span class="small ms-auto text-nowrap">
                <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(strtolower($rol), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </header>

        <main class="flex-grow-1 w-100 p-3 p-md-5">
            <div class="text-uppercase fw-bold small" style="color: #a66a4e; letter-spacing: 1px;">
                BiblioDesk &middot; Biblioteca
            </div>
            <h1 class="font-serif-bd mt-1 mb-1">Gestión de lectores</h1>
            <p class="text-muted mb-4">Consulta y organiza los registros de la biblioteca.</p>

            <div class="bg-white border rounded-3 p-3 p-md-4 w-100" style="border-color: #e9e2d2 !important;">
                <h2 class="h4 font-serif-bd mb-1"><?= $esEdicion ? 'Editar lector' : 'Registro' ?></h2>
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

                <form method="POST" action="lector_registrar.php<?= $esEdicion ? '?id=' . (int)$idUsuario : '' ?>" autocomplete="off">
                    <input type="hidden" name="id_usuario" value="<?= (int)$idUsuario ?>">

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="matricula" class="form-label small fw-bold">Matrícula *</label>
                            <input type="text" name="matricula" id="matricula" class="form-control"
                                   autocomplete="off"
                                   value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="nombre" class="form-label small fw-bold">Nombre(s) *</label>
                            <input type="text" name="nombre" id="nombre" class="form-control"
                                   autocomplete="off"
                                   value="<?= htmlspecialchars($nombreLector, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="apellidop" class="form-label small fw-bold">Apellido paterno *</label>
                            <input type="text" name="apellidop" id="apellidop" class="form-control"
                                   autocomplete="off"
                                   value="<?= htmlspecialchars($apellidoP, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="apellidom" class="form-label small fw-bold">Apellido materno</label>
                            <input type="text" name="apellidom" id="apellidom" class="form-control"
                                   autocomplete="off"
                                   value="<?= htmlspecialchars($apellidoM, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="correo" class="form-label small fw-bold">Correo electrónico *</label>
                            <input type="email" name="correo" id="correo" class="form-control"
                                   autocomplete="off"
                                   value="<?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="telefono_lector" class="form-label small fw-bold">Teléfono</label>
                            <input type="tel" name="telefono_lector" id="telefono_lector" class="form-control"
                                   autocomplete="off" inputmode="tel" maxlength="20" placeholder="Ej. 5512345678"
                                   value="<?= htmlspecialchars($telefono, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="estado" class="form-label small fw-bold">Estado *</label>
                            <select name="estado" id="estado" class="form-select" required>
                                <option value="ACTIVO" <?= $estado === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                                <option value="BAJA" <?= $estado === 'BAJA' ? 'selected' : '' ?>>Baja</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label small fw-bold">
                                Contraseña temporal <?= $esEdicion ? '(opcional)' : '*' ?>
                            </label>
                            <input type="password" name="password" id="password" class="form-control"
                                   autocomplete="new-password"
                                   <?= $esEdicion ? '' : 'required' ?>>
                            <?php if ($esEdicion): ?>
                                <div class="form-text small">Déjalo en blanco para conservar la contraseña actual.</div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="confirmar_password" class="form-label small fw-bold">
                                Confirmar contraseña <?= $esEdicion ? '' : '*' ?>
                            </label>
                            <input type="password" name="confirmar_password" id="confirmar_password" class="form-control"
                                   autocomplete="new-password"
                                   <?= $esEdicion ? '' : 'required' ?>>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-guinda fw-semibold px-4">Guardar</button>
                        <a href="lectores.php" class="btn bg-crema-bd fw-semibold px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const telInput = document.getElementById('telefono_lector');
    const matInput = document.getElementById('matricula');
    if (!telInput) return;

    function limpiarAutocompletadoCruzado() {
        const valorTel = telInput.value.trim();
        const valorMat = matInput ? matInput.value.trim() : '';
        if (valorTel !== '' && valorMat !== '' && valorTel === valorMat) {
            telInput.value = '';
        }
    }

    setTimeout(limpiarAutocompletadoCruzado, 120);
    telInput.addEventListener('change', limpiarAutocompletadoCruzado);
});
</script>
</body>
</html>