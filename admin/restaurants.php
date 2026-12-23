<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$restaurants = db_all(
    "SELECT r.id, r.name, r.city, r.address, r.image, c.name AS category_name,
            s.avg_rating, COALESCE(s.review_count, 0) AS review_count,
            (SELECT COUNT(*) FROM reviews p WHERE p.restaurant_id = r.id AND p.status = 'pending') AS pending_count
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id
     " . APPROVED_STATS_JOIN . "
     ORDER BY r.name"
);

admin_header('Restorantet', 'restaurants');
?>
<div class="page-head">
    <h1>Restorantet (<?= count($restaurants) ?>)</h1>
    <a class="btn btn-primary" href="restaurant_form.php">Shto restorant</a>
</div>

<?php if (!$restaurants): ?>
    <p class="panel">Nuk ka ende restorante. Shtoje të parin me butonin "Shto restorant".</p>
<?php else: ?>
    <table class="list">
        <thead>
            <tr>
                <th><span class="sr-only">Foto</span></th>
                <th>Restoranti</th>
                <th>Kategoria</th>
                <th>Vlerësimi</th>
                <th><span class="sr-only">Veprimet</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($restaurants as $restaurant): ?>
                <tr>
                    <td class="thumb-cell"><?= restaurant_photo($restaurant, 'thumb') ?></td>
                    <td>
                        <strong><?= e($restaurant['name']) ?></strong>
                        <span class="hint"><?= e($restaurant['address']) ?>, <?= e($restaurant['city']) ?></span>
                    </td>
                    <td data-label="Kategoria"><?= e($restaurant['category_name']) ?></td>
                    <td data-label="Vlerësimi">
                        <?php if ((int) $restaurant['review_count'] > 0): ?>
                            <?= format_rating($restaurant['avg_rating']) ?> ★
                            <span class="muted">(<?= (int) $restaurant['review_count'] ?>)</span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                        <?php if ((int) $restaurant['pending_count'] > 0): ?>
                            <span class="hint"><?= (int) $restaurant['pending_count'] ?> në pritje</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e(url('restaurant.php?id=' . (int) $restaurant['id'])) ?>">Shiko</a>
                            <a class="btn btn-secondary btn-sm" href="restaurant_form.php?id=<?= (int) $restaurant['id'] ?>">Ndrysho</a>
                            <a class="btn btn-delete btn-sm" href="restaurant_delete.php?id=<?= (int) $restaurant['id'] ?>">Fshi</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php admin_footer(); ?>
