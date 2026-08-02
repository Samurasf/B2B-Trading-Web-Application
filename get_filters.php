<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo '<div class="col-12"><div class="catalog-empty-state"><i class="bi bi-lock"></i><h4>Требуется авторизация</h4><p>Войдите в систему, чтобы просматривать ассортимент.</p><a class="btn btn-premium px-4" href="index.php?page=auth">Перейти ко входу</a></div></div>';
    exit;
}

require_once __DIR__ . '/connect.php';
global $db;

$selected_category = trim((string)($_GET['category'] ?? ''));
$selected_type = filter_input(INPUT_GET, 'type', FILTER_VALIDATE_INT) ?: 0;
$selected_brand = trim((string)($_GET['brand'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));

$sql = "SELECT p.*, pt.name_type, pt.category
        FROM products p
        LEFT JOIN product_types pt ON p.id_type = pt.id
        WHERE p.status = 'Продажа'";
$params = [];

if ($selected_category !== '') {
    $sql .= " AND pt.category = :category";
    $params[':category'] = $selected_category;
}
if ($selected_type > 0) {
    $sql .= " AND p.id_type = :type";
    $params[':type'] = $selected_type;
}
if ($selected_brand !== '') {
    $sql .= " AND p.brand = :brand";
    $params[':brand'] = $selected_brand;
}
if ($search !== '') {
    
    
    $sql .= " AND CONCAT_WS(' ', p.name, p.brand, pt.name_type, pt.category, p.packaging) LIKE :search";
    $params[':search'] = "%{$search}%";
}
$sql .= " ORDER BY pt.category, pt.name_type, p.brand, p.name";

try {
    $stmt = $db->dbs->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Catalog filter error: ' . $e->getMessage());
    http_response_code(500);
    echo '<div class="col-12"><div class="catalog-empty-state catalog-empty-state-error"><i class="bi bi-exclamation-triangle"></i><h4>Не удалось загрузить каталог</h4><p>Повторите попытку или обратитесь к администратору.</p></div></div>';
    exit;
}

if (empty($items)) {
    $hasFilters = $selected_category !== '' || $selected_type > 0 || $selected_brand !== '' || $search !== '';
    echo '<div class="col-12"><div class="catalog-empty-state">';
    echo '<div class="catalog-empty-icon"><i class="bi bi-search"></i></div>';
    echo '<h4>' . ($hasFilters ? 'По заданным условиям товаров нет' : 'Каталог пока пуст') . '</h4>';
    echo '<p>' . ($hasFilters ? 'Попробуйте изменить запрос, категорию, тип или бренд.' : 'Товары появятся здесь после добавления в панели администратора.') . '</p>';
    if ($hasFilters) {
        echo '<button type="button" class="btn btn-premium px-4" data-reset-catalog><i class="bi bi-arrow-counterclockwise me-2"></i>Сбросить фильтры</button>';
    }
    echo '</div></div>';
    exit;
}

foreach ($items as $item):
    $chars = json_decode((string)$item['characteristics'], true);
    if (!is_array($chars)) {
        $chars = [];
    }
    $stock = max(0, (int)($item['hranitsya'] ?? 0));
    ?>
    <div class="col">
        <article class="product-card-premium h-100 position-relative d-flex flex-column">
            <div class="position-absolute top-0 start-0 p-2 d-flex flex-column gap-1" style="z-index: 10;">
                <span class="badge pf-badge-category fw-bolder shadow">
                    <?= htmlspecialchars(mb_strtoupper($item['category'] ?? 'Без категории'), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="badge pf-badge-type shadow">
                    <?= htmlspecialchars($item['name_type'] ?? 'Общий', ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="pf-img-wrapper">
                <?php
                $productPhoto = trim((string)($item['photo'] ?? ''));
                if ($productPhoto === '') {
                    $productPhoto = 'classes/images/no-product-photo.png';
                }
                ?>
                <img src="<?= htmlspecialchars($productPhoto, ENT_QUOTES, 'UTF-8') ?>"
                     class="img-fluid pf-img"
                     loading="lazy"
                     onerror="this.onerror=null; this.src='classes/images/no-product-photo.png';"
                     alt="<?= htmlspecialchars(trim(($item['brand'] ?? '') . ' ' . ($item['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="card-body p-3 d-flex flex-column">
                <span class="pf-brand"><?= htmlspecialchars($item['brand'] ?? 'Без бренда', ENT_QUOTES, 'UTF-8') ?></span>
                <h5 class="pf-title"><?= htmlspecialchars($item['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h5>

                <div class="pf-specs">
                    <div class="row g-2">
                        <div class="col-7 pf-spec-label">Вес:</div>
                        <div class="col-5 pf-spec-value"><?= (int)$item['weight'] ?> г</div>

                        <div class="col-7 pf-spec-label">Упаковка:</div>
                        <div class="col-5 pf-spec-value"><?= htmlspecialchars($item['packaging'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>

                        <?php foreach ($chars as $key => $value): ?>
                            <?php if ((string)$value !== ''): ?>
                                <div class="col-7 pf-spec-label"><?= htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8') ?>
                                    :
                                </div>
                                <div class="col-5 pf-spec-value"><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mt-auto d-flex align-items-end justify-content-between gap-3 pt-3 pf-price-row">
                    <div>
                        <span class="pf-price"><?= number_format((float)$item['price'], 2, ',', ' ') ?> ₽</span>
                        <div class="small <?= $stock > 0 ? 'text-success' : 'text-danger' ?> fw-semibold mt-1">
                            <i class="bi <?= $stock > 0 ? 'bi-check-circle' : 'bi-x-circle' ?> me-1"></i>
                            <?= $stock > 0 ? "На складе: {$stock} шт." : 'Нет в наличии' ?>
                        </div>
                    </div>

                </div>
            </div>
        </article>
    </div>
<?php endforeach; ?>