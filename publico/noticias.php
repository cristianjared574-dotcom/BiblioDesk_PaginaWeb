
<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultar noticias activas
$sql = "SELECT TITULO, DESCRIPCION, IMAGEN
        FROM NOTICIA_BIBLIOTECA
        WHERE ESTADO = 'ACTIVO'
        ORDER BY FECHA_REGISTRO DESC";

$resultado = $conexion->query($sql);
$noticias = [];

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $noticias[] = $fila;
    }
}

$grupos = array_chunk($noticias, 3);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioDesk - Noticias</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background: #fcfaf5; color: #2c241e; }
        .navbar-bd, .footer-bd { background: #3b2316; }
        .navbar-bd .nav-link { color: #f5efe6; }
        .navbar-bd .nav-link:hover { color: #d9c49c; }
        .dropdown-menu-bd { background: transparent; border: 0; }
        .dropdown-menu-bd .dropdown-item {
            background: #f3ead3;
            color: #2c241e;
            border-radius: 6px;
            margin-bottom: 5px;
        }
        .tarjeta-noticia {
            background: #fffefa;
            border: 1px solid #e5dfca;
            transition: .2s;
        }
        .tarjeta-noticia:hover {
            transform: translateY(-4px);
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.08);
        }
        .imagen-noticia { height: 180px; object-fit: cover; }
        .footer-bd a { color: #e8dccb; text-decoration: none; }
        .footer-bd a:hover { color: white; text-decoration: underline; }
        .carousel-indicators [data-bs-target] {
            background-color: #3b2316;
        }
        .carousel-control-prev-icon,
        .carousel-control-next-icon {
            background-color: #3b2316;
            border-radius: 50%;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-bd sticky-top px-3 px-md-5 py-3">
    <div class="container-fluid">

        <a class="navbar-brand fw-bold fs-4" href="index.php">BiblioDesk</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#menuPrincipalBD">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="menuPrincipalBD">
            <ul class="navbar-nav align-items-lg-center gap-lg-2">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Inicio</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#"
                       data-bs-toggle="dropdown">¿Quiénes somos?</a>

                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-bd">
                        <li><a class="dropdown-item" href="historia.php">Historia</a></li>
                        <li><a class="dropdown-item" href="mision.php">Misión</a></li>
                        <li><a class="dropdown-item" href="vision.php">Visión</a></li>
                        <li><a class="dropdown-item" href="objetivos.php">Objetivos</a></li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.php#catalogo">Catálogo</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="noticias.php">Noticias</a>
                </li>

                <li class="nav-item ms-lg-2">
                    <a href="../privado/login.php" class="btn btn-light btn-sm fw-semibold px-3">
                        Iniciar sesión
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>


<!-- NOTICIAS -->
<main class="container py-5">

    <div class="mb-4">
        <h1 class="fw-bold">Noticias y actividades</h1>
        <p class="text-muted">
            Un espacio para conocer los eventos, avisos y nuevas lecturas de la biblioteca
        </p>
    </div>

    <?php if (!empty($noticias)): ?>

        <div id="carruselNoticias" class="carousel slide" data-bs-ride="carousel">

            <?php if (count($grupos) > 1): ?>
                <div class="carousel-indicators">
                    <?php foreach ($grupos as $i => $grupo): ?>
                        <button type="button"
                                data-bs-target="#carruselNoticias"
                                data-bs-slide-to="<?= $i ?>"
                                class="<?= $i === 0 ? 'active' : '' ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="carousel-inner pb-5">

                <?php foreach ($grupos as $i => $grupo): ?>

                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <div class="row g-3">

                            <?php foreach ($grupo as $noticia): ?>

                                <div class="col-12 col-md-6 col-lg-4">

                                    <div class="card tarjeta-noticia h-100 p-3 rounded-2">

                                        <?php if (!empty($noticia['IMAGEN'])): ?>

                                            <?php
                                            $imagen = trim($noticia['IMAGEN']);

                                            if (!preg_match('/^(https?:\/\/|\/)/i', $imagen)
                                                && strpos($imagen, '../') !== 0) {
                                                $imagen = '../' . $imagen;
                                            }
                                            ?>

                                            <img src="<?= htmlspecialchars($imagen, ENT_QUOTES, 'UTF-8') ?>"
                                                 class="card-img-top imagen-noticia"
                                                 alt="<?= htmlspecialchars($noticia['TITULO'], ENT_QUOTES, 'UTF-8') ?>">

                                        <?php else: ?>

                                            <div class="imagen-noticia bg-light d-flex align-items-center justify-content-center">
                                                <span class="text-muted">Sin imagen disponible</span>
                                            </div>

                                        <?php endif; ?>

                                        <div class="card-body px-0 pb-0">

                                            <h5 class="card-title fw-bold fs-6 mb-3">
                                                <?= htmlspecialchars($noticia['TITULO'], ENT_QUOTES, 'UTF-8') ?>
                                            </h5>

                                            <p class="card-text text-secondary small mb-0">
                                                <?= nl2br(htmlspecialchars($noticia['DESCRIPCION'], ENT_QUOTES, 'UTF-8')) ?>
                                            </p>

                                        </div>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

            <?php if (count($grupos) > 1): ?>

                <button class="carousel-control-prev" type="button"
                        data-bs-target="#carruselNoticias" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>

                <button class="carousel-control-next" type="button"
                        data-bs-target="#carruselNoticias" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="alert alert-light border text-center py-5">
            <h5>No hay noticias disponibles</h5>
            <p class="text-muted mb-0">
                Próximamente publicaremos nuevas actividades y avisos.
            </p>
        </div>

    <?php endif; ?>

</main>


<!-- FOOTER -->
<footer class="footer-bd text-light py-5 mt-5">
    <div class="container">
        <div class="row g-4">

            <div class="col-12 col-lg-4">
                <h5 class="fw-bold">BiblioDesk</h5>
                <p class="small mb-1">Un espacio para descubrir.</p>
                <p class="small mb-1">Biblioteca Pública Regional</p>
                <p class="small mb-3">Lic. Benito Pablo Juárez García</p>
                <p class="small text-white-50 mb-0">
                    &copy; 2026 BiblioDesk · Proyecto académico UTHH
                </p>
            </div>

            <div class="col-12 col-sm-4 col-lg-2 small d-flex flex-column gap-2">
                <strong>Ayuda y servicios</strong>
                <a href="servicios.php">Servicios</a>
                <a href="preguntas_frecuentes.php">Preguntas frecuentes</a>
            </div>

            <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                <strong>Contacto y ubicación</strong>
                <a href="contacto.php">Contacto</a>
                <a href="ubicacion.php">Ubicación</a>
            </div>

            <div class="col-12 col-sm-4 col-lg-3 small d-flex flex-column gap-2">
                <strong>Información legal</strong>
                <a href="condiciones.php">Condiciones de uso</a>
                <a href="reglamento.php">Reglamento</a>
                <a href="privacidad.php">Aviso de privacidad</a>
            </div>

        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
