<?php
require __DIR__ . '/../includes/app.php';

$admin = require_admin();

$isEdit = isset($_GET['id']);
$id = to_id($_GET['id'] ?? null);

$restaurants = db_all('SELECT id, name, city FROM restaurants ORDER BY name');
$statuses = ['draft' => 'Draft (nuk shfaqet publikisht)', 'published' => 'Publikuar'];

$values = ['restaurant_id' => 0, 'title' => '', 'content' => '', 'status' => 'draft'];

if ($isEdit) {
    $post = db_one('SELECT restaurant_id, title, content, status FROM posts WHERE id = ?', [$id]);
    if (!$post) {
        flash('Artikulli nuk u gjet.', 'error');
        redirect('posts.php');
    }
    $values = [
        'restaurant_id' => (int) $post['restaurant_id'],
        'title'         => $post['title'],
        'content'       => $post['content'],
        'status'        => $post['status'],
    ];
}

$errors = [];

if (is_post()) {
    verify_csrf();

    $values = [
        'restaurant_id' => to_id($_POST['restaurant_id'] ?? null),
        'title'         => post_text('title'),
        'content'       => post_text('content'),
        'status'        => post_text('status'),
    ];

    if ((int) db_value('SELECT COUNT(*) FROM restaurants WHERE id = ?', [$values['restaurant_id']]) === 0) {
        $errors[] = 'Zgjidh restorantin për të cilin shkruan artikulli.';
    }
    $titleLength = mb_strlen($values['title']);
    if ($titleLength < 5 || $titleLength > 150) {
        $errors[] = 'Titulli duhet të ketë 5 deri në 150 shenja.';
    }
    $contentLength = mb_strlen($values['content']);
    if ($contentLength < 50 || $contentLength > 10000) {
        $errors[] = 'Përmbajtja duhet të ketë 50 deri në 10000 shenja.';
    }
    if (!isset($statuses[$values['status']])) {
        $errors[] = 'Zgjidh statusin e artikullit.';
    }

    if (!$errors) {
        if ($isEdit) {
            db_run(
                'UPDATE posts SET restaurant_id = ?, title = ?, content = ?, status = ? WHERE id = ?',
                [$values['restaurant_id'], $values['title'], $values['content'], $values['status'], $id]
            );
        } else {
            db_run(
                'INSERT INTO posts (restaurant_id, user_id, title, content, status) VALUES (?, ?, ?, ?, ?)',
                [$values['restaurant_id'], $admin['id'], $values['title'], $values['content'], $values['status']]
            );
        }
        flash($values['status'] === 'published'
            ? 'Artikulli u ruajt dhe është i publikuar.'
            : 'Artikulli u ruajt si draft.');
        redirect('posts.php');
    }
}

$title = $isEdit ? 'Ndrysho artikullin' : 'Shkruaj artikull';
admin_header($title, 'posts');
?>
<div class="panel medium">
    <h1><?= e($title) ?></h1>

    <?php if (!$restaurants): ?>
        <p>Fillimisht shto një restorant.</p>
        <a class="btn btn-primary" href="restaurant_form.php">Shto restorant</a>
    <?php else: ?>
        <?php show_errors($errors); ?>
        <form method="post">
            <?= csrf_field() ?>
            <label class="field">
                <span>Restoranti</span>
                <select name="restaurant_id" required>
                    <option value="">Zgjidh restorantin</option>
                    <?php foreach ($restaurants as $restaurant): ?>
                        <option value="<?= (int) $restaurant['id'] ?>"<?= (int) $restaurant['id'] === $values['restaurant_id'] ? ' selected' : '' ?>>
                            <?= e($restaurant['name']) ?> (<?= e($restaurant['city']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Titulli</span>
                <input type="text" name="title" value="<?= e($values['title']) ?>" minlength="5" maxlength="150" required>
            </label>
            <label class="field">
                <span>Përmbajtja</span>
                <textarea name="content" rows="14" minlength="50" maxlength="10000" required><?= e($values['content']) ?></textarea>
                <small class="hint">Lër një rresht bosh për paragraf të ri.</small>
            </label>
            <fieldset class="field radio-group">
                <legend>Statusi</legend>
                <?php foreach ($statuses as $key => $label): ?>
                    <label class="check">
                        <input type="radio" name="status" value="<?= e($key) ?>"<?= $key === $values['status'] ? ' checked' : '' ?>>
                        <?= e($label) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Ruaj artikullin</button>
                <a class="btn btn-secondary" href="posts.php">Anulo</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
