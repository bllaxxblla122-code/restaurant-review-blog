<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$isEdit = isset($_GET['id']);
$id = to_id($_GET['id'] ?? null);

$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$cities = db_all('SELECT DISTINCT city FROM restaurants ORDER BY city');

$values = ['name' => '', 'category_id' => 0, 'city' => '', 'address' => '', 'description' => ''];
$currentImage = null;

if ($isEdit) {
    $restaurant = db_one('SELECT category_id, name, city, address, description, image FROM restaurants WHERE id = ?', [$id]);
    if (!$restaurant) {
        flash('Restoranti nuk u gjet.', 'error');
        redirect('restaurants.php');
    }
    $values = [
        'name'        => $restaurant['name'],
        'category_id' => (int) $restaurant['category_id'],
        'city'        => $restaurant['city'],
        'address'     => $restaurant['address'],
        'description' => $restaurant['description'],
    ];
    $currentImage = $restaurant['image'];
}

$errors = [];

if (is_post()) {
    verify_csrf();

    $values = [
        'name'        => post_text('name'),
        'category_id' => to_id($_POST['category_id'] ?? null),
        'city'        => post_text('city'),
        'address'     => post_text('address'),
        'description' => post_text('description'),
    ];
    $removeImage = ($_POST['remove_image'] ?? '') === '1';

    $lengthRules = [
        'name'        => [2, 100, 'Emri duhet të ketë 2 deri në 100 shenja.'],
        'city'        => [2, 60, 'Qyteti duhet të ketë 2 deri në 60 shenja.'],
        'address'     => [3, 150, 'Adresa duhet të ketë 3 deri në 150 shenja.'],
        'description' => [20, 3000, 'Përshkrimi duhet të ketë 20 deri në 3000 shenja.'],
    ];
    foreach ($lengthRules as $field => [$min, $max, $message]) {
        $length = mb_strlen($values[$field]);
        if ($length < $min || $length > $max) {
            $errors[] = $message;
        }
    }
    if ((int) db_value('SELECT COUNT(*) FROM categories WHERE id = ?', [$values['category_id']]) === 0) {
        $errors[] = 'Zgjidh një kategori nga lista.';
    }

    $file = uploaded_file('image');
    $newImage = null;
    if ($file !== null) {
        if ($errors) {
            $errors[] = 'Zgjidhe sërish foton: shfletuesi nuk e mban atë kur formulari kthehet me gabime.';
        } else {
            $imageError = null;
            $newImage = save_image($file, $imageError);
            if ($newImage === null) {
                $errors[] = $imageError;
            }
        }
    }

    if (!$errors) {
        $image = $newImage ?? ($removeImage ? null : $currentImage);
        $data = [$values['category_id'], $values['name'], $values['city'], $values['address'], $values['description'], $image];

        try {
            if ($isEdit) {
                db_run(
                    'UPDATE restaurants SET category_id = ?, name = ?, city = ?, address = ?, description = ?, image = ?
                     WHERE id = ?',
                    [...$data, $id]
                );
            } else {
                db_run(
                    'INSERT INTO restaurants (category_id, name, city, address, description, image)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    $data
                );
            }
        } catch (Throwable $error) {
            delete_image($newImage);
            throw $error;
        }

        if ($currentImage !== null && $currentImage !== $image) {
            delete_image($currentImage);
        }

        flash($isEdit ? 'Ndryshimet u ruajtën.' : 'Restoranti u shtua.');
        redirect('restaurants.php');
    }
}

$title = $isEdit ? 'Ndrysho restorantin' : 'Shto restorant';
admin_header($title, 'restaurants');
?>
<div class="panel medium">
    <h1><?= e($title) ?></h1>

    <?php if (!$categories): ?>
        <p>Fillimisht krijo një kategori.</p>
        <a class="btn btn-primary" href="categories.php">Shko te kategoritë</a>
    <?php else: ?>
        <?php show_errors($errors); ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label class="field">
                <span>Emri</span>
                <input type="text" name="name" value="<?= e($values['name']) ?>" maxlength="100" required>
            </label>
            <label class="field">
                <span>Kategoria</span>
                <select name="category_id" required>
                    <option value="">Zgjidh kategorinë</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"<?= (int) $category['id'] === $values['category_id'] ? ' selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="field-row">
                <label class="field">
                    <span>Qyteti</span>
                    <input type="text" name="city" value="<?= e($values['city']) ?>" maxlength="60" list="city-list" required>
                    <datalist id="city-list">
                        <?php foreach ($cities as $row): ?>
                            <option value="<?= e($row['city']) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </label>
                <label class="field">
                    <span>Adresa</span>
                    <input type="text" name="address" value="<?= e($values['address']) ?>" maxlength="150" required>
                </label>
            </div>
            <label class="field">
                <span>Përshkrimi</span>
                <textarea name="description" rows="7" minlength="20" maxlength="3000" required><?= e($values['description']) ?></textarea>
                <small class="hint">Lër një rresht bosh për paragraf të ri.</small>
            </label>

            <div class="field">
                <label class="field-label" for="image">Fotografia</label>
                <?php if (image_url($currentImage) !== ''): ?>
                    <div class="photo-current">
                        <img src="<?= e(image_url($currentImage)) ?>" alt="Fotoja aktuale">
                        <label class="check">
                            <input type="checkbox" name="remove_image" value="1"> Hiq foton aktuale
                        </label>
                    </div>
                <?php endif; ?>
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= IMAGE_MAX_BYTES ?>">
                <input type="file" id="image" name="image" accept="image/jpeg,image/png">
                <small class="hint">JPG ose PNG, deri në 5 MB.<?= $currentImage ? ' Foto e re zëvendëson atë aktuale.' : '' ?></small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Ruaj ndryshimet' : 'Shto restorantin' ?></button>
                <a class="btn btn-secondary" href="restaurants.php">Anulo</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
