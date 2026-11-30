<?php
require_once __DIR__ . '/_sesion.php';
header('Cache-Control: no-store');

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$rol = $_SESSION['rol'] ?? '';
$confirmar = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($confirmar || $rol !== 'BIBLIOTECARIO') {
    if ($rol === 'BIBLIOTECARIO') {
        bd_validar_csrf();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
    }
    session_destroy();
    header('Location: login.php', true, $confirmar ? 303 : 302);
    exit;
}

$paginasBibliotecario = [
    'inicio.php', 'registros_libros.php', 'libro_registrar.php', 'ejemplares.php', 'ejemplar_registrar.php',
    'lectores.php', 'lector_registrar.php', 'categorias.php', 'autores.php', 'editoriales.php',
    'editorial_registrar.php', 'solicitudes.php', 'solicitud_detalle.php', 'prestamos.php',
    'prestamo_registrar.php', 'prestamo_detalle.php', 'reportes.php', 'perfil.php',
];
$regresar = $_GET['regresar'] ?? 'inicio.php';
$rutaCancelar = 'bibliotecario/inicio.php';
if (in_array($regresar, $paginasBibliotecario, true)) {
    $rutaCancelar = 'bibliotecario/' . $regresar;
    $idRegreso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idRegreso) {
        $rutaCancelar .= '?id=' . $idRegreso;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Cerrar sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fcfaf5; color: #2c241e; }
        .encabezado-bd { background-color: #3b2316; color: #f5efe6; }
        .tarjeta-sesion {
            max-width: 460px;
            background-color: #fefdf9;
            border: 1px solid #e9e2d2;
            border-radius: 12px;
            padding: clamp(1.25rem, 4vw, 2rem);
        }
        .titulo-serif { font-family: Georgia, "Times New Roman", serif; color: #241911; }
        .btn-guinda { background-color: #7a1c1c; color: #fff; }
        .btn-guinda:hover, .btn-guinda:focus-visible { background-color: #5e1313; color: #fff; }
        .btn-crema { background-color: #f3ead3; color: #2c241e; }
        .btn-crema:hover, .btn-crema:focus-visible { background-color: #e7d8b5; color: #2c241e; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="encabezado-bd py-3">
        <div class="container">
            <a class="text-white fw-bold text-decoration-none" href="bibliotecario/inicio.php">BiblioDesk</a>
        </div>
    </header>
    <main class="container flex-grow-1 py-5">
        <section class="tarjeta-sesion mx-auto" aria-labelledby="tituloCerrarSesion">
            <h1 class="h2 titulo-serif" id="tituloCerrarSesion">¿Cerrar sesión?</h1>
            <p>Volverás al formulario para iniciar sesión.</p>
            <form method="post" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(bd_csrf(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-guinda" type="submit">Confirmar</button>
                <a class="btn btn-crema" href="<?= htmlspecialchars($rutaCancelar, ENT_QUOTES, 'UTF-8') ?>">Cancelar</a>
            </form>
        </section>
    </main>
    <footer class="encabezado-bd py-3">
        <div class="container">
            <p class="small mb-0">BiblioDesk · Proyecto académico</p>
        </div>
    </footer>
</body>
</html>
