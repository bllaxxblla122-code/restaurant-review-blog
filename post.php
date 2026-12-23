<?php
require __DIR__ . '/includes/app.php';

$post = db_one(
    'SELECT p.id, p.title, p.content, p.status, p.created_at, u.name AS author_name,
            r.id AS restaurant_id, r.name, r.city, r.image, c.name AS category_name,
            s.avg_rating, COALESCE(s.review_count, 0) AS review_count
     FROM posts p
     JOIN users u ON u.id = p.user_id
     JOIN restaurants r ON r.id = p.restaurant_id
     JOIN categories c ON c.id = r.category_id
     ' . APPROVED_STATS_JOIN . '
     WHERE p.id = ?',
    [to_id($_GET['id'] ?? null)]
);

// Draftet nuk ekzistojnë për vizitorët; vetëm admini mund t'i parashikojë.
if (!$post || ($post['status'] !== 'published' && !is_admin())) {
    abort(404, 'Ky artikull nuk ekziston ose nuk është publikuar.');
}

page_header($post['title'], 'blog');
?>
<main id="main" class="wrap narrow page">
    <p class="crumbs"><a href="blog.php">← Të gjithë artikujt</a></p>

    <?php if ($post['status'] !== 'published'): ?>
        <p class="notice">Ky artikull është draft. E sheh vetëm sepse je administrator.
           <a href="admin/post_form.php?id=<?= (int) $post['id'] ?>">Ndryshoje ose publikoje</a>.</p>
    <?php endif; ?>

    <article class="post-article">
        <p class="eyebrow"><?= e($post['name']) ?> · <?= e($post['city']) ?></p>
        <h1><?= e($post['title']) ?></h1>
        <p class="post-meta">Nga <?= e($post['author_name']) ?> · <?= e(format_date($post['created_at'])) ?></p>
        <div class="prose"><?= paragraphs($post['content']) ?></div>
    </article>

    <a class="related" href="restaurant.php?id=<?= (int) $post['restaurant_id'] ?>">
        <?= restaurant_photo($post, 'related-photo') ?>
        <span>
            <span class="eyebrow"><?= e($post['category_name']) ?> · <?= e($post['city']) ?></span>
            <strong><?= e($post['name']) ?></strong>
            <span class="rating-line">
                <?php if ((int) $post['review_count'] > 0): ?>
                    <?= stars($post['avg_rating']) ?> <?= format_rating($post['avg_rating']) ?>
                    <span class="muted">(<?= count_label((int) $post['review_count'], 'vlerësim', 'vlerësime') ?>)</span>
                <?php else: ?>
                    <span class="muted">Ende pa vlerësime</span>
                <?php endif; ?>
            </span>
            <span class="read-more">Shiko restorantin dhe vlerësimet →</span>
        </span>
    </a>
</main>
<?php page_footer(); ?>
