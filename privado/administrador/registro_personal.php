<?php
session_start();

// Candado de seguridad: sesión activa y rol ADMINISTRADOR
if (empty($_SESSION['admin_id']) || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'ADMINISTRADOR') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || mysqli_connect_errno()) {
    http_response_code(500);
    exit('Error de conexión con la base de datos.');
}

mysqli_set_charset($conexion, 'utf8mb4');

$nombreUsuario = (string)($_SESSION['admin_nombre'] ?? 'Administrador');
$rolEtiqueta = strtolower((string)($_SESSION['rol'] ?? 'administrador'));
$idAdminActual = (int)$_SESSION['admin_id'];
$paginaActual = 'cuentas_personal';

$idEmpleado = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = ($idEmpleado > 0);

$valores = [
    'MATRICULA_EMPLEADO' => '',
    'NOMBRE'             => '',
    'APELLIDOP'          => '',
    'APELLIDOM'          => '',
    'CORREO'             => '',
    'TELEFONO'           => '',
    'ROL'                => 'BIBLIOTECARIO',
    'ESTADO'             => 'ACTIVO',
];

$errores = [];

// Cargar datos existentes de EMPLEADO si viene id en edición
if ($esEdicion && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmtCarga = mysqli_prepare(
        $conexion,
        "SELECT ID_EMPLEADO, MATRICULA_EMPLEADO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, ROL, ESTADO
         FROM EMPLEADO
         WHERE ID_EMPLEADO = ? LIMIT 1"
    );
    if ($stmtCarga) {
        mysqli_stmt_bind_param($stmtCarga, "i", $idEmpleado);
        mysqli_stmt_execute($stmtCarga);
        $resCarga = mysqli_stmt_get_result($stmtCarga);
        $empActual = $resCarga ? mysqli_fetch_assoc($resCarga) : null;
        if ($resCarga) {
            mysqli_free_result($resCarga);
        }
        mysqli_stmt_close($stmtCarga);

        if ($empActual) {
            foreach ($valores as $campo => $defecto) {
                if (isset($empActual[$campo]) && $empActual[$campo] !== null) {
                    $valores[$campo] = (string)$empActual[$campo];
                }
            }
        } else {
            header('Location: cuentas_personal.php');
            exit;
        }
    }
}

