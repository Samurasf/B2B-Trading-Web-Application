<?php
if (!isset($_SESSION['id'])) {
    header('Location: index.php?page=auth');
    exit;
}
if ((int)($_SESSION['status'] ?? 0) !== 100) {
    $_SESSION['message'] = ['text' => 'Панель управления доступна только администратору', 'type' => 'danger'];
    header('Location: index.php?page=catalog');
    exit;
}
$allowedAdminSections = ['users', 'products', 'tiptovara', 'suppliers', 'deliveries'];
$adminSection = $_GET['items'] ?? '';
if (!in_array($adminSection, $allowedAdminSections, true)) {
    $adminSection = '';
}
$all_types = $db->dbs->query(
    "SELECT id, name_type, characteristics_template FROM product_types ORDER BY name_type"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="admin-premium-layout d-flex">
    <aside class="glass-sidebar p-4">
        <h3 class="brand-name text-white mb-5"><i class="bi bi-speedometer2 text-coffee me-2"></i>Панель</h3>
        <ul class="nav flex-column gap-2">
            <li class="nav-item">
                <a class="nav-link-premium <?= $adminSection === 'users' ? 'active' : '' ?>"
                   href="index.php?page=admin&items=users">
                    <i class="bi bi-people me-2"></i>Пользователи
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link-premium d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                   href="#productsMenu">
                    <span><i class="bi bi-box-seam me-2"></i>Ассортимент</span><i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse <?= in_array($adminSection, ['products', 'tiptovara'], true) ? 'show' : '' ?>"
                     id="productsMenu">
                    <ul class="nav flex-column ms-3 mt-2 gap-1 sub-nav">
                        <li><a class="sub-link <?= $adminSection === 'products' ? 'active' : '' ?>"
                               href="index.php?page=admin&items=products">Товары</a></li>
                        <li><a class="sub-link <?= $adminSection === 'tiptovara' ? 'active' : '' ?>"
                               href="index.php?page=admin&items=tiptovara">Типы товаров</a></li>
                    </ul>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link-premium d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                   href="#supplyMenu">
                    <span><i class="bi bi-truck me-2"></i>Поставки</span><i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse <?= in_array($adminSection, ['suppliers', 'deliveries'], true) ? 'show' : '' ?>"
                     id="supplyMenu">
                    <ul class="nav flex-column ms-3 mt-2 gap-1 sub-nav">
                        <li><a class="sub-link <?= $adminSection === 'suppliers' ? 'active' : '' ?>"
                               href="index.php?page=admin&items=suppliers">Поставщики</a></li>
                        <li><a class="sub-link <?= $adminSection === 'deliveries' ? 'active' : '' ?>"
                               href="index.php?page=admin&items=deliveries">Поставки</a></li>
                    </ul>
                </div>
            </li>
        </ul>
    </aside>

    <main class="admin-content flex-grow-1 p-4">
        <div class="content-glass-card">
            <?php if ($adminSection === 'users'): ?>
                <?php
                $r = $db->dbs->prepare("SELECT * FROM users ORDER BY fio;");
                $r->execute();
                $users = $r->fetchAll();
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white m-0 fw-light"><i class="bi bi-people text-coffee me-2"></i>Пользователи</h2>
                    <div class="d-flex gap-3">
                        <div class="search-glass">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control-glass admin-table-search"
                                   placeholder="Поиск по всем полям…">
                        </div>
                        <button type="button" class="btn btn-premium shadow-sm" data-bs-toggle="modal"
                                data-bs-target="#addUserModal">
                            <i class="bi bi-plus-lg me-2"></i>Добавить пользователя
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table-premium align-middle mb-0">
                        <thead>
                        <tr>
                            <th width="10%">ID</th>
                            <th width="35%">ФИО</th>
                            <th width="20%">Логин</th>
                            <th width="15%">Роль</th>
                            <th width="20%" class="text-end pe-4">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $res): ?>
                            <tr>
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td class="fw-bold text-white"><?= $res['fio'] ?></td>
                                <td>
                                    <code class="login-badge"><?= $res['login'] ?></code>
                                </td>
                                <td>
                                        <span class="glass-badge <?= $res['status'] == 100 ? 'role-admin' : ($res['status'] == 1 ? 'role-client' : 'role-archive') ?>">
                                            <?php
                                            if ($res['status'] == 100) echo 'Админ';
                                            elseif ($res['status'] == 1) echo 'Представитель';
                                            else echo 'Архив';
                                            ?>
                                        </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <a href="index.php?page=admin&items=users&edit=user&id=<?= (int)$res['id'] ?>"
                                           class="btn-icon-glass me-2 text-decoration-none"
                                           title="Редактировать пользователя и роль"
                                           aria-label="Редактировать пользователя и роль">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <?php if ((int)$res['status'] === 0): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Восстановить пользователя из архива?')">
                                                <input type="hidden" name="action" value="vostUser">
                                                <input type="hidden" name="id" value="<?= (int)$res['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-icon-glass me-2 border-0 bg-transparent" title="Восстановить пользователя" aria-label="Восстановить пользователя"><i class="bi bi-arrow-counterclockwise text-success"></i></button>
                                            </form>
                                        <?php elseif ((int)$res['status'] === 1): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Перенести представителя в архив? Он потеряет доступ к системе.')">
                                                <input type="hidden" name="action" value="arhUser">
                                                <input type="hidden" name="id" value="<?= (int)$res['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-icon-glass me-2 border-0 bg-transparent" title="Перенести представителя в архив" aria-label="Перенести представителя в архив"><i class="bi bi-archive text-danger"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($adminSection === 'products'): ?>
                <?php
                $r = $db->dbs->prepare("SELECT p.*, pt.name_type FROM products p JOIN product_types pt ON p.id_type = pt.id ORDER BY brand;");
                $r->execute();
                $products = $r->fetchAll();
                $r_types = $db->dbs->prepare("SELECT id, name_type, characteristics_template FROM product_types ORDER BY name_type;");
                $r_types->execute();
                $all_types = $r_types->fetchAll();
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white m-0 fw-light">
                        <i class="bi bi-box-seam text-coffee me-2"></i>Товары
                    </h2>
                    <div class="d-flex gap-3">
                        <div class="search-glass">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control-glass admin-table-search"
                                   placeholder="Поиск по товарам…">
                        </div>
                        <button type="button" class="btn btn-premium shadow-sm" data-bs-toggle="modal"
                                data-bs-target="#addProductModal">
                            <i class="bi bi-plus-lg me-1"></i> Добавить товар
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table-premium align-middle mb-0">
                        <thead>
                        <tr>
                            <th width="125">Фото</th>
                            <th width="5%">ID</th>
                            <th width="30%">Наименование / Упаковка</th>
                            <th width="10%">Тип товара</th>
                            <th width="5%">Статус</th>
                            <th width="10%">На складе</th>
                            <th width="10%">Цена</th>
                            <th width="15%" class="text-end pe-4">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $res): ?>
                            <tr>
                                <td>
                                    <div class="pf-img-wrapper">
                                        <?php
                                        $productPhoto = trim((string)($res['photo'] ?? ''));
                                        if ($productPhoto === '') {
                                            $productPhoto = 'classes/images/no-product-photo.png';
                                        }
                                        ?>
                                        <img src="<?= htmlspecialchars($productPhoto, ENT_QUOTES, 'UTF-8') ?>"
                                             class="rounded-3 shadow-sm pf-img"
                                             loading="lazy"
                                             width="125"
                                             height="125"
                                             alt="<?= htmlspecialchars(trim(($res['brand'] ?? '') . ' ' . ($res['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                             onerror="this.onerror=null; this.src='classes/images/no-product-photo.png';">
                                    </div>
                                </td>
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($res['brand']) ?> <?= htmlspecialchars($res['name']) ?></div>
                                    <div class="small" style="color: var(--caramel-drip); opacity: 0.8;">
                                        <?= htmlspecialchars($res['weight'] ?? '0') ?>г
                                        (<?= htmlspecialchars($res['packaging'] ?? '-') ?>)
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-white"><?= htmlspecialchars($res['name_type']) ?></div>
                                </td>
                                <td>
                                    <span class="glass-badge <?= ($res['status'] ?? '') == 'Продажа' ? 'role-client' : 'role-admin' ?>"
                                          style="font-size: 0.7rem;">
                            <?= htmlspecialchars($res['status'] ?? 'Скрыт') ?>
                        </span>
                                </td>
                                <td>
                                    <span class="text-white"><?= $res['hranitsya'] ?> шт.</span>
                                </td>
                                <td>
                                    <code class="login-badge"><?= number_format($res['price'], 0, '.', ' ') ?> ₽</code>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <button type="button"
                                                class="btn-icon-glass me-2 text-decoration-none"
                                                data-bs-toggle="modal"
                                                data-bs-target="#charModal<?= $res['id'] ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <a href="index.php?page=admin&items=products&edit=product&id=<?= $res['id'] ?>"
                                           class="btn-icon-glass text-coffee text-decoration-none">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <?php if (($res['status']) == 'Продажа') { ?>
                                            <form method="POST" class="d-inline" action="index.php?page=admin&items=products">
                                                <input type="hidden" name="action" value="arhProduct">
                                                <input type="hidden" name="id" value="<?= (int)$res['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-icon-glass text-danger ms-2 border-0 bg-transparent" title="Архивировать"><i class="bi bi-archive text-danger"></i></button>
                                            </form>
                                        <?php } else { ?>
                                            <form method="POST" class="d-inline" action="index.php?page=admin&items=products">
                                                <input type="hidden" name="action" value="vostProduct">
                                                <input type="hidden" name="id" value="<?= (int)$res['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-icon-glass text-success ms-2 border-0 bg-transparent" title="Вернуть в продажу"><i class="bi bi-archive text-success"></i></button>
                                            </form>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php
            elseif ($adminSection === 'tiptovara'): ?>
                <?php
                
                $r = $db->dbs->prepare("SELECT * FROM product_types ORDER BY name_type;");
                $r->execute();
                $types = $r->fetchAll();
                ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white m-0 fw-light">
                        <i class="bi bi-tags text-coffee me-2"></i>Типы товара
                    </h2>
                    <div class="d-flex gap-3">
                        <div class="search-glass">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control-glass admin-table-search"
                                   placeholder="Поиск типа...">
                        </div>
                        <button type="button" class="btn btn-premium shadow-sm" data-bs-toggle="modal"
                                data-bs-target="#addProductTypeModal">
                            <i class="bi bi-plus-lg me-2"></i>Добавить тип
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table-premium align-middle mb-0">
                        <thead>
                        <tr>
                            <th width="5%">ID</th>
                            <th width="25%">Название типа</th>
                            <th width="20%">Категория</th>
                            <th width="30%">Шаблон характеристик</th>
                            <th width="20%" class="text-end pe-4">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($types)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">Типы товаров пока не добавлены</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($types as $type): ?>
                                <tr>
                                    <td class="text-muted">#<?= $type['id'] ?></td>
                                    <td>
                                        <div class="fw-bold text-white"><?= htmlspecialchars($type['name_type']) ?></div>
                                    </td>
                                    <td>
                            <span class="glass-badge role-client" style="font-size: 0.75rem;">
                                <?= htmlspecialchars($type['category']) ?>
                            </span>
                                    </td>
                                    <td>
                                        <code class="login-badge" style="font-size: 0.8rem;">
                                            <?= !empty($type['characteristics_template']) ? htmlspecialchars($type['characteristics_template']) : '<span class="opacity-50">не задан</span>' ?>
                                        </code>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="index.php?page=admin&items=tiptovara&edit=type&id=<?= $type['id'] ?>"
                                           class="btn-icon-glass me-2 text-decoration-none">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php
            elseif ($adminSection === 'suppliers'): ?>
                <?php
                $r = $db->dbs->prepare("SELECT * FROM suppliers ORDER BY name;");
                $r->execute();
                $suppliers = $r->fetchAll();
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white m-0 fw-light"><i class="bi bi-truck text-coffee me-2"></i>Поставщики</h2>
                    <div class="d-flex gap-3">

                        <button type="button" class="btn btn-premium shadow-sm" data-bs-toggle="modal"
                                data-bs-target="#addSupplierModal">
                            <i class="bi bi-plus-lg me-2"></i>Добавить поставщика
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table-premium align-middle mb-0">
                        <thead>
                        <tr>
                            <th width="10%">ID</th>
                            <th width="20%">Наименование</th>
                            <th width="20%">Адрес</th>
                            <th width="10%">Телефон</th>
                            <th width="20%">Контактное лицо</th>
                            <th width="15%" class="text-end pe-4">Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $stmt = $db->dbs->query("SELECT * FROM suppliers");
                        while ($res = $stmt->fetch()): ?>
                            <tr>
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td class="fw-bold text-white"><?= $res['name'] ?></td>
                                <td class="text-white small"><?= $res['address'] ?></td>
                                <td>
                                    <code class="login-badge"><?= $res['phone'] ?></code>
                                </td>
                                <td class="text-white small"><?= $res['contact_person'] ?></td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <a href="index.php?page=admin&items=suppliers&edit=supplier&id=<?= $res['id'] ?>"
                                           class="btn-icon-glass me-2 text-decoration-none">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php
            elseif ($adminSection === 'deliveries'): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white m-0 fw-light"><i class="bi bi-box-seam text-coffee me-2"></i>Поставки</h2>
                    <div class="d-flex gap-3">
                        <button type="button" class="btn btn-premium shadow-sm" data-bs-toggle="modal"
                                data-bs-target="#addDeliveryModal">
                            <i class="bi bi-plus-lg me-2"></i>Оформить поставку
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table admin-table-premium align-middle mb-0">
                        <thead>
                        <tr>
                            <th width="10%">ID</th>
                            <th width="30%">Поставщик</th>
                            <th width="25%">Дата поставки</th>
                            <th width="20%">Общая стоимость</th>
                            <th width="5%">Действия</th>
                            <th width="5%" class="text-end pe-4">Детали</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $stmt = $db->dbs->query("SELECT d.*, s.name as supplier_name
                                     FROM deliveries d
                                     JOIN suppliers s ON d.id_supplier = s.id
                                     ORDER BY d.delivery_date DESC");
                        while ($res = $stmt->fetch()): ?>
                            <tr class="supply-row" data-bs-toggle="collapse" data-bs-target="#sostav<?= $res['id'] ?>"
                                style="cursor: pointer;">
                                <td class="text-muted">#<?= $res['id'] ?></td>
                                <td class="fw-bold text-white"><?= $res['supplier_name'] ?></td>
                                <td>
                                    <span class="text-white-50"><?= date('d.m.Y', strtotime($res['delivery_date'])) ?></span>
                                </td>
                                <td>
                                    <code class="login-badge"><?= number_format($res['total_sum'], 2, '.', ' ') ?>
                                        ₽</code>
                                </td>
                                <td>
                                    <div class="btn-group">

                                        <a href="index.php?page=admin&items=deliveries&edit_delivery=<?= $res['id'] ?>"
                                           class="btn-icon-glass me-2 text-decoration-none">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <a href="export/export_prihod.php?id=<?= $res['id'] ?>"
                                           class="btn-icon-glass me-2 text-decoration-none"
                                           title="Приходная накладная">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <i class="bi bi-chevron-down text-caramel"></i>
                                </td>
                            </tr>

                            <tr class="collapse" id="sostav<?= $res['id'] ?>">
                                <td colspan="5" class="p-0 border-0">
                                    <div class="bg-dark-glass p-4 mx-3 mb-3 rounded-4 shadow-inner">
                                        <h6 class="text-caramel small fw-bold text-uppercase mb-3">Состав поставки:</h6>
                                        <table class="table table-sm table-borderless text-white-50 mb-0">
                                            <thead>
                                            <tr class="border-bottom border-secondary">
                                                <th class="pb-2">Товар</th>
                                                <th class="pb-2">Количество</th>
                                                <th class="pb-2">Цена за ед.</th>
                                                <th class="pb-2">Итого</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            
                                            $stmt_sostav = $db->dbs->prepare("SELECT di.*, p.brand, p.name, p.weight
                                                                  FROM delivery_items di
                                                                  JOIN products p ON di.id_product = p.id
                                                                  WHERE di.id_delivery = :id");
                                            $stmt_sostav->execute([':id' => $res['id']]);
                                            while ($item = $stmt_sostav->fetch()): ?>
                                                <tr>
                                                    <td class="py-2 text-white">
                                                        <?= htmlspecialchars(trim($item['brand'] . ' ' . $item['name']), ENT_QUOTES, 'UTF-8') ?>
                                                        <?php if ((float)($item['weight'] ?? 0) > 0): ?>
                                                            <span class="text-white-50">
                                                                — <?= htmlspecialchars(rtrim(rtrim(number_format((float)$item['weight'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?> г
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="py-2"><?= $item['quantity'] ?> шт.</td>
                                                    <td class="py-2"><?= number_format($item['price'], 2, '.', ' ') ?>
                                                        ₽
                                                    </td>
                                                    <td class="py-2"><?= number_format($item['price'] * $item['quantity'], 2, '.', ' ') ?>
                                                        ₽
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-white opacity-50">
                    <i class="bi bi-layers mb-3" style="font-size: 3rem;"></i>
                    <h5>Выберите раздел в меню слева</h5>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<style>
    :root {
        --caramel-drip: #B8860B; 
        --latte-cream: #2C2422; 
        --coffee-dark: #FFFFFF; 
        --glass-white: rgba(255, 255, 255, 0.80);
        --glass-border: rgba(180, 140, 90, 0.22);
    }

    
    .admin-premium-layout {
        min-height: 100vh;
        
        background: linear-gradient(160deg, #F7F3EE 0%, #EFE9DF 60%, #F2ECE2 100%);
        background-attachment: fixed;
        color: #2C2422;
    }

    
    .glass-sidebar {
        width: 280px;
        background: rgba(255, 255, 255, 0.85);
        border-right: 1px solid var(--glass-border);
    }

    
    .content-glass-card {
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        padding: 30px;
        min-height: 85vh;
        color: #2C2422;
    }

    
    .nav-link-premium {
        color: #4A3728;
        padding: 12px 18px;
        border-radius: 12px;
        text-decoration: none;
        transition: 0.3s;
        display: block;
    }

    .nav-link-premium:hover,
    .nav-link-premium.active {
        background: rgba(184, 134, 11, 0.12);
        color: var(--caramel-drip);
    }

    .sub-link {
        color: #8C6D50;
        text-decoration: none;
        padding: 8px 15px;
        display: block;
        font-size: 0.9rem;
        transition: 0.2s;
    }

    .sub-link:hover,
    .sub-link.active {
        color: #2C2422;
        background: rgba(184, 134, 11, 0.08);
        border-radius: 8px;
    }

    
    .table-responsive {
        overflow: hidden;
        padding: 2px;
    }

    .admin-table-premium {
        border-collapse: separate;
        border-spacing: 0 8px;
        color: #2C2422;
    }

    .admin-table-premium th {
        color: var(--caramel-drip);
        border: none;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 1px;
        padding: 10px 15px;
    }

    .admin-table-premium td {
        background: rgba(255, 255, 255, 0.75);
        border-top: 1px solid rgba(180, 140, 90, 0.12);
        border-bottom: 1px solid rgba(180, 140, 90, 0.12);
        padding: 15px;
        transition: 0.3s;
        color: #2C2422;
    }

    .admin-table-premium td:first-child {
        border-left: 1px solid rgba(180, 140, 90, 0.12);
        border-radius: 12px 0 0 12px;
    }

    .admin-table-premium td:last-child {
        border-right: 1px solid rgba(180, 140, 90, 0.12);
        border-radius: 0 12px 12px 0;
    }

    .admin-table-premium tbody tr:hover td {
        background: rgba(184, 134, 11, 0.07) !important;
        border-color: rgba(184, 134, 11, 0.25);
    }

    
    .login-badge {
        background: rgba(184, 134, 11, 0.12);
        color: var(--caramel-drip);
        padding: 4px 8px;
        border-radius: 6px;
        font-family: monospace;
        border: 1px solid rgba(184, 134, 11, 0.25);
    }

    .glass-badge {
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 0.8rem;
    }

    .role-admin {
        background: rgba(220, 53, 69, 0.10);
        color: #C0392B;
        border: 1px solid rgba(220, 53, 69, 0.25);
    }

    .role-client {
        background: rgba(40, 167, 69, 0.10);
        color: #1E8449;
        border: 1px solid rgba(40, 167, 69, 0.25);
    }

    .role-archive {
        background: rgba(150, 130, 110, 0.12);
        color: #7F8C8D;
        border: 1px solid rgba(150, 130, 110, 0.20);
    }

    
    .btn-premium {
        background: linear-gradient(135deg, var(--caramel-drip), #C99A20);
        color: #FFFFFF;
        border: none;
        border-radius: 20px;
        padding: 8px 20px;
        font-weight: 600;
        transition: 0.3s;
    }

    .btn-premium:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(184, 134, 11, 0.30);
        color: #FFFFFF;
    }

    
    .search-glass {
        position: relative;
    }

    .search-glass i {
        position: absolute;
        left: 12px;
        top: 10px;
        color: #9B8880;
    }

    .form-control-glass {
        background: #F7F3EE;
        border: 1px solid rgba(140, 100, 60, 0.25);
        border-radius: 20px;
        padding: 7px 15px 7px 35px;
        color: #2C2422;
        transition: 0.3s;
    }

    
    .pf-img-wrapper {
        height: 220px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #F7F3EE;
        border-radius: 18px 18px 0 0;
        padding: 16px;
        overflow: hidden;
    }

    .pf-img {
        max-height: 100%;
        object-fit: contain;
        
        filter: drop-shadow(0 6px 12px rgba(80, 50, 20, 0.15));
        transition: transform 0.3s ease;
    }

    .form-control-glass:focus {
        background: #FFFFFF;
        border-color: #B8860B;
        color: #2C2422;
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.15);
    }

    
    .btn-icon-glass {
        background: rgba(247, 243, 238, 0.80);
        border: 1px solid rgba(180, 140, 90, 0.20);
        color: #4A3728;
        padding: 6px 10px;
        border-radius: 8px;
        transition: 0.3s;
    }

    .btn-icon-glass:hover {
        background: rgba(184, 134, 11, 0.12);
        color: var(--caramel-drip);
        border-color: rgba(184, 134, 11, 0.35);
    }

    
    .glass-modal {
        background: rgba(255, 255, 255, 0.97) !important;
        -webkit-
        border: 1px solid rgba(180, 140, 90, 0.25) !important;
        border-radius: 24px !important;
        box-shadow: 0 25px 50px rgba(80, 50, 20, 0.18);
        color: #2C2422;
    }

    .text-caramel {
        color: var(--caramel-drip);
    }

    .modal-backdrop.show {
        opacity: 0.35;
        background-color: #6B5A4E;
    }

    .modal.fade .modal-dialog {
        transform: scale(0.9);
        transition: transform 0.3s ease-out;
    }

    .modal.show .modal-dialog {
        transform: scale(1);
    }

    

    
    .form-control.bg-dark,
    .form-select.bg-dark {
        background: #F7F3EE !important;
        color: #2C2422 !important;
        border-color: rgba(140, 100, 60, 0.25) !important;
    }

    .form-control.text-white,
    .form-select.text-white {
        color: #2C2422 !important;
    }

    .form-control.border-secondary,
    .form-select.border-secondary {
        border-color: rgba(140, 100, 60, 0.28) !important;
    }

    
    .table {
        color: #2C2422;
    }

    .table th, .table td {
        color: #2C2422;
    }

    .border-bottom.border-white {
        border-color: rgba(180, 140, 90, 0.20) !important;
    }

    .admin-search-empty td {
        text-align: center !important;
        padding: 38px !important;
        color: #8a7c74 !important;
    }
</style>


<!-- Модальное окно: Добавить пользователя-->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-white">
                    <i class="bi bi-person-plus-fill text-caramel me-2"></i>Новый пользователь
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="addUser">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">ФИО пользователя</label>
                        <input type="text" name="fio" class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="Иванов Иван Иванович" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Логин</label>
                        <input type="text" name="login"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="user123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Пароль</label>
                        <input type="password" name="password"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="••••••••" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-caramel small fw-bold">Телефон</label>
                        <input type="text" name="phone"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="89889990011" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-premium btn-lg rounded-pill fw-bold shadow-sm">
                            Добавить пользователя
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
if (isset($_GET['edit']) && $_GET['edit'] == 'user' && isset($_GET['id'])):
    
    $stmt = $db->dbs->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['id']]);
    $edit_user = $stmt->fetch();

    if ($edit_user):
        
        
        
        $isEditingOwnAccount = (int)$edit_user['id'] === (int)$_SESSION['id'];
        $isRoleLocked = $isEditingOwnAccount;
        ?>
        <!-- Модальное окно: Редактирование пользователя -->
        <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="bi bi-pencil-square text-caramel me-2"></i>Редактирование профиля
                        </h5>
                        <!-- Кнопка закрытия возвращает на страницу списка без параметров edit -->
                        <button type="button" class="btn-close btn-close-white"
                                onclick="window.location.href='index.php?page=admin&items=users'"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form method="POST"
                              onsubmit="return confirmUserRoleChange(this, <?= (int)$edit_user['status'] ?>);">
                            <input type="hidden" name="id" value="<?= (int)$edit_user['id'] ?>">
                            <input type="hidden" name="action" value="editUser">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">ФИО пользователя</label>
                                <input type="text" name="fio"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_user['fio']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Логин</label>
                                <input type="text" name="login"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_user['login']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Пароль</label>
                                <input type="password" name="password"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       placeholder="Оставьте пустым, если не требуется смена пароля">
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Телефон</label>
                                <input type="text" name="phone" required
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_user['phone']) ?>">
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-caramel small fw-bold">Роль и состояние доступа</label>

                                <?php if ($isRoleLocked): ?>
                                    <input type="hidden" name="status" value="100">
                                    <select class="form-select bg-dark text-white border-secondary rounded-3" disabled>
                                        <option selected>Администратор</option>
                                    </select>
                                    <div class="form-text text-muted small mt-2">
                                        Нельзя понизить собственную роль администратора, чтобы не потерять доступ к панели.
                                    </div>
                                <?php else: ?>
                                    <select name="status"
                                            class="form-select bg-dark text-white border-secondary rounded-3"
                                            required>
                                        <option value="0" <?= (int)$edit_user['status'] === 0 ? 'selected' : '' ?>>
                                            Архив — вход запрещён
                                        </option>
                                        <option value="1" <?= (int)$edit_user['status'] === 1 ? 'selected' : '' ?>>
                                            Представитель
                                        </option>
                                        <option value="100" <?= (int)$edit_user['status'] === 100 ? 'selected' : '' ?>>
                                            Администратор — полный доступ
                                        </option>
                                    </select>
                                    <div class="form-text text-muted small mt-2">
                                        Права администратора назначаются только здесь, через осознанное изменение роли.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="row g-2">
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-light w-100 rounded-pill fw-bold"
                                            onclick="window.location.href='index.php?page=admin&items=users'">
                                        Отмена
                                    </button>
                                </div>
                                <div class="col-8">
                                    <button type="submit" class="btn btn-premium w-100 rounded-pill fw-bold shadow-sm">
                                        Сохранить изменения
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <script>
            function confirmUserRoleChange(form, originalStatus) {
                const statusField = form.querySelector('[name="status"]');
                if (!statusField) {
                    return true;
                }

                const newStatus = Number(statusField.value);
                const previousStatus = Number(originalStatus);

                if (newStatus === previousStatus) {
                    return true;
                }

                if (newStatus === 100) {
                    return window.confirm(
                        'Назначить пользователя администратором? Он получит полный доступ к управлению системой.'
                    );
                }

                if (previousStatus === 100) {
                    return window.confirm(
                        'Снять права администратора у этого пользователя? Доступ к панели администратора будет потерян.'
                    );
                }

                if (newStatus === 0) {
                    return window.confirm(
                        'Перенести пользователя в архив? Он больше не сможет войти в систему.'
                    );
                }

                return window.confirm('Изменить роль и доступ пользователя?');
            }

            document.addEventListener('DOMContentLoaded', function () {
                const editModalElement = document.getElementById('editUserModal');
                if (editModalElement) {
                    new bootstrap.Modal(editModalElement).show();
                }
            });
        </script>
    <?php
    endif;
endif;
?>

<!-- Модальное окно: Добавить тип товара -->
<div class="modal fade" id="addProductTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-white">
                    <i class="bi bi-tag-fill text-caramel me-2"></i>Новый тип товара
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="addProductType">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Название типа</label>
                        <input type="text" name="name_type"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="Например: Кофе в зернах" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Категория</label>
                        <input type="text" name="category"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="Например: Зерновой кофе" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-caramel small fw-bold">Шаблон характеристик</label>
                        <textarea name="characteristics_template" required
                                  class="form-control bg-dark text-white border-secondary rounded-3"
                                  rows="3" placeholder="Обжарка, Кислинка, Регион (через запятую)"></textarea>
                        <div class="form-text text-muted small">Укажите параметры, которые нужно будет заполнять для
                            товаров этого типа.
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-premium btn-lg rounded-pill fw-bold shadow-sm">
                            Создать тип
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
if (isset($_GET['edit']) && $_GET['edit'] == 'type' && isset($_GET['id'])):
    
    $stmt = $db->dbs->prepare("SELECT * FROM product_types WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $edit_type = $stmt->fetch();

    if ($edit_type):
        ?>
        <!-- Модальное окно: Редактирование типа -->
        <div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="bi bi-pencil-square text-caramel me-2"></i>Изменить тип товара
                        </h5>
                        <!-- Кнопка возвращает к списку типов без параметров редактирования -->
                        <button type="button" class="btn-close btn-close-white"
                                onclick="window.location.href='index.php?page=admin&items=tiptovara'"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?= $edit_type['id'] ?>">
                            <input type="hidden" name="action" value="editProductType">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Название типа</label>
                                <input type="text" name="name_type"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_type['name_type']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Категория</label>
                                <input type="text" name="category"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_type['category']) ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-caramel small fw-bold">Шаблон характеристик</label>
                                <?php
                                
                                $current_template = json_decode($edit_type['characteristics_template'], true);
                                
                                $display_value = is_array($current_template) ? implode(', ', $current_template) : $edit_type['characteristics_template'];
                                ?>
                                <textarea name="characteristics_template"
                                          class="form-control bg-dark text-white border-secondary rounded-3"
                                          rows="3"><?= htmlspecialchars($display_value) ?></textarea>
                            </div>

                            <div class="row g-2">
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-light w-100 rounded-pill fw-bold"
                                            onclick="window.location.href='index.php?page=admin&items=tiptovara'">
                                        Отмена
                                    </button>
                                </div>
                                <div class="col-8">
                                    <button type="submit" class="btn btn-premium w-100 rounded-pill fw-bold shadow-sm">
                                        Сохранить
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var typeModal = new bootstrap.Modal(document.getElementById('editTypeModal'));
                typeModal.show();
            });
        </script>
    <?php
    endif;
endif;
?>

<!-- Модальное окно: Добавить товар -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content glass-modal border-0">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-white"><i class="bi bi-box-fill text-caramel me-2"></i>Новый товар
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST" id="productForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="addProduct">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="row">
                        <!-- Основная инфо -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-caramel small fw-bold">Тип товара</label>
                            <select name="id_type" id="typeSelect"
                                    class="form-select bg-dark text-white border-secondary" required>
                                <option value="" disabled selected>Выберите тип...</option>
                                <?php foreach ($all_types as $t): ?>
                                    <option value="<?= $t['id'] ?>"
                                            data-template='<?= $t['characteristics_template'] ?>'>
                                        <?= htmlspecialchars($t['name_type']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-caramel small fw-bold">Бренд</label>
                            <input type="text" name="brand" class="form-control bg-dark text-white border-secondary"
                                   placeholder="Напр: Greenfield" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label text-caramel small fw-bold">Наименование</label>
                            <input type="text" name="name" class="form-control bg-dark text-white border-secondary"
                                   placeholder="Golden Ceylon 100 пак." required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-caramel small fw-bold">Цена (₽)</label>
                            <input type="number" min="1" name="price" class="form-control bg-dark text-white border-secondary"
                                   required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-caramel small fw-bold">Упаковка</label>
                            <select name="packaging" class="form-select bg-dark text-white border-secondary" required>
                                <option value="Картон">Картон</option>
                                <option value="Мягкая">Мягкая упаковка</option>
                                <option value="Стекло">Стеклянная банка</option>
                                <option value="Ж/Б">Жестяная банка</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-caramel small fw-bold">Вес (г)</label>
                            <input type="number" min="1" name="weight" required class="form-control bg-dark text-white border-secondary">
                        </div>
                    </div>

                    <!-- Динамические характеристики -->
                    <div id="dynamicChars" class="mt-3 p-3 rounded-3"
                         style="background: rgba(184,134,11,0.05); border: 1px dashed rgba(180,140,90,0.40); display: none;">
                        <h6 class="text-white mb-3 small">Специфические параметры для выбранного типа:</h6>
                        <div id="charsContainer" class="row"></div>
                    </div>
                    <!-- Добавьте поле для загрузки фото -->
                    <div class="col-12 mb-3">
                        <label class="form-label text-caramel small fw-bold">Изображения товара</label>
                        <input type="file" name="images" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-premium btn-lg rounded-pill fw-bold">Сохранить товар
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php

if (!empty($products)):
    foreach ($products as $res):
        ?>
        <div class="modal fade" id="charModal<?= $res['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-modal">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title text-white fw-light">
                            <i class="bi bi-info-circle text-caramel me-2"></i>Характеристики
                        </h5>
                        <button type="button" class="btn-close btn-close-white opacity-50"
                                data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="product-info-preview mb-4">
                            <h4 class="text-caramel mb-1"><?= htmlspecialchars($res['brand']) ?> <?= htmlspecialchars($res['name']) ?></h4>
                        </div>
                        <div class="char-grid">
                            <label class="text-muted d-block small mb-2">Технические параметры:</label>
                            <div class="p-3 rounded-3"
                                 style="background: #F7F3EE; border: 1px solid rgba(180,140,90,0.18);">
                                <?php
                                $chars = json_decode($res['characteristics'], true);
                                if (!empty($chars) && is_array($chars)):
                                    foreach ($chars as $key => $value): ?>
                                        <div class="d-flex justify-content-between mb-2 border-bottom border-secondary pb-1">
                                            <span class="text-white-50 small"><?= htmlspecialchars($key) ?>:</span>
                                            <span class="text-white fw-medium small"><?= htmlspecialchars($value) ?></span>
                                        </div>
                                    <?php endforeach;
                                else: ?>
                                    <div class="text-center text-white-50 py-2">
                                        <i class="bi bi-patch-question me-1"></i> Данные не заполнены
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between mt-3 pt-2 border-top border-caramel">
                                    <span class="text-caramel small">Вес:</span>
                                    <span class="text-white small"><?= htmlspecialchars($res['weight']) ?> г.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-premium w-100" data-bs-dismiss="modal">
                            Понятно
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php
    endforeach;
endif;
?>
<?php
if (isset($_GET['edit']) && $_GET['edit'] == 'product' && isset($_GET['id'])):
    
    $stmt = $db->dbs->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $edit_product = $stmt->fetch();

    if ($edit_product):
        
        $all_types = $db->dbs->query("SELECT * FROM product_types")->fetchAll();

        
        $current_chars = json_decode($edit_product['characteristics'], true) ?? [];
        ?>
        <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content glass-modal border-0">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="bi bi-pencil-square text-caramel me-2"></i>Редактирование: <?= htmlspecialchars($edit_product['name']) ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white"
                                onclick="window.location.href='index.php?page=admin&items=products'"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?= $edit_product['id'] ?>">
                            <input type="hidden" name="action" value="editProduct">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="row g-3">
                                <div class="col-md-4 text-center">
                                    <label class="form-label text-caramel small fw-bold d-block">Текущее фото</label>
                                    <div class="mb-3 p-2 border border-secondary rounded bg-dark">
                                        <?php
                                        $editProductPhoto = trim((string)($edit_product['photo'] ?? ''));
                                        if ($editProductPhoto === '') {
                                            $editProductPhoto = 'classes/images/no-product-photo.png';
                                        }
                                        ?>
                                        <img src="<?= htmlspecialchars($editProductPhoto, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars(trim(($edit_product['brand'] ?? '') . ' ' . ($edit_product['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                             class="img-fluid rounded"
                                             style="max-height: 150px;"
                                             onerror="this.onerror=null; this.src='classes/images/no-product-photo.png';">
                                    </div>
                                    <label class="form-label text-caramel small fw-bold">Заменить фото</label>
                                    <input type="file" name="images[]"
                                           class="form-control form-control-sm bg-dark text-white border-secondary">
                                </div>

                                <div class="col-md-8">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label text-caramel small fw-bold">Наименование</label>
                                            <input type="text" name="name"
                                                   class="form-control bg-dark text-white border-secondary"
                                                   value="<?= htmlspecialchars($edit_product['name']) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-caramel small fw-bold">Бренд</label>
                                            <input type="text" name="brand" required
                                                   class="form-control bg-dark text-white border-secondary"
                                                   value="<?= htmlspecialchars($edit_product['brand']) ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-caramel small fw-bold">Упаковка</label>
                                            <select name="packaging" required
                                                    class="form-select bg-dark text-white border-secondary">
                                                <?php
                                                $packs = ["Картон", "Мягкая", "Стекло", "Ж/Б"];
                                                foreach ($packs as $p): ?>
                                                    <option value="<?= $p ?>" <?= ($edit_product['packaging'] == $p) ? 'selected' : '' ?>><?= $p ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-caramel small fw-bold">Тип товара</label>
                                    <select name="id_type" id="editTypeSelect"
                                            class="form-select bg-dark text-white border-secondary" required>
                                        <?php foreach ($all_types as $t): ?>
                                            <option value="<?= $t['id'] ?>"
                                                    data-template='<?= $t['characteristics_template'] ?>'
                                                <?= ($t['id'] == $edit_product['id_type']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($t['name_type']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-caramel small fw-bold">Цена (₽)</label>
                                    <input type="number" name="price" required min="1"
                                           class="form-control bg-dark text-white border-secondary"
                                           value="<?= $edit_product['price'] ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-caramel small fw-bold">Вес (г)</label>
                                    <input type="number" name="weight" required min="1"
                                           class="form-control bg-dark text-white border-secondary"
                                           value="<?= $edit_product['weight'] ?>">
                                </div>

                                <div class="col-12 mt-2" id="editDynamicChars">
                                    <div class="p-3 rounded-3"
                                         style="background: rgba(184,134,11,0.05); border: 1px dashed rgba(180,140,90,0.40);">
                                        <h6 class="text-white mb-3 small">Характеристики типа:</h6>
                                        <div class="row" id="editCharsContainer"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-premium btn-lg rounded-pill fw-bold">Сохранить
                                    изменения
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const editModalEl = document.getElementById('editProductModal');
                new bootstrap.Modal(editModalEl).show();

                const typeSelect = document.getElementById('editTypeSelect');
                const container = document.getElementById('editCharsContainer');
                const currentValues = <?= json_encode($current_chars) ?>;

                function renderFields() {
                    container.innerHTML = '';
                    const selectedOption = typeSelect.options[typeSelect.selectedIndex];
                    const templateData = selectedOption.getAttribute('data-template');

                    if (templateData) {
                        try {
                            const fields = JSON.parse(templateData);
                            fields.forEach(fieldName => {
                                const val = currentValues[fieldName] || '';
                                const div = document.createElement('div');
                                div.className = 'col-md-6 mb-2';
                                div.innerHTML = `
                                <label class="form-label text-muted small fw-bold">${fieldName}</label>
                                <input type="text" name="chars[${fieldName}]"
                                       class="form-control form-control-sm bg-dark text-white border-secondary"
                                       value="${val}">
                            `;
                                container.appendChild(div);
                            });
                        } catch (e) {
                            console.error(e);
                        }
                    }
                }

                renderFields();
                typeSelect.addEventListener('change', renderFields);
            });
        </script>
    <?php endif; endif; ?>
<script>
    document.getElementById('typeSelect').addEventListener('change', function () {
        const container = document.getElementById('charsContainer');
        const wrapper = document.getElementById('dynamicChars');
        container.innerHTML = '';

        const selectedOption = this.options[this.selectedIndex];
        const templateData = selectedOption.getAttribute('data-template');

        if (templateData) {
            try {
                const fields = JSON.parse(templateData); 
                if (fields.length > 0) {
                    wrapper.style.display = 'block';
                    fields.forEach(fieldName => {
                        const div = document.createElement('div');
                        div.className = 'col-md-6 mb-2';
                        div.innerHTML = `
                        <label class="form-label text-muted small fw-bold">${fieldName}</label>
                        <input type="text" name="chars[${fieldName}]" class="form-control form-control-sm bg-dark text-white border-secondary">
                    `;
                        container.appendChild(div);
                    });
                } else {
                    wrapper.style.display = 'none';
                }
            } catch (e) {
                wrapper.style.display = 'none';
            }
        }
    });
</script>

<!-- Модальное окно: Добавить поставщика-->
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-white">
                    <i class="bi bi-truck text-caramel me-2"></i>Новый поставщик
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="addSupplier">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Название компании</label>
                        <input type="text" name="name"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="ИП Крылова" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Адрес</label>
                        <input type="text" name="address"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="user123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-caramel small fw-bold">Телефон</label>
                        <input type="text" name="phone"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="88005553535" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-caramel small fw-bold">Контактное лицо</label>
                        <input type="text" name="contact_person"
                               class="form-control bg-dark text-white border-secondary rounded-3"
                               placeholder="Иванов Иван Иванович" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-premium btn-lg rounded-pill fw-bold shadow-sm">
                            Добавить поставщика
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
if (isset($_GET['edit']) && $_GET['edit'] == 'supplier' && isset($_GET['id'])):
    $stmt = $db->dbs->prepare("SELECT * FROM suppliers WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $edit_supplier = $stmt->fetch();

    if ($edit_supplier):
        ?>
        <div class="modal fade" id="editSupplierModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="bi bi-pencil-square text-caramel me-2"></i>Редактирование поставщика
                        </h5>
                        <button type="button" class="btn-close btn-close-white"
                                onclick="window.location.href='index.php?page=admin&items=suppliers'"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?= $edit_supplier['id'] ?>">
                            <input type="hidden" name="action" value="editSupplier">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Наименование</label>
                                <input type="text" name="name"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_supplier['name']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Адрес</label>
                                <input type="text" name="address"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_supplier['address']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-caramel small fw-bold">Телефон</label>
                                <input type="text" name="phone"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_supplier['phone']) ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-caramel small fw-bold">Контактное лицо</label>
                                <input type="text" name="contact_person"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= htmlspecialchars($edit_supplier['contact_person']) ?>" required>
                            </div>

                            <div class="row g-2">
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-light w-100 rounded-pill fw-bold"
                                            onclick="window.location.href='index.php?page=admin&items=suppliers'">
                                        Отмена
                                    </button>
                                </div>
                                <div class="col-8">
                                    <button type="submit" class="btn btn-premium w-100 rounded-pill fw-bold shadow-sm">
                                        Сохранить изменения
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var editSupplierModal = new bootstrap.Modal(document.getElementById('editSupplierModal'));
                editSupplierModal.show();
            });
        </script>
    <?php
    endif;
endif;
?>


<?php

$types = $db->dbs->query("SELECT id, name_type FROM product_types ORDER BY name_type")->fetchAll(PDO::FETCH_ASSOC);
$prods = $db->dbs->query("SELECT id, id_type, brand, name, price FROM products WHERE status = 'Продажа' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);


$editData = null;
if (isset($_GET['edit_delivery'])) {
    $id_del = (int)$_GET['edit_delivery'];
    $stmt = $db->dbs->prepare("SELECT * FROM deliveries WHERE id = ?");
    $stmt->execute([$id_del]);
    $editData = $stmt->fetch();

    if ($editData) {
        $stmt_items = $db->dbs->prepare("SELECT di.*, p.id_type, p.brand FROM delivery_items di JOIN products p ON di.id_product = p.id WHERE di.id_delivery = ?");
        $stmt_items->execute([$id_del]);
        $editData['items'] = $stmt_items->fetchAll();
    }
}
?>

<div class="modal fade" id="addDeliveryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-white"><i class="bi bi-box-seam text-caramel me-2"></i>Новая
                    поставка</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="addDelivery">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-caramel small fw-bold">Поставщик</label>
                            <select name="id_supplier" class="form-select bg-dark text-white border-secondary rounded-3"
                                    required>
                                <option value="" selected disabled> Выберите поставщика...</option>
                                <?php
                                $sup_stmt = $db->dbs->query("SELECT id, name FROM suppliers ORDER BY name");
                                while ($sup = $sup_stmt->fetch()) echo "<option value='{$sup['id']}'>" . htmlspecialchars($sup['name']) . "</option>";
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-caramel small fw-bold">Дата поставки</label>
                            <input type="date" name="delivery_date"
                                   class="form-control bg-dark text-white border-secondary rounded-3"
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="bg-dark-glass p-3 rounded-4 border border-secondary mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-white m-0">Товарный состав</h6>
                            <button type="button" class="btn btn-sm btn-premium rounded-pill px-3"
                                    onclick="addDeliveryRow('deliveryItemsBody')">
                                <i class="bi bi-plus-lg me-1"></i> Добавить строку
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table admin-table-premium table-sm align-middle">
                                <thead>
                                <tr class="small text-muted text-uppercase">
                                    <th width="20%">Категория</th>
                                    <th width="20%">Бренд</th>
                                    <th width="25%">Товар</th>
                                    <th width="10%">Кол-во</th>
                                    <th width="10%">Цена (₽)</th>
                                    <th width="10%">Итог</th>
                                    <th width="5%"></th>
                                </tr>
                                </thead>
                                <tbody id="deliveryItemsBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div class="total-info">
                            <span class="text-muted small">ОБЩАЯ СУММА:</span>
                            <h4 class="text-white m-0 fw-bold"><span class="grand-total-display">0.00</span> ₽</h4>
                            <input type="hidden" name="total_sum" class="total-sum-input" value="0">
                        </div>
                        <button type="submit" class="btn btn-premium rounded-pill px-5 shadow-sm fw-bold">
                            Зафиксировать
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($editData): ?>
    <div class="modal fade" id="editDeliveryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold text-white"><i class="bi bi-pencil-square text-caramel me-2"></i>Редактировать
                        поставку</h5>
                    <button type="button" class="btn-close btn-close-white"
                            onclick="window.location.href='index.php?page=admin&items=deliveries'"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                        <input type="hidden" name="action" value="editDelivery">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label text-caramel small fw-bold">Поставщик</label>
                                <select name="id_supplier"
                                        class="form-select bg-dark text-white border-secondary rounded-3" required>
                                    <?php
                                    $sup_stmt = $db->dbs->query("SELECT id, name FROM suppliers ORDER BY name");
                                    while ($s = $sup_stmt->fetch()): ?>
                                        <option value="<?= $s['id'] ?>" <?= ($editData['id_supplier'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-caramel small fw-bold">Дата поставки</label>
                                <input type="date" name="delivery_date"
                                       class="form-control bg-dark text-white border-secondary rounded-3"
                                       value="<?= date('Y-m-d', strtotime($editData['delivery_date'])) ?>" required>
                            </div>
                        </div>

                        <div class="bg-dark-glass p-3 rounded-4 border border-secondary mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="text-white m-0">Товарный состав</h6>
                                <button type="button" class="btn btn-sm btn-premium rounded-pill px-3"
                                        onclick="addDeliveryRow('editItemsBody')">
                                    <i class="bi bi-plus-lg me-1"></i> Добавить строку
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table admin-table-premium table-sm align-middle">
                                    <thead>
                                    <tr class="small text-muted text-uppercase">
                                        <th width="20%">Категория</th>
                                        <th width="20%">Бренд</th>
                                        <th width="25%">Товар</th>
                                        <th width="10%">Кол-во</th>
                                        <th width="10%">Цена (₽)</th>
                                        <th width="10%">Итог</th>
                                        <th width="5%"></th>
                                    </tr>
                                    </thead>
                                    <tbody id="editItemsBody">
                                    <?php foreach ($editData['items'] as $idx => $item): ?>
                                        <tr>
                                            <td>
                                                <select class="form-select form-select-sm bg-dark text-white border-secondary cat-sel"
                                                        onchange="updateBrands(this)">
                                                    <?php foreach ($types as $t): ?>
                                                        <option value="<?= $t['id'] ?>" <?= ($item['id_type'] == $t['id']) ? 'selected' : '' ?>><?= $t['name_type'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm bg-dark text-white border-secondary brand-sel"
                                                        onchange="updateProducts(this)">
                                                    <?php
                                                    $brands = array_unique(array_filter(array_map(function ($p) use ($item) {
                                                        return ($p['id_type'] == $item['id_type']) ? $p['brand'] : null;
                                                    }, $prods)));
                                                    foreach ($brands as $b): ?>
                                                        <option value="<?= $b ?>" <?= ($item['brand'] == $b) ? 'selected' : '' ?>><?= $b ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <select name="items[<?= $idx ?>][id_product]"
                                                        class="form-select form-select-sm bg-dark text-white border-secondary prod-sel"
                                                        required onchange="calcRow(this)">
                                                    <?php foreach ($prods as $p):
                                                        if ($p['id_type'] == $item['id_type'] && $p['brand'] == $item['brand']): ?>
                                                            <option value="<?= $p['id'] ?>" <?= ($item['id_product'] == $p['id']) ? 'selected' : '' ?>><?= $p['name'] ?>
                                                                (<?= $p['price'] ?> ₽)
                                                            </option>
                                                        <?php endif; endforeach; ?>
                                                </select>
                                            </td>
                                            <td><input type="number" name="items[<?= $idx ?>][quantity]"
                                                       class="form-control form-control-sm bg-dark text-white border-secondary qty-input"
                                                       min="1" value="<?= $item['quantity'] ?>" oninput="calcRow(this)"
                                                       required></td>
                                            <td><input type="number" name="items[<?= $idx ?>][price]"
                                                       class="form-control form-control-sm bg-dark text-white border-secondary price-input"
                                                       step="0.01" value="<?= $item['price'] ?>" oninput="calcRow(this)"
                                                       required></td>
                                            <td><span class="text-white fw-bold"><span
                                                            class="row-total-val"><?= number_format($item['quantity'] * $item['price'], 2, '.', '') ?></span> ₽</span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-link text-danger p-0"
                                                        onclick="removeRow(this)"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="total-info">
                                <span class="text-muted small">ОБЩАЯ СУММА:</span>
                                <h4 class="text-white m-0 fw-bold"><span
                                            class="grand-total-display"><?= $editData['total_sum'] ?></span> ₽</h4>
                                <input type="hidden" name="total_sum" class="total-sum-input"
                                       value="<?= $editData['total_sum'] ?>">
                            </div>
                            <button type="submit" class="btn btn-premium rounded-pill px-5 shadow-sm fw-bold">Сохранить
                                изменения
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    
    const categories = <?= json_encode($types) ?>;
    const allProducts = <?= json_encode($prods) ?>;
    let itemIndex = 999; 

    
    document.addEventListener('DOMContentLoaded', function () {
        <?php if ($editData): ?>
        new bootstrap.Modal(document.getElementById('editDeliveryModal')).show();
        <?php endif; ?>
    });

    
    document.getElementById('addDeliveryModal').addEventListener('shown.bs.modal', function () {
        if (document.getElementById('deliveryItemsBody').children.length === 0) addDeliveryRow('deliveryItemsBody');
    });

    function addDeliveryRow(tbodyId) {
        const tbody = document.getElementById(tbodyId);
        const row = document.createElement('tr');

        let catOptions = `<option value="" selected disabled>Тип...</option>`;
        categories.forEach(cat => catOptions += `<option value="${cat.id}">${cat.name_type}</option>`);

        row.innerHTML = `
            <td><select class="form-select form-select-sm bg-dark text-white border-secondary cat-sel" onchange="updateBrands(this)">${catOptions}</select></td>
            <td><select class="form-select form-select-sm bg-dark text-white border-secondary brand-sel" disabled onchange="updateProducts(this)"><option value="">Бренд...</option></select></td>
            <td><select name="items[${itemIndex}][id_product]" class="form-select form-select-sm bg-dark text-white border-secondary prod-sel" disabled required onchange="calcRow(this)"><option value="">Товар...</option></select></td>
            <td><input type="number" name="items[${itemIndex}][quantity]" class="form-control form-control-sm bg-dark text-white border-secondary qty-input" min="1" value="1" oninput="calcRow(this)" required></td>
            <td><input type="number" name="items[${itemIndex}][price]" class="form-control form-control-sm bg-dark text-white border-secondary price-input" step="0.01" value="0" oninput="calcRow(this)" required></td>
            <td><span class="text-white fw-bold"><span class="row-total-val">0.00</span> ₽</span></td>
            <td class="text-end"><button type="button" class="btn btn-link text-danger p-0" onclick="removeRow(this)"><i class="bi bi-trash"></i></button></td>
        `;
        tbody.appendChild(row);
        itemIndex++;
    }

    function updateBrands(element) {
        const row = element.closest('tr');
        const catId = row.querySelector('.cat-sel').value;
        const brandSel = row.querySelector('.brand-sel');
        const prodSel = row.querySelector('.prod-sel');

        brandSel.innerHTML = '<option value="" selected disabled>Бренд...</option>';
        prodSel.innerHTML = '<option value="">Сначала бренд</option>';
        prodSel.disabled = true;
        brandSel.disabled = true;

        const brands = [...new Set(allProducts.filter(p => p.id_type == catId).map(p => p.brand))].filter(b => b);

        if (brands.length > 0) {
            brandSel.disabled = false;
            brands.sort().forEach(b => {
                brandSel.innerHTML += `<option value="${b}">${b}</option>`;
            });
        }
    }

    function updateProducts(element) {
        const row = element.closest('tr');
        const catId = row.querySelector('.cat-sel').value;
        const brand = row.querySelector('.brand-sel').value;
        const prodSel = row.querySelector('.prod-sel');

        prodSel.innerHTML = '<option value="" selected disabled>Выбор товара...</option>';
        prodSel.disabled = false;

        const filtered = allProducts.filter(p => p.id_type == catId && p.brand === brand);
        filtered.forEach(p => {
            prodSel.innerHTML += `<option value="${p.id}">${p.name} (цена: ${p.price})</option>`;
        });

        
        if (filtered.length > 0) {
            prodSel.addEventListener('change', function () {
                const selectedProd = filtered.find(prod => prod.id == this.value);
                if (selectedProd) {
                    row.querySelector('.price-input').value = selectedProd.price;
                    calcRow(this);
                }
            }, {once: true});
        }
    }

    function calcRow(element) {
        const row = element.closest('tr');
        const q = row.querySelector('.qty-input').value;
        const p = row.querySelector('.price-input').value;
        const total = (parseFloat(q) || 0) * (parseFloat(p) || 0);
        row.querySelector('.row-total-val').textContent = total.toFixed(2);

        updateGrandTotal(element.closest('form'));
    }

    function removeRow(element) {
        const form = element.closest('form');
        element.closest('tr').remove();
        updateGrandTotal(form);
    }

    function updateGrandTotal(form) {
        if (!form) return;
        let total = 0;
        form.querySelectorAll('.row-total-val').forEach(s => total += parseFloat(s.textContent) || 0);

        const display = form.querySelector('.grand-total-display');
        const input = form.querySelector('.total-sum-input');

        if (display) display.textContent = total.toFixed(2);
        if (input) input.value = total.toFixed(2);
    }
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.admin-table-search').forEach(input => {
            const card = input.closest('.content-glass-card');
            const table = card ? card.querySelector('.admin-table-premium') : null;
            if (!table) return;
            const tbody = table.tBodies[0];
            if (!tbody) return;
            const rows = Array.from(tbody.children).filter(row => !row.classList.contains('collapse'));
            const empty = document.createElement('tr');
            empty.className = 'admin-search-empty d-none';
            empty.innerHTML = `<td colspan="${Math.max(1, table.tHead?.rows[0]?.cells.length || 1)}"><i class="bi bi-search me-2"></i>По вашему запросу ничего не найдено</td>`;
            tbody.appendChild(empty);

            input.addEventListener('input', () => {
                const query = input.value.toLocaleLowerCase('ru').trim();
                let visible = 0;
                rows.forEach(row => {
                    const show = !query || row.textContent.toLocaleLowerCase('ru').includes(query);
                    row.classList.toggle('d-none', !show);
                    if (show) visible++;
                    const target = row.dataset.bsTarget;
                    if (!show && target) document.querySelector(target)?.classList.remove('show');
                });
                empty.classList.toggle('d-none', visible !== 0);
            });
        });
    });
</script>