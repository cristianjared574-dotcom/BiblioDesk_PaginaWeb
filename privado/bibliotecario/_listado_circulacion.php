<?php
// Variables del listado definidas en solicitudes.php, prestamos.php o reportes.php.
?>
<section class="tarjeta-tabla" aria-label="<?= bd_e($titulo) ?>">
    <div class="table-responsive">
        <table class="table tabla-bibliodesk mb-0">
            <thead><tr>
                <?php foreach ($columnas as $columna): ?>
                    <th scope="col"><?= bd_e($columna) ?></th>
                <?php endforeach; ?>
                <?php if (isset($rutaDetalle)): ?><th scope="col">Acciones</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php while ($fila = mysqli_fetch_assoc($resultado)): ?>
                <tr>
                    <?php foreach ($columnas as $campo => $columna): ?>
                        <td>
                            <?php if ($campo === 'SOLICITUD' && !empty($fila['ID_SOLICITUD'])): ?>
                                <a class="enlace-accion" href="solicitud_detalle.php?id=<?= (int) $fila['ID_SOLICITUD'] ?>"><?= bd_e($fila[$campo]) ?></a>
                            <?php else: ?>
                                <?= bd_e(($campo === 'ESTADO' ? $estadoEtiquetas[$fila[$campo]] : $fila[$campo]) ?? '—') ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <?php if (isset($rutaDetalle)): ?>
                        <td><a class="enlace-accion" href="<?= bd_e($rutaDetalle . '?id=' . (int) $fila['ID']) ?>">Ver detalle</a></td>
                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
            <?php if (mysqli_num_rows($resultado) === 0): ?>
                <tr><td colspan="<?= count($columnas) + (isset($rutaDetalle) ? 1 : 0) ?>">No se encontraron registros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
