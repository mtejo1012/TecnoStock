<div class="heading">
    <div>
        <p class="eyebrow">ORGANIZACIÓN</p>
        <h1>Categorías</h1>
        <p>Clasifica los productos del catálogo.</p>
    </div>
    <a href="?page=category" class="btn btn-primary">+ Nueva categoría</a>
</div>
<section class="panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                    <tr>
                        <td><?=h($r['nombre'])?></td>
                        <td><?=h($r['descripcion'])?></td>
                        <td>
                            <span class="badge <?=$r['estado']?'status-ok':'text-bg-secondary'?>"><?=$r['estado']?'Activa':'Inactiva'?></span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a class="btn btn-outline-primary btn-sm" href="?page=category&id=<?=(int)$r['id_categoria']?>">Editar</a>
                                <form method="post" data-confirm="¿Cambiar el estado de esta categoría?">
                                    <?php token(); ?>
                                    <input type="hidden" name="action" value="toggle_category">
                                    <input type="hidden" name="id_categoria" value="<?=(int)$r['id_categoria']?>">
                                    <button class="btn btn-outline-secondary btn-sm"><?=$r['estado']?'Desactivar':'Activar'?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="4" class="empty">No hay categorías.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</section>
