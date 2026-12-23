<?php
require __DIR__ . '/../includes/app.php';

require_admin();

$tabs = [
    'pending'  => 'Në pritje',
    'approved' => 'Të miratuara',
    'rejected' => 'Të refuzuara',
    'all'      => 'Të gjitha',
];

if (is_post()) {
    verify_csrf();

    $id = to_id($_POST['id'] ?? null);
    $status = post_text('status');
    $return = post_text('return');

    if (!in_array($status, ['approved', 'rejected'], true)) {
        flash('Veprim i panjohur.', 'error');
    } elseif ((int) db_value('SELECT COUNT(*) FROM reviews WHERE id = ?', [$id]) === 0) {
        flash('Vlerësimi nuk u gjet. Ndoshta përdoruesi e ka fshirë.', 'error');
    } else {
        db_run('UPDATE reviews SET status = ? WHERE id = ?', [$status, $id]);
        flash($status === 'approved'
            ? 'Vlerësimi u miratua dhe tani shfaqet publikisht.'
            : 'Vlerësimi u refuzua dhe nuk shfaqet publikisht.');
    }

    redirect($return === 'dashboard' ? 'index.php' : 'reviews.php?status=' . (isset($tabs[$return]) ? $return : 'pending'));
}

$filter = query_text('status');
if (!isset($tabs[$filter])) {
    $filter = 'pending';
}

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach (db_all('SELECT status, COUNT(*) AS total FROM reviews GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['total'];
}
$counts['all'] = array_sum($counts);

$reviews = db_all(
    'SELECT rv.id, rv.rating, rv.comment, rv.status, rv.created_at, rv.updated_at,
            u.name AS user_name, u.email AS user_email, r.id AS restaurant_id, r.name AS restaurant_name
     FROM reviews rv
     JOIN users u ON u.id = rv.user_id
     JOIN restaurants r ON r.id = rv.restaurant_id
     ' . ($filter !== 'all' ? 'WHERE rv.status = ?' : '') . '
     ORDER BY COALESCE(rv.updated_at, rv.created_at) ' . ($filter === 'pending' ? 'ASC' : 'DESC'),
    $filter !== 'all' ? [$filter] : []
);

admin_header('Vlerësimet', 'reviews');
?>
<h1>Moderimi i vlerësimeve</h1>
<p class="muted">Vetëm vlerësimet e miratuara shfaqen publikisht dhe hyjnë në mesataren e yjeve.</p>

<nav class="tabs" aria-label="Filtro sipas statusit">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="reviews.php?status=<?= e($key) ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>>
            <?= e($label) ?> <span class="tab-count"><?= $counts[$key] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$reviews): ?>
    <p class="panel empty">Nuk ka vlerësime në këtë listë.</p>
<?php else: ?>
    <ul class="mod-cards">
        <?php foreach ($reviews as $review): ?>
            <li class="panel">
                <div class="review-head">
                    <a class="mod-restaurant" href="<?= e(url('restaurant.php?id=' . (int) $review['restaurant_id'])) ?>"><?= e($review['restaurant_name']) ?></a>
                    <?= status_badge($review['status']) ?>
                </div>
                <div class="review-head">
                    <?= stars($review['rating'], $review['rating'] . ' nga 5 yje') ?>
                    <strong><?= e($review['user_name']) ?></strong>
                    <span class="muted"><?= e($review['user_email']) ?></span>
                    <span class="review-date">
                        <?= e(format_date($review['created_at'])) ?>
                        <?= $review['updated_at'] ? '· ndryshuar më ' . e(format_date($review['updated_at'])) : '' ?>
                    </span>
                </div>
                <p><?= nl2br(e($review['comment']), false) ?></p>
                <div class="actions-left">
                    <?= moderation_buttons((int) $review['id'], $review['status'], $filter) ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php admin_footer(); ?>
