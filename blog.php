<?php
require __DIR__ . '/includes/app.php';

// Vizitorët shohin vetëm artikujt e publikuar.
$posts = db_all(
    "SELECT p.id, p.title, p.content, p.created_at, r.id AS restaurant_id, r.name AS restaurant_name, r.city
     FROM posts p
     JOIN restaurants r ON r.id = p.restaurant_id
     WHERE p.status = 'published'
     ORDER BY p.created_at DESC"
);

page_header('Blogu', 'blog');
?>
<main id="main" class="wrap page">
    <header class="page-intro">
        <h1>Blogu</h1>
        <p>Artikuj dhe vizita nga redaksia për restorantet e portalit.</p>
    </header>

    <?php if (!$posts): ?>
        <p class="panel empty">Ende nuk ka artikuj të publikuar.</p>
    <?php else: ?>
        <ul class="post-list">
            <?php foreach ($posts as $post): ?>
                <li>
                    <article class="post-card">
                        <p class="eyebrow">
                            <a href="restaurant.php?id=<?= (int) $post['restaurant_id'] ?>"><?= e($post['restaurant_name']) ?></a>
                            · <?= e($post['city']) ?>
                        </p>
                        <h2><a href="post.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h2>
                        <p class="post-meta"><?= e(format_date($post['created_at'])) ?></p>
                        <p><?= e(excerpt($post['content'], 190)) ?></p>
                        <a class="read-more" href="post.php?id=<?= (int) $post['id'] ?>">Lexo artikullin<span class="sr-only">: <?= e($post['title']) ?></span> →</a>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php page_footer(); ?>
