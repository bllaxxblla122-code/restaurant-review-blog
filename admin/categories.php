<?php
require __DIR__ . '/../includes/app.php';

require_admin();

if (is_post()) {
    verify_csrf();

    $action = post_text('action');
    $id = to_id($_POST['id'] ?? null);

    if ($action === 'delete') {
        $restaurantCount = (int) db_value('SELECT COUNT(*) FROM restaurants WHERE category_id = ?', [$id]);
        if ($restaurantCount > 0) {
            flash('Kategoria ka restorante dhe nuk mund të fshihet. Zhvendosi restorantet në një kategori tjetër së pari.', 'error');
        } elseif (db_run('DELETE FROM categories WHERE id = ?', [$id])->rowCount() > 0) {
            flash('Kategoria u fshi.');
        } else {
            flash('Kategoria nuk u gjet.', 'error');
        }
        redirect('categories.php');
    }

    $name = post_text('name');
    $error = '';

    if ($action !== 'add' && !($action === 'rename' && $id > 0)) {
        $error = 'Veprim i panjohur.';
    } elseif ($name === '') {
        $error = 'Emri i kategorisë nuk mund të jetë bosh.';
    } elseif (mb_strlen($name) > 100) {
        $error = 'Emri i kategorisë mund të ketë më së shumti 100 shenja.';
    } elseif ((int) db_value('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [$name, $action === 'rename' ? $id : 0]) > 0) {
        $error = 'Ekziston tashmë një kategori me këtë emër.';
    }

    if ($error !== '') {
        flash($error, 'error');
    } elseif ($action === 'add') {
        db_run('INSERT INTO categories (name) VALUES (?)', [$name]);
        flash('Kategoria u shtua.');
    } else {
        db_run('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
        flash('Emri i kategorisë u ruajt.');
    }

    redirect('categories.php');
}

$categories = db_all(
    'SELECT c.id, c.name, COUNT(r.id) AS restaurant_count
     FROM categories c
     LEFT JOIN restaurants r ON r.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name'
);

admin_header('Kategoritë', 'categories');
?>
<div class="narrow">
    <h1>Kategoritë</h1>

    <div class="panel">
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" maxlength="100" placeholder="Emri i kategorisë së re"
                   aria-label="Emri i kategorisë së re" required>
            <button type="submit" class="btn btn-primary">Shto kategori</button>
        </form>
    </div>

    <h2>Ndrysho ose fshi</h2>
    <?php if (!$categories): ?>
        <p class="panel">Nuk ka ende kategori.</p>
    <?php else: ?>
        <ul class="category-list panel">
            <?php foreach ($categories as $category): ?>
                <li>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                        <input type="text" name="name" value="<?= e($category['name']) ?>" maxlength="100"
                               aria-label="Emri i kategorisë <?= e($category['name']) ?>" required>
                        <button type="submit" class="btn btn-secondary">Ruaj</button>
                    </form>
                    <div class="category-foot">
                        <span class="hint"><?= count_label((int) $category['restaurant_count'], 'restorant', 'restorante') ?></span>
                        <?php if ((int) $category['restaurant_count'] === 0): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <button type="submit" class="link-danger">Fshi kategorinë<span class="sr-only"> <?= e($category['name']) ?></span></button>
                            </form>
                        <?php else: ?>
                            <span class="hint">Fshihet vetëm kur është bosh</span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
