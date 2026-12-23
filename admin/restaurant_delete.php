<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$id = to_id($_POST['id'] ?? $_GET['id'] ?? null);
$restaurant = db_one(
    'SELECT r.id, r.name, r.city, r.image,
            (SELECT COUNT(*) FROM reviews WHERE restaurant_id = r.id) AS review_count,
            (SELECT COUNT(*) FROM posts WHERE restaurant_id = r.id) AS post_count
     FROM restaurants r
     WHERE r.id = ?',
    [$id]
);
if (!$restaurant) {
    flash('Restoranti nuk u gjet.', 'error');
    redirect('restaurants.php');
}

$postCount = (int) $restaurant['post_count'];

if (is_post()) {
    verify_csrf();

    if ($postCount > 0) {
        flash('Restoranti ka artikuj blogu. Fshiji ose lidhi me një restorant tjetër së pari.', 'error');
        redirect('restaurant_delete.php?id=' . $id);
    }

    // Vlerësimet fshihen automatikisht nga ON DELETE CASCADE.
    db_run('DELETE FROM restaurants WHERE id = ?', [$id]);
    delete_image($restaurant['image']);
    flash('Restoranti "' . $restaurant['name'] . '" u fshi bashkë me vlerësimet e tij.');
    redirect('restaurants.php');
}

admin_header('Fshi restorantin', 'restaurants');
?>
<div class="panel narrow">
    <h1>Ta fshij restorantin?</h1>
    <p><strong><?= e($restaurant['name']) ?></strong> <span class="muted">· <?= e($restaurant['city']) ?></span></p>

    <?php if ($postCount > 0): ?>
        <p class="notice">Ky restorant ka <?= count_label($postCount, 'artikull blogu', 'artikuj blogu') ?>.
           Fshiji ose lidhi me një restorant tjetër te <a href="posts.php">Blogu</a>, pastaj provo përsëri.</p>
        <a class="btn btn-secondary" href="restaurants.php">Kthehu</a>
    <?php else: ?>
        <p>Do të fshihen edhe <?= count_label((int) $restaurant['review_count'], 'vlerësim', 'vlerësime') ?> dhe fotografia.
           Veprimi nuk mund të kthehet.</p>
        <form method="post" action="restaurant_delete.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $restaurant['id'] ?>">
            <div class="form-actions">
                <button type="submit" class="btn btn-danger">Po, fshije</button>
                <a class="btn btn-secondary" href="restaurants.php">Anulo</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
