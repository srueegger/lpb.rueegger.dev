<?php /** @var int $page @var int $pages @var string $base */ ?>
<?php if ($pages > 1): ?>
<nav class="pagination">
    <?php if ($page > 1): ?><a class="button" href="<?= e($base) ?>?page=<?= $page - 1 ?>">Neuere</a><?php endif; ?>
    <span>Seite <?= e($page) ?> von <?= e($pages) ?></span>
    <?php if ($page < $pages): ?><a class="button" href="<?= e($base) ?>?page=<?= $page + 1 ?>">Ältere</a><?php endif; ?>
</nav>
<?php endif; ?>
