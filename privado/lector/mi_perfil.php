<?php
session_start();

// Solo entra un lector con sesión activa
if ((!isset($_SESSION['usuario_id']) && !isset($_SESSION['admin_id']))
    || strtoupper((string)($_SESSION['rol'] ?? '')) !== 'LECTOR') {
    header('Location: ../login.php?error=acceso_denegado');
    exit;
}

require_once __DIR__ . '/../../config/conexion.php';

$idUsuario     = (int)($_SESSION['usuario_id'] ?? $_SESSION['admin_id']);
$nombreUsuario = (string)($_SESSION['usuario_nombre'] ?? $_SESSION['admin_nombre'] ?? 'Lector');
$primerNombre  = explode(' ', trim($nombreUsuario))[0];
$alerta        = null;

// Escapa texto para mostrarlo en HTML
function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Imagen de portada (busca en uploads/galeria y uploads/portadas)
function portada($ruta, $titulo) {
    $archivo = basename((string)$ruta);
    foreach (['galeria', 'portadas'] as $carpeta) {
        if ($archivo !== '' && file_exists(__DIR__ . "/../../uploads/$carpeta/$archivo")) {
            return '<img src="../../uploads/' . $carpeta . '/' . e($archivo) . '" alt="Portada de ' . e($titulo) . '" class="portada rounded">';
        }
    }
    return '<div class="portada rounded bg-secondary text-white d-flex align-items-center justify-content-center text-center p-2 small">' . e($titulo) . '</div>';
}
$mensajes = [
    'datos'    => ['tipo' => 'success', 'texto' => 'Tus datos se actualizaron correctamente.'],
    'password' => ['tipo' => 'success', 'texto' => 'Tu contraseña se actualizó correctamente.'],
];
$alerta = $mensajes[$_GET['mensaje'] ?? ''] ?? null;

// Datos actuales del lector
$sql = "SELECT MATRICULA_USUARIO, NOMBRE, APELLIDOP, APELLIDOM, CORREO, TELEFONO, PASSWORD_HASH
        FROM USUARIO WHERE ID_USUARIO = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