// Procesar POST (guardar nuevo registro o actualizar existente)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = isset($_POST['id_empleado']) && ctype_digit((string)$_POST['id_empleado']) ? (int)$_POST['id_empleado'] : 0;
    if ($idPost > 0) {
        $idEmpleado = $idPost;
        $esEdicion = true;
    }

    $valores['MATRICULA_EMPLEADO'] = strtoupper(trim((string)($_POST['matricula_empleado'] ?? '')));
    $valores['NOMBRE']             = trim((string)($_POST['nombre'] ?? ''));
    $valores['APELLIDOP']          = trim((string)($_POST['apellidop'] ?? ''));
    $valores['APELLIDOM']          = trim((string)($_POST['apellidom'] ?? ''));
    $valores['CORREO']             = trim((string)($_POST['correo'] ?? ''));
    $valores['TELEFONO']           = trim((string)($_POST['telefono'] ?? ''));
    $valores['ROL']                = strtoupper(trim((string)($_POST['cargo'] ?? 'BIBLIOTECARIO')));
    $valores['ESTADO']             = strtoupper(trim((string)($_POST['estado'] ?? 'ACTIVO')));

    $pass1 = (string)($_POST['password_1'] ?? '');
    $pass2 = (string)($_POST['password_2'] ?? '');

    if ($valores['MATRICULA_EMPLEADO'] === '') {
        $errores[] = 'El campo Matrícula es obligatorio.';
    }
    if ($valores['NOMBRE'] === '') {
        $errores[] = 'El campo Nombre(s) es obligatorio.';
    }
    if ($valores['APELLIDOP'] === '') {
        $errores[] = 'El campo Apellido paterno es obligatorio.';
    }
    if ($valores['CORREO'] === '' || !filter_var($valores['CORREO'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresa un Correo electrónico válido.';
    }
    if (!in_array($valores['ROL'], ['BIBLIOTECARIO', 'ADMINISTRADOR'], true)) {
        $errores[] = 'Selecciona un Cargo válido (BIBLIOTECARIO o ADMINISTRADOR).';
    }
    if (!in_array($valores['ESTADO'], ['ACTIVO', 'BAJA'], true)) {
        $errores[] = 'Selecciona un Estado válido (ACTIVO o BAJA).';
    }
    if ($esEdicion && $idEmpleado === $idAdminActual && $valores['ESTADO'] === 'BAJA') {
        $errores[] = 'No puedes poner en BAJA tu propia cuenta mientras tienes sesión activa.';
    }

    if (!$esEdicion) {
        if ($pass1 === '' || $pass2 === '') {
            $errores[] = 'Completa Contraseña temporal y Confirmar contraseña.';
        } elseif ($pass1 !== $pass2) {
            $errores[] = 'Las contraseñas no coinciden.';
        }
    } else {
        if ($pass1 !== '' || $pass2 !== '') {
            if ($pass1 !== $pass2) {
                $errores[] = 'Las contraseñas nuevas no coinciden.';
            }
        }
    }

    if (empty($errores)) {
        $apellidoMParam = ($valores['APELLIDOM'] !== '') ? $valores['APELLIDOM'] : null;
        $telefonoParam  = ($valores['TELEFONO'] !== '') ? $valores['TELEFONO'] : null;

        if ($esEdicion) {
            if ($pass1 !== '') {
                $hash = password_hash($pass1, PASSWORD_DEFAULT);
                $sql = "UPDATE EMPLEADO
                        SET MATRICULA_EMPLEADO = ?, NOMBRE = ?, APELLIDOP = ?, APELLIDOM = ?,
                            CORREO = ?, TELEFONO = ?, PASSWORD_HASH = ?, ROL = ?, ESTADO = ?
                        WHERE ID_EMPLEADO = ?";
                $stmt = mysqli_prepare($conexion, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssssssi",
                        $valores['MATRICULA_EMPLEADO'],
                        $valores['NOMBRE'],
                        $valores['APELLIDOP'],
                        $apellidoMParam,
                        $valores['CORREO'],
                        $telefonoParam,
                        $hash,
                        $valores['ROL'],
                        $valores['ESTADO'],
                        $idEmpleado
                    );
                }
            } else {
                $sql = "UPDATE EMPLEADO
                        SET MATRICULA_EMPLEADO = ?, NOMBRE = ?, APELLIDOP = ?, APELLIDOM = ?,
                            CORREO = ?, TELEFONO = ?, ROL = ?, ESTADO = ?
                        WHERE ID_EMPLEADO = ?";
                $stmt = mysqli_prepare($conexion, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssssi",
                        $valores['MATRICULA_EMPLEADO'],
                        $valores['NOMBRE'],
                        $valores['APELLIDOP'],
                        $apellidoMParam,
                        $valores['CORREO'],
                        $telefonoParam,
                        $valores['ROL'],
                        $valores['ESTADO'],
                        $idEmpleado
                    );
                }
            }

            if (!empty($stmt)) {
                try {
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: cuentas_personal.php?msg=actualizado');
                        exit;
                    } else {
                        $errores[] = 'No se pudo actualizar: ' . mysqli_stmt_error($stmt);
                    }
                } catch (mysqli_sql_exception $e) {
                    $errores[] = 'Error al actualizar: ' . $e->getMessage();
                }
                mysqli_stmt_close($stmt);
            } else {
                $errores[] = 'Error al preparar la actualización: ' . mysqli_error($conexion);
            }
        } else {
            $hash = password_hash($pass1, PASSWORD_DEFAULT);
            $sql = "INSERT INTO EMPLEADO
                    (MATRICULA_EMPLEADO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, PASSWORD_HASH, ROL, ESTADO)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conexion, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssss",
                    $valores['MATRICULA_EMPLEADO'],
                    $valores['NOMBRE'],
                    $valores['APELLIDOP'],
                    $apellidoMParam,
                    $valores['CORREO'],
                    $telefonoParam,
                    $hash,
                    $valores['ROL'],
                    $valores['ESTADO']
                );
                try {
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: cuentas_personal.php?msg=registrado');
                        exit;
                    } else {
                        $errores[] = 'No se pudo registrar: ' . mysqli_stmt_error($stmt);
                    }
                } catch (mysqli_sql_exception $e) {
                    $errores[] = 'Error al registrar: ' . $e->getMessage();
                }
                mysqli_stmt_close($stmt);
            } else {
                $errores[] = 'Error al preparar el registro: ' . mysqli_error($conexion);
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
    <title><?= $esEdicion ? 'Editar registro' : 'Registro' ?> - Cuentas del personal - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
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

        /* Barra lateral izquierda (fija y unificada) */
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
        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #7c1d18;
            color: #ffffff;
            font-weight: 500;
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

        /* Área principal */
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
            padding: 0.7rem 2.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.86rem;
            color: #5c4938;
        }
        .content-bd {
            padding: 2rem 2.5rem;
            max-width: 1160px;
        }
        .eyebrow-bd {
            font-size: 0.72rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #a45a36;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .title-bd {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2.25rem;
            color: #2c241e;
            margin: 0 0 0.35rem 0;
            line-height: 1.15;
        }
        .subtitle-bd {
            color: #5c4d40;
            font-size: 0.96rem;
            margin-bottom: 1.6rem;
        }

        /* Tarjeta de formulario */
        .form-card-bd {
            background-color: #fcfaf5;
            border: 1px solid #efe7d6;
            border-radius: 12px;
            padding: 2rem 2.25rem;
        }
        .form-card-title {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.75rem;
            color: #2c241e;
            margin: 0 0 0.25rem 0;
        }
        .form-card-note {
            font-size: 0.85rem;
            color: #6b5c4e;
            margin-bottom: 1.5rem;
        }
        .label-bd {
            font-size: 0.86rem;
            font-weight: 600;
            color: #2c241e;
            margin-bottom: 0.4rem;
            display: block;
        }
        .input-bd, .select-bd {
            background-color: #fcfaf5;
            border: 1px solid #e7decb;
            border-radius: 8px;
            padding: 0.65rem 0.9rem;
            font-size: 0.92rem;
            color: #2c241e;
            width: 100%;
        }
        .input-bd:focus, .select-bd:focus {
            outline: none;
            border-color: #8c4a27;
            background-color: #ffffff;
        }
        .btn-guardar-bd {
            background-color: #721712;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 0.55rem 1.25rem;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .btn-guardar-bd:hover {
            background-color: #56100c;
            color: #ffffff;
        }
        .btn-cancelar-bd {
            background-color: #f3e8cf;
            color: #2c241e;
            border: none;
            border-radius: 7px;
            padding: 0.55rem 1.25rem;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cancelar-bd:hover {
            background-color: #e7d8b5;
            color: #2c241e;
        }

        @media (max-width: 767.98px) {
            .layout-panel {
                flex-direction: column;
            }
            .sidebar-bd {
                position: static;
                width: 100%;
                min-width: 100%;
                height: auto;
            }
            .content-bd {
                padding: 1.5rem 1rem;
            }
            .form-card-bd {
                padding: 1.35rem 1.1rem;
            }
        }
    </style>
</head>
<body>
<div class="layout-panel">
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
                <a href="roles_permisos.php" class="sidebar-link <?= $paginaActual === 'roles_permisos' ? 'active' : '' ?>">Roles y permisos</a>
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

    <div class="main-bd">
        <header class="topbar-bd">
            <span>Cuentas del personal</span>
            <span><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <main class="content-bd">
            <div class="eyebrow-bd">BiblioDesk · Biblioteca</div>
            <h1 class="title-bd">Cuentas del personal</h1>
            <p class="subtitle-bd">Consulta y organiza los registros de la biblioteca.</p>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-danger py-2 mb-4">
                    <ul class="mb-0">
                        <?php foreach ($errores as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <section class="form-card-bd">
                <h2 class="form-card-title"><?= $esEdicion ? 'Editar registro' : 'Registro' ?></h2>
                <p class="form-card-note">Los campos con * son obligatorios.</p>

                <form method="POST" action="registro_personal.php<?= $esEdicion ? '?id=' . $idEmpleado : '' ?>">
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="id_empleado" value="<?= $idEmpleado ?>">
                    <?php endif; ?>

                    <!-- Fila 1: Matrícula * | Nombre(s) * -->
                    <div class="row g-4 mb-3">
                        <div class="col-md-6">
                            <label for="matricula_empleado" class="label-bd">Matrícula *</label>
                            <input
                                type="text"
                                id="matricula_empleado"
                                name="matricula_empleado"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['MATRICULA_EMPLEADO'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="nombre" class="label-bd">Nombre(s) *</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['NOMBRE'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <!-- Fila 2: Apellido paterno * | Apellido materno -->
                    <div class="row g-4 mb-3">
                        <div class="col-md-6">
                            <label for="apellidop" class="label-bd">Apellido paterno *</label>
                            <input
                                type="text"
                                id="apellidop"
                                name="apellidop"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['APELLIDOP'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="apellidom" class="label-bd">Apellido materno</label>
                            <input
                                type="text"
                                id="apellidom"
                                name="apellidom"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['APELLIDOM'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>
                    </div>

                    <!-- Fila 3: Correo electrónico * | Teléfono -->
                    <div class="row g-4 mb-3">
                        <div class="col-md-6">
                            <label for="correo" class="label-bd">Correo electrónico *</label>
                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['CORREO'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="telefono" class="label-bd">Teléfono</label>
                            <input
                                type="text"
                                id="telefono"
                                name="telefono"
                                class="input-bd"
                                value="<?= htmlspecialchars($valores['TELEFONO'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>
                    </div>

                    <!-- Fila 4: Cargo * | Estado * -->
                    <div class="row g-4 mb-3">
                        <div class="col-md-6">
                            <label for="cargo" class="label-bd">Cargo *</label>
                            <select id="cargo" name="cargo" class="select-bd" required>
                                <option value="BIBLIOTECARIO" <?= $valores['ROL'] === 'BIBLIOTECARIO' ? 'selected' : '' ?>>BIBLIOTECARIO</option>
                                <option value="ADMINISTRADOR" <?= $valores['ROL'] === 'ADMINISTRADOR' ? 'selected' : '' ?>>ADMINISTRADOR</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="estado" class="label-bd">Estado *</label>
                            <select id="estado" name="estado" class="select-bd" required>
                                <option value="ACTIVO" <?= $valores['ESTADO'] === 'ACTIVO' ? 'selected' : '' ?>>ACTIVO</option>
                                <option value="BAJA" <?= $valores['ESTADO'] === 'BAJA' ? 'selected' : '' ?>>BAJA</option>
                            </select>
                        </div>
                    </div>

                    <!-- Fila 5: Contraseña temporal * | Confirmar contraseña * -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <label for="password_1" class="label-bd">
                                <?= $esEdicion ? 'Contraseña temporal (opcional)' : 'Contraseña temporal *' ?>
                            </label>
                            <input
                                type="password"
                                id="password_1"
                                name="password_1"
                                class="input-bd"
                                <?= $esEdicion ? '' : 'required' ?>
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="password_2" class="label-bd">
                                <?= $esEdicion ? 'Confirmar contraseña (opcional)' : 'Confirmar contraseña *' ?>
                            </label>
                            <input
                                type="password"
                                id="password_2"
                                name="password_2"
                                class="input-bd"
                                <?= $esEdicion ? '' : 'required' ?>
                            >
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-1">
                        <button type="submit" class="btn-guardar-bd">Guardar</button>
                        <a href="cuentas_personal.php" class="btn-cancelar-bd">Cancelar</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>