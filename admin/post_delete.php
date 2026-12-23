<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$id = to_id($_POST['id'] ?? $_GET['id'] ?? null);
$post = db_one(
    'SELECT p.id, p.title, p.status, r.name AS restaurant_name
     FROM posts p
     JOIN restaurants r ON r.id = p.restaurant_id
     WHERE p.id = ?',
    [$id]
);
if (!$post) {
    flash('Artikulli nuk u gjet.', 'error');
    redirect('posts.php');
}

if (is_post()) {
    verify_csrf();
    db_run('DELETE FROM posts WHERE id = ?', [$id]);
    flash('Artikulli u fshi.');
    redirect('posts.php');
}

admin_header('Fshi artikullin', 'posts');
?>
<div class="panel narrow">
    <h1>Ta fshij artikullin?</h1>
    <p><strong><?= e($post['title']) ?></strong></p>
    <p class="muted"><?= e($post['restaurant_name']) ?> · <?= status_badge($post['status']) ?></p>
    <p>Artikulli fshihet përgjithmonë dhe nuk mund të kthehet.</p>
    <form method="post" action="post_delete.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">Po, fshije</button>
            <a class="btn btn-secondary" href="posts.php">Anulo</a>
        </div>
    </form>
</div>
<?php admin_footer(); ?>
