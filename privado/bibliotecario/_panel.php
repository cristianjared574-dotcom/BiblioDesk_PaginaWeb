<?php
$enlacesMenu = [
    'inicio.php' => 'Inicio',
    'registros_libros.php' => 'Gestión de libros',
    'ejemplares.php' => 'Gestión de ejemplares',
    'lectores.php' => 'Gestión de lectores',
    'categorias.php' => 'Categorías',
    'autores.php' => 'Autores',
    'editoriales.php' => 'Editoriales',
    'solicitudes.php' => 'Solicitudes, préstamos y devoluciones',
    'reportes.php' => 'Reportes',
    'perfil.php' => 'Mi perfil',
];
$aviso = $_SESSION['bd_aviso'] ?? '';
unset($_SESSION['bd_aviso']);
$regresoLogout = ['regresar' => basename($_SERVER['SCRIPT_NAME'])];
$idRegreso = bd_id($_GET, 'id');
if ($idRegreso) {
    $regresoLogout['id'] = $idRegreso;
}

$estilosPanel = <<<'CSS'
html, body.panel-bibliotecario {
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
.contenido-derecho {
    flex: 1;
    width: 100%;
    min-width: 0;
    display: flex;
    flex-direction: column;
}
.topbar-crema {
    background-color: #f3ead3;
    padding: 0.85rem 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    border-bottom: 1px solid #e5dcc8;
}
.topbar-usuario {
    margin-left: auto;
    font-size: 0.85rem;
    color: #3b2316;
    white-space: nowrap;
}
.main-panel {
    width: 100%;
    flex: 1;
    padding: 2rem 2.25rem;
}
.titulo-serif {
    font-family: Georgia, "Times New Roman", serif;
    color: #241911;
}
.panel-filtro {
    background-color: #f3ead3;
    border-radius: 12px;
    padding: 1.25rem 1.5rem;
    width: 100%;
}
.tarjeta-tabla {
    background-color: #fefdf9;
    border: 1px solid #e9e2d2;
    border-radius: 12px;
    padding: 1.5rem;
    width: 100%;
}
.tabla-bibliodesk thead th {
    background-color: #f3ead3;
    color: #a66a4e;
    font-weight: 600;
    border: none;
    padding: 12px 14px;
}
.tabla-bibliodesk tbody td {
    padding: 14px;
    border-color: #f0e9d8;
    vertical-align: middle;
}
.form-control, .form-select {
    background-color: #fcfaf5;
    border-color: #e6decb;
}
.btn-guinda {
    background-color: #7a1c1c;
    color: #fff;
    border: none;
}
.btn-guinda:hover {
    background-color: #5e1313;
    color: #fff;
}

@media (max-width: 767.98px) {
    .layout-panel {
        flex-direction: column;
    }
    .sidebar-bd {
        width: 100%;
        min-width: 100%;
    }
    .main-panel {
        padding: 1.5rem 1rem;
    }
}

.marca-bibliotecario { font-size: .65rem; letter-spacing: .08em; color: #e8dccb; }
.logo-bibliotecario { width: 56px; height: auto; }
.etiqueta-biblioteca { color: #995a40; letter-spacing: 1px; }
.panel-bibliotecario .btn-crema { background: #f3ead3; color: #2c241e; border: 0; }
.panel-bibliotecario .btn-crema:hover, .panel-bibliotecario .btn-crema:focus-visible { background: #e7d8b5; }
.panel-bibliotecario .form-label { font-size: .875rem; font-weight: 600; }
.panel-bibliotecario .enlace-accion { color: #691b14; }
.tabla-bibliodesk caption { color: #544439; }
.pie-panel {
    background-color: #f3ead3;
    border-top: 1px solid #e5dcc8;
    color: #544439;
}
@media (max-width: 767.98px) {
    .topbar-crema { padding-inline: 1rem; gap: .75rem; }
    .topbar-usuario { white-space: normal; text-align: right; }
    .sidebar-bd nav ul { display: flex; flex-wrap: wrap; gap: .15rem; }
    .tarjeta-tabla, .panel-filtro { padding: 1rem; }
}
CSS;
