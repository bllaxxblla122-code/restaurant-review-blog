<?php
require __DIR__ . '/includes/app.php';

$search = mb_substr(query_text('q'), 0, 100);
$city = query_text('city');
$categoryId = to_id($_GET['category'] ?? null);
$minRating = (int) filter_var($_GET['rating'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 5],
]);

// Renditjet e lejuara. SQL-ja vjen vetëm nga kjo listë, kurrë nga përdoruesi.
$sorts = [
    'rating'  => ['Më të vlerësuarat', 's.avg_rating IS NULL, s.avg_rating DESC, review_count DESC, r.name'],
    'popular' => ['Më të popullarizuarat', 'review_count DESC, s.avg_rating DESC, r.name'],
    'newest'  => ['Më të rejat', 'r.created_at DESC, r.id DESC'],
    'name'    => ['Emri (A–Zh)', 'r.name'],
];
$sort = query_text('sort');
if (!isset($sorts[$sort])) {
    $sort = 'rating';
}

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'r.name LIKE ?';
    $params[] = '%' . addcslashes($search, '%_\\') . '%';
}
if ($city !== '') {
    $where[] = 'r.city = ?';
    $params[] = $city;
}
if ($categoryId > 0) {
    $where[] = 'r.category_id = ?';
    $params[] = $categoryId;
}
if ($minRating > 0) {
    $where[] = 's.avg_rating >= ?';
    $params[] = $minRating;
}

$restaurants = db_all(
    'SELECT r.id, r.name, r.city, r.description, r.image, c.name AS category_name,
            s.avg_rating, COALESCE(s.review_count, 0) AS review_count
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id
     ' . APPROVED_STATS_JOIN . '
     ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
     ORDER BY ' . $sorts[$sort][1],
    $params
);

$cities = db_all('SELECT DISTINCT city FROM restaurants ORDER BY city');
$categories = db_all('SELECT id, name FROM categories ORDER BY name');
$filtered = $search !== '' || $city !== '' || $categoryId > 0 || $minRating > 0;

page_header('Restorantet', 'restaurants');
?>
<section class="hero">
    <div class="wrap">
        <h1>Ku të hamë sot?</h1>
        <p>Zbulo restorante, lexo përshtypjet e vizitorëve dhe ndaj vlerësimin tënd.</p>

        <form class="filters panel" method="get" action="index.php" role="search" aria-label="Kërko dhe filtro restorantet">
            <label class="filter-search">
                <span>Kërko sipas emrit</span>
                <input type="search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="p.sh. Oda e Gjyshes">
            </label>
            <label>
                <span>Qyteti</span>
                <select name="city">
                    <option value="">Të gjitha qytetet</option>
                    <?php foreach ($cities as $row): ?>
                        <option value="<?= e($row['city']) ?>"<?= $row['city'] === $city ? ' selected' : '' ?>><?= e($row['city']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Kategoria</span>
                <select name="category">
                    <option value="">Të gjitha kategoritë</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"<?= (int) $category['id'] === $categoryId ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Vlerësimi</span>
                <select name="rating">
                    <option value="">Çdo vlerësim</option>
                    <?php for ($i = 4; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>"<?= $i === $minRating ? ' selected' : '' ?>>Së paku <?= $i ?> <?= $i === 1 ? 'yll' : 'yje' ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>
                <span>Renditja</span>
                <select name="sort">
                    <?php foreach ($sorts as $key => [$label]): ?>
                        <option value="<?= e($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Kërko</button>
                <?php if ($filtered): ?>
                    <a class="btn btn-secondary" href="index.php">Pastro</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<main id="main" class="wrap page-tight">
    <p class="results-bar">
        <strong><?= count_label(count($restaurants), 'restorant', 'restorante') ?></strong>
        <?= $filtered ? 'sipas kërkimit tënd' : 'në portal' ?>
    </p>

    <?php if (!$restaurants): ?>
        <div class="panel empty-state">
            <p>Asnjë restorant nuk përputhet me kërkimin. Provo me më pak filtra.</p>
            <a class="btn btn-secondary" href="index.php">Shfaqi të gjitha</a>
        </div>
    <?php else: ?>
        <ul class="card-grid">
            <?php foreach ($restaurants as $restaurant): ?>
                <li>
                    <a class="r-card" href="restaurant.php?id=<?= (int) $restaurant['id'] ?>">
                        <?= restaurant_photo($restaurant, 'card-photo') ?>
                        <div class="r-card-body">
                            <p class="eyebrow"><?= e($restaurant['category_name']) ?> · <?= e($restaurant['city']) ?></p>
                            <h2><?= e($restaurant['name']) ?></h2>
                            <p class="rating-line">
                                <?php if ((int) $restaurant['review_count'] > 0): ?>
                                    <?= stars($restaurant['avg_rating']) ?>
                                    <strong><?= format_rating($restaurant['avg_rating']) ?></strong>
                                    <span class="muted">(<?= count_label((int) $restaurant['review_count'], 'vlerësim', 'vlerësime') ?>)</span>
                                <?php else: ?>
                                    <span class="muted">Ende pa vlerësime</span>
                                <?php endif; ?>
                            </p>
                            <p class="r-card-desc"><?= e(excerpt($restaurant['description'], 120)) ?></p>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php page_footer(); ?>
