<?php
require __DIR__ . '/_acceso.php';

$pagina = 'autores.php';
$titulo = 'Gestión de autores';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$rutaAccion = 'autor_registrar.php';
$textoAccion = '+ Registrar';

$buscar = bd_texto($_GET, 'buscar');
$estado = strtoupper(bd_texto($_GET, 'estado'));
$estadoValido = in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : '';

$hayFiltro = ($buscar !== '' || $estadoValido !== '');

$mensajes = [
    'registrado'  => ['tipo' => 'success', 'texto' => 'El autor se registró correctamente.'],
    'actualizado' => ['tipo' => 'success', 'texto' => 'Los datos del autor se actualizaron correctamente.'],
];
$alerta = $mensajes[bd_texto($_GET, 'mensaje')] ?? null;

$sql = "SELECT ID_AUTOR, CLAVE_AUTOR, NOMBRE_COMPLETO, NACIONALIDAD, ESTADO FROM AUTOR WHERE 1=1";
$tipos = '';
$params = [];

if ($buscar !== '') {
    $sql .= " AND (
                CLAVE_AUTOR LIKE ?
                OR NOMBRE_COMPLETO LIKE ?
                OR NACIONALIDAD LIKE ?
              )";
    $like = "%{$buscar}%";
    $tipos .= 'sss';
    array_push($params, $like, $like, $like);
}

if ($estadoValido !== '') {
    $sql .= " AND ESTADO = ?";
    $tipos .= 's';
    $params[] = $estadoValido;
}

$sql .= " ORDER BY ID_AUTOR ASC";

$stmt = mysqli_prepare($conexion, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('No se pudo preparar la consulta de autores.');
}

if ($tipos !== '') {
    mysqli_stmt_bind_param($stmt, $tipos, ...$params);
}

mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$autores = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $autores[] = $fila;
    }
    mysqli_free_result($resultado);
}

mysqli_stmt_close($stmt);
require __DIR__ . '/_encabezado.php';
?>
<?php if ($alerta !== null): ?>
    <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> py-2">
        <?= htmlspecialchars($alerta['texto'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form method="GET" action="autores.php" class="panel-filtro mb-4" role="search">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-7 col-lg-8">
            <label for="buscar" class="form-label small fw-bold">Buscar por nombre, código o datos del registro</label>
            <input type="text" name="buscar" id="buscar" class="form-control"
                   value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <label for="estado" class="form-label small fw-bold">Estado</label>
            <select name="estado" id="estado" class="form-select">
                <option value="">Todos</option>
                <option value="ACTIVO" <?= $estadoValido === 'ACTIVO' ? 'selected' : '' ?>>Activo</option>
                <option value="INACTIVO" <?= $estadoValido === 'INACTIVO' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2 col-lg-2 d-grid">
            <button type="submit" class="btn btn-guinda fw-semibold">Buscar</button>
        </div>
    </div>
</form>

<section class="tarjeta-tabla" aria-label="Listado de autores">
    <div class="table-responsive">
        <table class="table tabla-bibliodesk align-middle mb-0">
            <thead class="bg-crema-bd">
                <tr>
                    <th scope="col" class="py-3 px-3 border-0">Clave</th>
                    <th scope="col" class="py-3 px-3 border-0">Autor</th>
                    <th scope="col" class="py-3 px-3 border-0">Nacionalidad</th>
                    <th scope="col" class="py-3 px-3 border-0">Estado</th>
                    <th scope="col" class="py-3 px-3 border-0">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($autores !== []): ?>
                    <?php foreach ($autores as $aut): ?>
                        <tr>
                            <td class="py-3 px-3"><?= htmlspecialchars((string)$aut['CLAVE_AUTOR'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="py-3 px-3"><?= htmlspecialchars((string)$aut['NOMBRE_COMPLETO'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="py-3 px-3"><?= htmlspecialchars((string)($aut['NACIONALIDAD'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="py-3 px-3"><?= htmlspecialchars(ucfirst(strtolower((string)$aut['ESTADO'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="py-3 px-3 text-nowrap">
                                <a href="autor_registrar.php?id=<?= (int)$aut['ID_AUTOR'] ?>"
                                   class="text-decoration-none text-dark">Ver / editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <?= $hayFiltro
                                ? 'No se encontraron autores que coincidan con el filtro.'
                                : 'No hay autores registrados todavía.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
