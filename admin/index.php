<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$stats = db_one(
    "SELECT
        (SELECT COUNT(*) FROM restaurants) AS restaurants,
        (SELECT COUNT(*) FROM posts) AS posts,
        (SELECT COUNT(*) FROM posts WHERE status = 'published') AS published_posts,
        (SELECT COUNT(*) FROM users WHERE role = 'user') AS users,
        (SELECT COUNT(*) FROM reviews WHERE status = 'pending') AS pending_reviews,
        (SELECT COUNT(*) FROM reviews WHERE status = 'approved') AS approved_reviews"
);

$pending = db_all(
    "SELECT rv.id, rv.rating, rv.comment, rv.status, rv.created_at, rv.updated_at,
            u.name AS user_name, r.id AS restaurant_id, r.name AS restaurant_name
     FROM reviews rv
     JOIN users u ON u.id = rv.user_id
     JOIN restaurants r ON r.id = rv.restaurant_id
     WHERE rv.status = 'pending'
     ORDER BY COALESCE(rv.updated_at, rv.created_at)
     LIMIT 5"
);

$top = db_all(
    'SELECT r.id, r.name, r.city, s.avg_rating, s.review_count
     FROM restaurants r
     ' . APPROVED_STATS_JOIN . '
     WHERE s.review_count > 0
     ORDER BY s.avg_rating DESC, s.review_count DESC
     LIMIT 5'
);

admin_header('Paneli', 'dashboard');
?>
<h1>Paneli</h1>

<ul class="stats">
    <li>
        <a class="stat" href="restaurants.php">
            <span class="stat-value"><?= (int) $stats['restaurants'] ?></span>
            <span class="stat-label">Restorante</span>
        </a>
    </li>
    <li>
        <a class="stat" href="posts.php">
            <span class="stat-value"><?= (int) $stats['posts'] ?></span>
            <span class="stat-label">Artikuj blogu</span>
            <span class="stat-note"><?= (int) $stats['published_posts'] ?> të publikuar</span>
        </a>
    </li>
    <li>
        <div class="stat">
            <span class="stat-value"><?= (int) $stats['users'] ?></span>
            <span class="stat-label">Përdorues të regjistruar</span>
        </div>
    </li>
    <li>
        <a class="stat<?= (int) $stats['pending_reviews'] > 0 ? ' stat-alert' : '' ?>" href="reviews.php">
            <span class="stat-value"><?= (int) $stats['pending_reviews'] ?></span>
            <span class="stat-label">Vlerësime në pritje</span>
            <span class="stat-note"><?= (int) $stats['approved_reviews'] ?> të miratuara gjithsej</span>
        </a>
    </li>
</ul>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Presin miratim</h2>
            <a href="reviews.php">Të gjitha →</a>
        </div>
        <?php if (!$pending): ?>
            <p class="empty">Nuk ka vlerësime në pritje.</p>
        <?php else: ?>
            <ul class="mod-list">
                <?php foreach ($pending as $review): ?>
                    <li>
                        <div class="review-head">
                            <strong><?= e($review['user_name']) ?></strong>
                            <span class="muted">për</span>
                            <a href="<?= e(url('restaurant.php?id=' . (int) $review['restaurant_id'])) ?>"><?= e($review['restaurant_name']) ?></a>
                            <?= stars($review['rating'], $review['rating'] . ' nga 5 yje') ?>
                        </div>
                        <p><?= e(excerpt($review['comment'], 160)) ?></p>
                        <div class="actions-left">
                            <?= moderation_buttons((int) $review['id'], $review['status'], 'dashboard') ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Më të vlerësuarat</h2>
        </div>
        <?php if (!$top): ?>
            <p class="empty">Ende nuk ka vlerësime të miratuara.</p>
        <?php else: ?>
            <ol class="top-list">
                <?php foreach ($top as $restaurant): ?>
                    <li>
                        <a href="<?= e(url('restaurant.php?id=' . (int) $restaurant['id'])) ?>"><?= e($restaurant['name']) ?></a>
                        <span class="muted"><?= e($restaurant['city']) ?></span>
                        <span class="top-score"><?= stars($restaurant['avg_rating']) ?> <?= format_rating($restaurant['avg_rating']) ?>
                            <span class="muted">(<?= (int) $restaurant['review_count'] ?>)</span></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php admin_footer(); ?>
