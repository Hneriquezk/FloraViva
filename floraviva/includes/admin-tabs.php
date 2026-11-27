<nav class="admin-tabs" aria-label="Seções administrativas">
    <a href="admin.php" <?= ($_GET['secao']??'')!=='usuarios'?'aria-current="page"':'' ?>><?= icon('leaf') ?> Espécies</a>
    <a href="admin.php?secao=usuarios" <?= ($_GET['secao']??'')==='usuarios'?'aria-current="page"':'' ?>><?= icon('user') ?> Usuários</a>
</nav>