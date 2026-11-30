<?php
require __DIR__ . '/_acceso.php';

$pagina = 'editoriales.php';
$titulo = 'Gestión de editoriales';
$descripcion = 'Consulta y organiza los registros de la biblioteca.';
$rutaAccion = 'editorial_registrar.php';
$textoAccion = '+ Registrar';
$buscar = bd_texto($_GET, 'buscar');
$estados = ['' => 'Todos', 'ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo'];
$estado = bd_texto($_GET, 'estado');
$estado = isset($estados[$estado]) ? $estado : '';

$str = "SELECT ID_EDITORIAL, NOMBRE_EDITORIAL, PAIS, ESTADO FROM EDITORIAL WHERE 1=1";
$tipos = '';
$parametros = [];
if ($buscar !== '') {
    $str .= " AND (NOMBRE_EDITORIAL LIKE ? OR PAIS LIKE ? OR CAST(ID_EDITORIAL AS CHAR) = ?)";
    $patron = '%' . $buscar . '%';
    $tipos .= 'sss';
    array_push($parametros, $patron, $patron, $buscar);
}
if ($estado !== '') {
    $str .= " AND ESTADO = ?";
    $tipos .= 's';
    $parametros[] = $estado;
}
$str .= " ORDER BY NOMBRE_EDITORIAL, ID_EDITORIAL";

$editoriales = bd_consulta($conexion, $str, $tipos, ...$parametros);
require __DIR__ . '/_encabezado.php';
?>
<form method="get" class="panel-filtro mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md">
            <label for="buscar" class="form-label">Buscar por editorial, país o ID</label>
            <input id="buscar" name="buscar" class="form-control" value="<?= bd_e($buscar) ?>" maxlength="150">
        </div>
        <div class="col-md-3">
            <label for="estado" class="form-label">Estado</label>
            <select id="estado" name="estado" class="form-select">
                <?php foreach ($estados as $valor => $etiqueta): ?>
                    <option value="<?= bd_e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= bd_e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto"><button class="btn btn-guinda" type="submit">Buscar</button></div>
    </div>
</form>

<section class="tarjeta-tabla" aria-label="Editoriales registradas">
    <div class="table-responsive">
        <table class="table tabla-bibliodesk mb-0">
            <thead><tr><th scope="col">Editorial</th><th scope="col">País</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
            <tbody>
            <?php while ($editorial = mysqli_fetch_assoc($editoriales)): ?>
                <tr>
                    <td><?= bd_e($editorial['NOMBRE_EDITORIAL']) ?></td>
                    <td><?= bd_e($editorial['PAIS'] ?: '—') ?></td>
                    <td><?= bd_e($estados[$editorial['ESTADO']]) ?></td>
                    <td><a class="enlace-accion" href="editorial_registrar.php?id=<?= (int) $editorial['ID_EDITORIAL'] ?>">Ver / editar</a></td>
                </tr>
            <?php endwhile; ?>
            <?php if (mysqli_num_rows($editoriales) === 0): ?>
                <tr><td colspan="4">No se encontraron editoriales.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
