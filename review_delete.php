<?php
require __DIR__ . '/includes/app.php';

$user = require_login();
$id = to_id($_POST['id'] ?? $_GET['id'] ?? null);
$fromMine = post_text('from') === 'my' || query_text('from') === 'my';

// Kontrolli i pronësisë: kërkohet vlerësimi me këtë id QË I PËRKET përdoruesit të kyçur.
$review = db_one(
    'SELECT rv.id, rv.rating, rv.comment, r.id AS restaurant_id, r.name AS restaurant_name
     FROM reviews rv
     JOIN restaurants r ON r.id = rv.restaurant_id
     WHERE rv.id = ? AND rv.user_id = ?',
    [$id, $user['id']]
);
if (!$review) {
    abort(404, 'Ky vlerësim nuk u gjet ose nuk është yti.');
}

$back = $fromMine ? 'my_reviews.php' : 'restaurant.php?id=' . $review['restaurant_id'];

if (is_post()) {
    verify_csrf();
    db_run('DELETE FROM reviews WHERE id = ? AND user_id = ?', [$review['id'], $user['id']]);
    flash('Vlerësimi u fshi.');
    redirect($back);
}

page_header('Fshi vlerësimin');
?>
<main id="main" class="wrap auth page">
    <div class="panel">
        <h1>Ta fshij vlerësimin?</h1>
        <p>Vlerësimi yt për <strong><?= e($review['restaurant_name']) ?></strong>:</p>
        <blockquote class="quote">
            <?= stars($review['rating'], $review['rating'] . ' nga 5 yje') ?>
            <p><?= nl2br(e($review['comment']), false) ?></p>
        </blockquote>
        <p>Vlerësimi fshihet përgjithmonë dhe nuk mund të kthehet.</p>
        <form method="post" action="review_delete.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
            <input type="hidden" name="from" value="<?= $fromMine ? 'my' : '' ?>">
            <div class="form-actions">
                <button type="submit" class="btn btn-danger">Po, fshije</button>
                <a class="btn btn-secondary" href="<?= e($back) ?>">Anulo</a>
            </div>
        </form>
    </div>
</main>
<?php page_footer(); ?>
