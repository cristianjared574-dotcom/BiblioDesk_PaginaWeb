<?php
require_once __DIR__ . '/_acceso.php';

$pagina = 'perfil.php';
$titulo = 'Mi perfil';
$descripcion = 'Administra tus datos de contacto y acceso.';
$error = '';
$str = "SELECT MATRICULA_EMPLEADO, CORREO, TELEFONO, PASSWORD_HASH,
               CONCAT_WS(' ', NOMBRE, APELLIDOP, NULLIF(APELLIDOM, '')) AS NOMBRE_COMPLETO
        FROM EMPLEADO WHERE ID_EMPLEADO = ?";
$empleado = bd_fila($conexion, $str, 'i', $idEmpleado);
if (!$empleado) {
    header('Location: ../logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    bd_validar_csrf();
    $accion = bd_texto($_POST, 'accion');
    try {
        if ($accion === 'contacto') {
            $correo = bd_texto($_POST, 'correo');
            $telefono = bd_texto($_POST, 'telefono');
            $empleado['CORREO'] = $correo;
            $empleado['TELEFONO'] = $telefono;

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || bd_longitud($correo) > 150 ||
                ($telefono !== '' && !preg_match('/^\d{10}$/D', $telefono))) {
                throw new DomainException('Escribe un correo válido y, si agregas teléfono, usa 10 dígitos.');
            }
            $str = "UPDATE EMPLEADO SET CORREO = ?, TELEFONO = NULLIF(?, '') WHERE ID_EMPLEADO = ?";
            bd_consulta($conexion, $str, 'ssi', $correo, $telefono, $idEmpleado);
            bd_aviso('Se guardaron tus datos de contacto.', 'perfil.php');
        }
        if ($accion === 'contrasena') {
            $actual = is_string($_POST['actual'] ?? null) ? $_POST['actual'] : '';
            $nueva = is_string($_POST['nueva'] ?? null) ? $_POST['nueva'] : '';
            $confirmar = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';

            if (!password_verify($actual, $empleado['PASSWORD_HASH'])) {
                throw new DomainException('La contraseña actual es incorrecta.');
            }
            if (!preg_match('/^\S(?:.*\S)?$/usD', $nueva) || bd_longitud($nueva) < 8 ||
                strlen($nueva) > 72 || str_contains($nueva, "\0")) {
                throw new DomainException('Escribe al menos 8 caracteres, hasta 72 bytes y sin espacios al inicio o al final.');
            }
            if ($nueva !== $confirmar) {
                throw new DomainException('La confirmación de contraseña no coincide.');
            }

            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $str = "UPDATE EMPLEADO SET PASSWORD_HASH = ? WHERE ID_EMPLEADO = ? AND BINARY PASSWORD_HASH = ?";
            $actualizados = bd_consulta($conexion, $str, 'sis', $hash, $idEmpleado, $empleado['PASSWORD_HASH']);
            if ($actualizados !== 1) {
                throw new DomainException('La contraseña cambió durante la operación. Vuelve a intentarlo.');
            }
            session_regenerate_id(true);
            bd_aviso('Se actualizó tu contraseña.', 'perfil.php');
        }
        throw new DomainException('Selecciona la operación que quieres guardar.');
    } catch (DomainException $excepcion) {
        $error = $excepcion->getMessage();
    } catch (mysqli_sql_exception $excepcion) {
        $error = $excepcion->getCode() === 1062 ? 'El correo ya está registrado.' : bd_error($excepcion);
    }
}
require __DIR__ . '/_encabezado.php';
?>
<section class="tarjeta-tabla mb-4">
    <h2 class="h3 titulo-serif"><?= bd_e($empleado['NOMBRE_COMPLETO']) ?></h2>
    <p>Matrícula: <?= bd_e($empleado['MATRICULA_EMPLEADO']) ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="correo">Correo electrónico *</label>
                <input class="form-control" type="email" name="correo" id="correo" maxlength="150" required
                       autocomplete="email" value="<?= bd_e($empleado['CORREO']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="telefono">Teléfono</label>
                <input class="form-control" type="tel" name="telefono" id="telefono" maxlength="10" pattern="[0-9]{10}"
                       autocomplete="tel-national" value="<?= bd_e($empleado['TELEFONO']) ?>">
            </div>
        </div>
        <button class="btn btn-guinda mt-3" type="submit" name="accion" value="contacto">Guardar datos</button>
    </form>
</section>

<section class="tarjeta-tabla">
    <h2 class="h3 titulo-serif">Cambiar contraseña</h2>
    <p>Confirma tu contraseña actual para establecer una nueva.</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= bd_e(bd_csrf()) ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="actual">Contraseña actual *</label>
                <input class="form-control" type="password" name="actual" id="actual" autocomplete="current-password" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="nueva">Nueva contraseña *</label>
                <input class="form-control" type="password" name="nueva" id="nueva" autocomplete="new-password" minlength="8" maxlength="72" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="confirmar">Confirmar nueva contraseña *</label>
                <input class="form-control" type="password" name="confirmar" id="confirmar" autocomplete="new-password" minlength="8" maxlength="72" required>
            </div>
        </div>
        <button class="btn btn-guinda mt-3" type="submit" name="accion" value="contrasena">Actualizar contraseña</button>
    </form>
</section>
<?php require __DIR__ . '/_pie.php'; ?>
