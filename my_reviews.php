<?php
require __DIR__ . '/includes/app.php';

$user = require_login();
if ($user['role'] === 'admin') {
    redirect('admin/reviews.php');
}

// Përdoruesi sheh vetëm vlerësimet e veta, me çdo status.
$reviews = db_all(
    'SELECT rv.id, rv.rating, rv.comment, rv.status, rv.created_at, rv.updated_at,
            r.id AS restaurant_id, r.name AS restaurant_name, r.city
     FROM reviews rv
     JOIN restaurants r ON r.id = rv.restaurant_id
     WHERE rv.user_id = ?
     ORDER BY COALESCE(rv.updated_at, rv.created_at) DESC',
    [$user['id']]
);

page_header('Vlerësimet e mia', 'my_reviews');
?>
<main id="main" class="wrap narrow page">
    <header class="page-intro">
        <h1>Vlerësimet e mia</h1>
        <p>Vlerësimet shfaqen publikisht pasi i miraton administratori. Çdo ndryshim i kthen në pritje.</p>
    </header>

    <?php if (!$reviews): ?>
        <div class="panel empty-state">
            <p>Ende nuk ke vlerësuar asnjë restorant.</p>
            <a class="btn btn-primary" href="index.php">Shfleto restorantet</a>
        </div>
    <?php else: ?>
        <ul class="my-reviews">
            <?php foreach ($reviews as $review): ?>
                <li class="panel">
                    <div class="review-head">
                        <a class="my-review-title" href="restaurant.php?id=<?= (int) $review['restaurant_id'] ?>"><?= e($review['restaurant_name']) ?></a>
                        <span class="muted"><?= e($review['city']) ?></span>
                        <?= status_badge($review['status']) ?>
                    </div>
                    <div class="review-head">
                        <?= stars($review['rating'], $review['rating'] . ' nga 5 yje') ?>
                        <span class="review-date">
                            <?= e(format_date($review['created_at'])) ?>
                            <?= $review['updated_at'] ? '· ndryshuar më ' . e(format_date($review['updated_at'])) : '' ?>
                        </span>
                    </div>
                    <p><?= nl2br(e($review['comment']), false) ?></p>
                    <div class="actions-left">
                        <a class="btn btn-secondary btn-sm" href="restaurant.php?id=<?= (int) $review['restaurant_id'] ?>#vleresimi-im">Ndrysho</a>
                        <a class="btn btn-delete btn-sm" href="review_delete.php?id=<?= (int) $review['id'] ?>&amp;from=my">Fshi</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php page_footer(); ?>
