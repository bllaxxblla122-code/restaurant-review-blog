<?php
require __DIR__ . '/../includes/app.php';

require_admin();

// Publikim ose kthim në draft me një klik nga lista.
if (is_post()) {
    verify_csrf();

    $id = to_id($_POST['id'] ?? null);
    $status = post_text('status');

    if (!in_array($status, ['draft', 'published'], true)) {
        flash('Veprim i panjohur.', 'error');
    } elseif ((int) db_value('SELECT COUNT(*) FROM posts WHERE id = ?', [$id]) === 0) {
        flash('Artikulli nuk u gjet.', 'error');
    } else {
        db_run('UPDATE posts SET status = ? WHERE id = ?', [$status, $id]);
        flash($status === 'published'
            ? 'Artikulli u publikua dhe tani e shohin vizitorët.'
            : 'Artikulli u kthye në draft dhe nuk shfaqet më publikisht.');
    }
    redirect('posts.php');
}

$posts = db_all(
    'SELECT p.id, p.title, p.status, p.created_at, r.name AS restaurant_name, u.name AS author_name
     FROM posts p
     JOIN restaurants r ON r.id = p.restaurant_id
     JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC'
);

admin_header('Blogu', 'posts');
?>
<div class="page-head">
    <h1>Artikujt e blogut (<?= count($posts) ?>)</h1>
    <a class="btn btn-primary" href="post_form.php">Shkruaj artikull</a>
</div>

<?php if (!$posts): ?>
    <p class="panel">Nuk ka ende artikuj.</p>
<?php else: ?>
    <table class="list">
        <thead>
            <tr>
                <th>Artikulli</th>
                <th>Statusi</th>
                <th>Data</th>
                <th><span class="sr-only">Veprimet</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td>
                        <strong><?= e($post['title']) ?></strong>
                        <span class="hint"><?= e($post['restaurant_name']) ?> · nga <?= e($post['author_name']) ?></span>
                    </td>
                    <td data-label="Statusi"><?= status_badge($post['status']) ?></td>
                    <td data-label="Data"><?= e(format_date($post['created_at'])) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e(url('post.php?id=' . (int) $post['id'])) ?>">Shiko</a>
                            <a class="btn btn-secondary btn-sm" href="post_form.php?id=<?= (int) $post['id'] ?>">Ndrysho</a>
                            <form method="post" class="inline-form-tight">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                                <?php if ($post['status'] === 'published'): ?>
                                    <input type="hidden" name="status" value="draft">
                                    <button type="submit" class="btn btn-secondary btn-sm">Kthe në draft</button>
                                <?php else: ?>
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit" class="btn btn-primary btn-sm">Publiko</button>
                                <?php endif; ?>
                            </form>
                            <a class="btn btn-delete btn-sm" href="post_delete.php?id=<?= (int) $post['id'] ?>">Fshi</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php admin_footer(); ?>
