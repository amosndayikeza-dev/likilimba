<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/sidebar.php'; ?>

<?= $content ?? '<p>' . __t('welcome') . '</p>' ?>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

<!-- Scripts supplémentaires définis par les vues -->
<?php if (!empty($scripts)): ?>
    <?= $scripts ?>
<?php endif; ?>
</body>
</html>