$nombreCompleto = trim($usuario['NOMBRE'] . ' ' . $usuario['APELLIDOP'] . ' ' . $usuario['APELLIDOM']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    // --- Guardar correo y teléfono ---
    if ($accion === 'datos') {
        $correo   = trim((string)($_POST['correo'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));

        // ¿Otro usuario ya usa ese correo?
        $sql = "SELECT COUNT(*) AS TOTAL FROM USUARIO WHERE CORREO = ? AND ID_USUARIO <> ?";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, 'si', $correo, $idUsuario);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $alerta = ['tipo' => 'danger', 'texto' => 'Escribe un correo electrónico válido.'];
        } elseif ((int)$fila['TOTAL'] > 0) {
            $alerta = ['tipo' => 'danger', 'texto' => 'Ese correo ya está registrado con otra cuenta.'];
        } else {
            if ($telefono === '') {
                $telefono = null;
            }
            $sql = "UPDATE USUARIO SET CORREO = ?, TELEFONO = ? WHERE ID_USUARIO = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, 'ssi', $correo, $telefono, $idUsuario);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: mi_perfil.php?mensaje=datos');
            exit;
        }
        $usuario['CORREO']   = $correo;
        $usuario['TELEFONO'] = $telefono;
    }

    // --- Cambiar contraseña ---
    if ($accion === 'password') {
        $actual    = (string)($_POST['actual'] ?? '');
        $nueva     = (string)($_POST['nueva'] ?? '');
        $confirmar = (string)($_POST['confirmar'] ?? '');

        // Igual que tu login: acepta texto plano o hash
        $actualOk = ($actual === $usuario['PASSWORD_HASH'] || password_verify($actual, $usuario['PASSWORD_HASH']));

        if (!$actualOk) {
            $alerta = ['tipo' => 'danger', 'texto' => 'La contraseña actual no es correcta.'];
        } elseif (strlen($nueva) < 8) {
            $alerta = ['tipo' => 'danger', 'texto' => 'La nueva contraseña debe tener al menos 8 caracteres.'];
        } elseif ($nueva !== $confirmar) {
            $alerta = ['tipo' => 'danger', 'texto' => 'La confirmación no coincide con la nueva contraseña.'];
        } else {
            $hashNuevo = password_hash($nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE USUARIO SET PASSWORD_HASH = ? WHERE ID_USUARIO = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, 'si', $hashNuevo, $idUsuario);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: mi_perfil.php?mensaje=password');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil - BiblioDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Solo colores de marca y detalles que Bootstrap no trae */
        body { background-color: #fcfaf5; color: #2c241e; }
        h1, h2, h3, h4, h5, h6, .serif { font-family: Georgia, "Times New Roman", serif; }
        h1, h2, h3, h4, h5, h6 { color: #241911; }
        .bg-cafe { background-color: #3b2316; }
        .bg-crema { background-color: #f3ead3; }
        .migas { font-size: 0.7rem; letter-spacing: 0.06em; text-transform: uppercase; font-weight: 700; color: #a2492f; }
        .sidebar-label { font-size: 0.68rem; letter-spacing: 0.08em; font-weight: 700; color: #d7b26d; }
        .portada { width: 100%; aspect-ratio: 2 / 3; object-fit: cover; }
        .nav-pills .nav-link { font-size: 0.88rem; padding: 0.55rem 0.75rem; }
        .nav-pills .nav-link.active { background-color: #691b14; }
        .nav-pills .nav-link:not(.active):hover { background-color: rgba(255, 255, 255, 0.08); }
        .btn-guinda { background-color: #691b14; color: #fff; border: 0; }
        .btn-guinda:hover { background-color: #51130e; color: #fff; }
        .btn-crema { background-color: #f3ead3; color: #2c241e; border: 0; }
        .btn-crema:hover { background-color: #e7d8b5; color: #2c241e; }
        .table thead th { background-color: #f3ead3; }
        .contenido-panel { min-width: 0; }
        .toggler-lector {
            border-color: rgba(245, 239, 230, 0.5);
            padding: 0.35rem 0.6rem;
        }
        .toggler-lector:focus {
            box-shadow: 0 0 0 0.2rem rgba(243, 234, 211, 0.25);
        }
        .toggler-lector .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(245, 239, 230, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2.2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        @media (min-width: 768px) {
            .sidebar-lector { min-height: 100vh; }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0">

        <!-- Menú lateral -->
        <aside class="col-12 col-md-3 col-xl-2 bg-cafe text-white sidebar-lector sticky-top">
            <div class="position-md-sticky top-0 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <a href="inicio.php" class="text-decoration-none text-white d-block px-2">
                        <div class="fw-bold fs-4 serif text-white">BiblioDesk</div>
                        <div class="small" style="font-size: 0.65rem; letter-spacing: 0.08em;">UN ESPACIO PARA DESCUBRIR</div>
                    </a>

                    <button class="navbar-toggler toggler-lector d-md-none" type="button"
                            data-bs-toggle="collapse" data-bs-target="#menuLectorBD"
                            aria-controls="menuLectorBD" aria-expanded="false"
                            aria-label="Alternar menú">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <div class="collapse d-md-block mt-3" id="menuLectorBD">
                    <div class="sidebar-label px-2 mb-2">LECTOR</div>

                    <nav class="nav nav-pills flex-column mb-3">
                        <a href="inicio.php" class="nav-link text-white">Mi cuenta</a>
                        <a href="catalogo.php" class="nav-link text-white">Catálogo</a>
                        <a href="mis_solicitudes.php" class="nav-link text-white">Mis solicitudes</a>
                        <a href="mis_prestamos.php" class="nav-link text-white">Mis préstamos</a>
                        <a href="mi_perfil.php" class="nav-link text-white active">Mi perfil</a>
                    </nav>

                    <a href="../logout.php" class="btn btn-crema btn-sm fw-semibold">Cerrar sesión</a>
                </div>
            </div>
        </aside>

        <!-- Contenido -->
        <div class="col-12 col-md d-flex flex-column contenido-panel">
            <header class="bg-crema d-flex justify-content-between align-items-center px-4 py-3">
                <span class="small text-muted">Mi perfil</span>
                <span class="small"><?= e($nombreUsuario) ?> &middot; lector</span>
            </header>

            <main class="p-4 flex-grow-1">

                <?php if ($alerta): ?>
                    <div class="alert alert-<?= e($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
                        <?= e($alerta['texto']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                <?php endif; ?>

                <div class="migas mb-1">BiblioDesk · Biblioteca</div>
                <h1 class="h2 serif fw-normal mb-1">Mi perfil</h1>
                <p class="text-muted small mb-4">Administra tus datos de contacto y acceso.</p>

                <!-- Datos de contacto -->
                <form method="post" class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <input type="hidden" name="accion" value="datos">

                        <h2 class="h4 serif fw-normal mb-1"><?= e($nombreCompleto) ?></h2>
                        <p class="small text-muted mb-3">Matrícula: <?= e($usuario['MATRICULA_USUARIO']) ?></p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="correo">Correo electrónico *</label>
                                <input type="email" class="form-control" id="correo" name="correo" maxlength="150" value="<?= e($usuario['CORREO']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="telefono">Teléfono</label>
                                <input type="text" class="form-control" id="telefono" name="telefono" maxlength="20" value="<?= e($usuario['TELEFONO']) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-guinda btn-sm fw-semibold">Guardar datos</button>
                    </div>
                </form>

                <!-- Cambiar contraseña -->
                <form method="post" class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <input type="hidden" name="accion" value="password">

                        <h2 class="h4 serif fw-normal mb-1">Cambiar contraseña</h2>
                        <p class="small text-muted mb-3">Confirma tu contraseña actual para establecer una nueva.</p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="actual">Contraseña actual *</label>
                                <input type="password" class="form-control" id="actual" name="actual" autocomplete="current-password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="nueva">Nueva contraseña *</label>
                                <input type="password" class="form-control" id="nueva" name="nueva" minlength="8" autocomplete="new-password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" for="confirmar">Confirmar nueva contraseña *</label>
                                <input type="password" class="form-control" id="confirmar" name="confirmar" minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-guinda btn-sm fw-semibold">Actualizar contraseña</button>
                    </div>
                </form>

            </main>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>