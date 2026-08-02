<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $_SESSION['message'] = ['text' => 'Сессия формы устарела. Обновите страницу и повторите действие.', 'type' => 'warning'];
    header('Location: index.php?page=history');
    exit;
}

if (!isset($_SESSION['id'])) {
    header('Location: /index.php');
    exit();
}

$is_admin = (isset($_SESSION['status']) && $_SESSION['status'] == 100);
$current_user_id = (int)$_SESSION['id'];


$status_badges = [
    'Ожидает подтверждения' => ['bg' => 'rgba(229, 177, 67, 0.15)', 'text' => '#e5b143', 'border' => '1px solid rgba(229, 177, 67, 0.4)'],
    'Подтверждён' => ['bg' => 'rgba(0, 123, 255, 0.15)', 'text' => '#007bff', 'border' => '1px solid rgba(0, 123, 255, 0.4)'],
    'В работе' => ['bg' => 'rgba(23, 162, 184, 0.15)', 'text' => '#17a2b8', 'border' => '1px solid rgba(23, 162, 184, 0.4)'],
    'Выполнен' => ['bg' => 'rgba(40, 167, 69, 0.15)', 'text' => '#28a745', 'border' => '1px solid rgba(40, 167, 69, 0.4)'],
    'Отменен' => ['bg' => 'rgba(108, 117, 125, 0.15)', 'text' => '#6c757d', 'border' => '1px solid rgba(108, 117, 125, 0.4)'],
    'Отклонен' => ['bg' => 'rgba(220, 53, 69, 0.15)', 'text' => '#dc3545', 'border' => '1px solid rgba(220, 53, 69, 0.4)']
];

$normalize_order_status = static function ($value) {
    $status = trim((string)$value);
    $status = preg_replace('/[\s\x{00A0}\x{2007}\x{202F}]+/u', ' ', $status);

    return $status !== '' ? $status : 'Ожидает подтверждения';
};


$products_query = "SELECT id, brand, name, weight, price FROM products WHERE status = 'Продажа' ORDER BY brand, name";
$all_products = $db->dbs->query($products_query)->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'saveFullOrder') {
    $order_id = (int)$_POST['order_id'];
    if (!$is_admin) {
        $check_order = $db->dbs->prepare("SELECT id, status FROM orders WHERE id = ? AND id_user = ?");
        $check_order->execute([$order_id, $current_user_id]);
        $order_data = $check_order->fetch(PDO::FETCH_ASSOC);

        if (!$order_data) {
            die("Ошибка безопасности: попытка редактирования чужого заказа.");
        }

        
        $allowed_statuses = ['Ожидает подтверждения', 'Отменен'];
        $current_db_status = $order_data['status'] ?: 'Ожидает подтверждения';

        if (!in_array($current_db_status, $allowed_statuses)) {
            die("Ошибка: Редактирование заказа в текущем статусе запрещено.");
        }
    }
    $new_status = trim((string)($_POST['status'] ?? ''));
    $allowedNewStatuses = $is_admin
        ? ['Ожидает подтверждения', 'Подтверждён', 'В работе', 'Выполнен', 'Отменен', 'Отклонен']
        : ['Ожидает подтверждения', 'Отменен'];
    if (!in_array($new_status, $allowedNewStatuses, true)) {
        $_SESSION['message'] = ['text' => 'Недопустимый статус заказа', 'type' => 'danger'];
        header('Location: index.php?page=history');
        exit;
    }

    $posted_products = $_POST['order_products'] ?? [];
    $posted_qtys = $_POST['order_qtys'] ?? [];
    $posted_prices = $_POST['order_prices'] ?? [];

    $db->dbs->beginTransaction();
    try {
        
        $stmt_old_order = $db->dbs->prepare("SELECT id_client, total_sum, status FROM orders WHERE id = :id FOR UPDATE");
        $stmt_old_order->execute([':id' => $order_id]);
        $old_order = $stmt_old_order->fetch(PDO::FETCH_ASSOC);

        if (!$old_order) {
            throw new Exception("Заказ №{$order_id} не найден в системе.");
        }

        $old_status = $old_order['status'] ?: 'Ожидает подтверждения';

        
        $stmt_old_items = $db->dbs->prepare("SELECT id_product, quantity FROM order_items WHERE id_order = :id_order");
        $stmt_old_items->execute([':id_order' => $order_id]);
        $old_items = $stmt_old_items->fetchAll(PDO::FETCH_ASSOC);

        
        $old_is_active = !($old_status === 'Отменен' || $old_status === 'Отклонен');
        $new_is_active = !($new_status === 'Отменен' || $new_status === 'Отклонен');

        
        if ($old_is_active) {
            
            $stmt_return_stock = $db->dbs->prepare("UPDATE products SET hranitsya = hranitsya + :quantity WHERE id = :id");
            foreach ($old_items as $old_item) {
                $stmt_return_stock->execute([
                    ':quantity' => $old_item['quantity'],
                    ':id' => $old_item['id_product']
                ]);
            }

        }

        
        $stmt_del = $db->dbs->prepare("DELETE FROM order_items WHERE id_order = :id_order");
        $stmt_del->execute([':id_order' => $order_id]);

        
        $calculated_total_sum = 0;

        $stmt_ins = $db->dbs->prepare("
            INSERT INTO order_items (id_order, id_product, quantity, price)
            VALUES (:id_order, :id_product, :quantity, :price)
        ");

        $stmt_check_product = $db->dbs->prepare(
            "SELECT hranitsya, name, price, status FROM products WHERE id = :id FOR UPDATE"
        );
        $stmt_update_stock = $db->dbs->prepare(
            "UPDATE products SET hranitsya = hranitsya - :quantity WHERE id = :id"
        );

        foreach ($posted_products as $index => $prod_id) {
            $prod_id = (int)$prod_id;
            $qty = (float)($posted_qtys[$index] ?? 0);
            if ($prod_id <= 0 || $qty <= 0) {
                continue;
            }

            $stmt_check_product->execute([':id' => $prod_id]);
            $product = $stmt_check_product->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new Exception("Товар с ID {$prod_id} не найден в базе данных.");
            }
            if ($product['status'] !== 'Продажа' && $new_is_active) {
                throw new Exception("Товар «{$product['name']}» больше не доступен для продажи.");
            }

            $postedPrice = (float)($posted_prices[$index] ?? 0);
            $single_price = $is_admin && $postedPrice >= 0 ? $postedPrice : (float)$product['price'];
            $calculated_total_sum += $qty * $single_price;

            if ($new_is_active) {
                if ((float)$product['hranitsya'] < $qty) {
                    throw new Exception("Недостаточно товара на складе: «{$product['name']}» (доступно: {$product['hranitsya']} шт., требуется: {$qty} шт.).");
                }
                $stmt_update_stock->execute([':quantity' => $qty, ':id' => $prod_id]);
            }

            $stmt_ins->execute([
                ':id_order' => $order_id,
                ':id_product' => $prod_id,
                ':quantity' => $qty,
                ':price' => $single_price
            ]);
        }

        
        $stmt_order = $db->dbs->prepare("UPDATE orders SET status = :status, total_sum = :total_sum WHERE id = :id");
        $stmt_order->execute([
            ':status' => $new_status,
            ':total_sum' => $calculated_total_sum,
            ':id' => $order_id
        ]);

        
        
        
        $client_id_fifo = $old_order['id_client'];

        
        $overpaid_stmt = $db->dbs->prepare("
            SELECT o.id as old_order_id, (COALESCE(SUM(p.sum), 0) - o.total_sum) as overpayment
            FROM orders o
            LEFT JOIN payments p ON p.id_order = o.id
            WHERE o.id_client = :id_client AND o.status NOT IN ('Отменен', 'Отклонен')
            GROUP BY o.id
            HAVING overpayment > 0.01
        ");
        $overpaid_stmt->execute([':id_client' => $client_id_fifo]);
        $overpaid_orders = $overpaid_stmt->fetchAll(PDO::FETCH_ASSOC);

        
        $unpaid_stmt = $db->dbs->prepare("
            SELECT o.id as unpaid_order_id, (o.total_sum - COALESCE(SUM(p.sum), 0)) as debt
            FROM orders o
            LEFT JOIN payments p ON p.id_order = o.id
            WHERE o.id_client = :id_client AND o.status NOT IN ('Отменен', 'Отклонен')
            GROUP BY o.id
            HAVING debt > 0.01
            ORDER BY o.order_date ASC
        ");
        $unpaid_stmt->execute([':id_client' => $client_id_fifo]);
        $unpaid_orders = $unpaid_stmt->fetchAll(PDO::FETCH_ASSOC);

        $insert_payment = $db->dbs->prepare("INSERT INTO payments (id_order, payment_type, sum, payment_date) VALUES (:id_order, 'Наличные', :sum, CURDATE())");

        
        foreach ($overpaid_orders as $over) {
            $available_funds = (float)$over['overpayment'];

            foreach ($unpaid_orders as &$unpaid) {
                if ($available_funds <= 0.01) break; 
                if ($unpaid['debt'] <= 0.01) continue; 

                $transfer_amount = min($available_funds, $unpaid['debt']);

                
                $insert_payment->execute([
                    ':id_order' => $over['old_order_id'],
                    ':sum' => -$transfer_amount
                ]);

                
                $insert_payment->execute([
                    ':id_order' => $unpaid['unpaid_order_id'],
                    ':sum' => $transfer_amount
                ]);

                $available_funds -= $transfer_amount;
                $unpaid['debt'] -= $transfer_amount;
            }
        }
        

        
        $stmt_recalc_debt = $db->dbs->prepare("
            UPDATE clients c SET c.dolg = (
                (SELECT COALESCE(SUM(total_sum), 0) FROM orders WHERE id_client = c.id AND status NOT IN ('Отменен', 'Отклонен'))
                -
                (SELECT COALESCE(SUM(p.sum), 0) FROM payments p JOIN orders o ON p.id_order = o.id WHERE o.id_client = c.id)
            ) WHERE c.id = :id_client
        ");
        $stmt_recalc_debt->execute([':id_client' => $old_order['id_client']]);

        $db->dbs->commit();

        
        $_SESSION['message'] = [
            'text' => "Заказ №{$order_id} успешно изменен. Остатки на складе и баланс контрагента пересчитаны.",
            'type' => 'success'
        ];

    } catch (Exception $e) {
        $db->dbs->rollBack();
        $_SESSION['message'] = [
            'text' => "Ошибка при сохранении заказа: " . $e->getMessage(),
            'type' => 'danger'
        ];
    }

    header('Location: index.php?page=history&tab=' . ($is_admin ? 'all_orders' : 'user_history'));
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'addPayment') {
    $order_id = (int)($_POST['payment_order_id'] ?? 0);
    $type = trim((string)($_POST['payment_type'] ?? ''));
    $sum = round((float)($_POST['payment_sum'] ?? 0), 2);
    $date = trim((string)($_POST['payment_date'] ?? '')) ?: date('Y-m-d');
    $redirectTab = $is_admin ? 'all_orders' : 'user_history';

    if (!in_array($type, ['Наличные', 'Перевод'], true) || $sum <= 0
        || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $_SESSION['message'] = ['text' => 'Проверьте тип, дату и сумму оплаты', 'type' => 'danger'];
        header("Location: index.php?page=history&tab={$redirectTab}");
        exit;
    }

    $db->dbs->beginTransaction();
    try {
        $orderSql = "
            SELECT o.id, o.id_client, o.id_user, o.total_sum, o.status,
                   COALESCE((SELECT SUM(p.sum) FROM payments p WHERE p.id_order = o.id), 0) AS paid_sum
            FROM orders o WHERE o.id = :id FOR UPDATE
        ";
        $stmtOrder = $db->dbs->prepare($orderSql);
        $stmtOrder->execute(['id' => $order_id]);
        $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
        if (!$order || (!$is_admin && (int)$order['id_user'] !== $current_user_id)) {
            throw new RuntimeException('Заказ не найден или недоступен.');
        }
        if (in_array($order['status'], ['Отменен', 'Отклонен'], true)) {
            throw new RuntimeException('Нельзя регистрировать оплату по отменённому или отклонённому заказу.');
        }
        $outstanding = max(0, round((float)$order['total_sum'] - (float)$order['paid_sum'], 2));
        if ($outstanding <= 0) {
            throw new RuntimeException('Заказ уже полностью оплачен.');
        }


        $stmtPay = $db->dbs->prepare(
            'INSERT INTO payments (id_order, payment_type, sum, payment_date) VALUES (:order_id, :type, :sum, :date)'
        );
        $stmtPay->execute(['order_id' => $order_id, 'type' => $type, 'sum' => $sum, 'date' => $date]);

        $stmtDebt = $db->dbs->prepare("
            UPDATE clients c SET c.dolg = (
                (SELECT COALESCE(SUM(total_sum), 0) FROM orders WHERE id_client = c.id AND status NOT IN ('Отменен', 'Отклонен'))
                -
                (SELECT COALESCE(SUM(p.sum), 0) FROM payments p JOIN orders o ON p.id_order = o.id WHERE o.id_client = c.id)
            ) WHERE c.id = :client_id
        ");
        $stmtDebt->execute(['client_id' => $order['id_client']]);
        $db->dbs->commit();
        $_SESSION['message'] = ['text' => 'Оплата успешно зарегистрирована', 'type' => 'success'];
    } catch (Throwable $e) {
        if ($db->dbs->inTransaction()) $db->dbs->rollBack();
        $_SESSION['message'] = ['text' => 'Оплата не сохранена: ' . $e->getMessage(), 'type' => 'danger'];
    }

    header("Location: index.php?page=history&tab={$redirectTab}");
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deletePayment' && $is_admin) {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $db->dbs->beginTransaction();
    try {
        $stmtFind = $db->dbs->prepare("
            SELECT p.id, p.id_order, o.id_client
            FROM payments p JOIN orders o ON o.id = p.id_order
            WHERE p.id = :id FOR UPDATE
        ");
        $stmtFind->execute(['id' => $payment_id]);
        $payment = $stmtFind->fetch(PDO::FETCH_ASSOC);
        if (!$payment) throw new RuntimeException('Платёж не найден.');

        $db->dbs->prepare('DELETE FROM payments WHERE id = :id')->execute(['id' => $payment_id]);
        $stmtDebt = $db->dbs->prepare("
            UPDATE clients c SET c.dolg = (
                (SELECT COALESCE(SUM(total_sum), 0) FROM orders WHERE id_client = c.id AND status NOT IN ('Отменен', 'Отклонен'))
                -
                (SELECT COALESCE(SUM(p.sum), 0) FROM payments p JOIN orders o ON p.id_order = o.id WHERE o.id_client = c.id)
            ) WHERE c.id = :client_id
        ");
        $stmtDebt->execute(['client_id' => $payment['id_client']]);
        $db->dbs->commit();
        $_SESSION['message'] = ['text' => 'Платёж аннулирован, задолженность пересчитана', 'type' => 'success'];
    } catch (Throwable $e) {
        if ($db->dbs->inTransaction()) $db->dbs->rollBack();
        $_SESSION['message'] = ['text' => 'Не удалось аннулировать платёж: ' . $e->getMessage(), 'type' => 'danger'];
    }
    header('Location: index.php?page=history&tab=global_payments');
    exit;
}


$all_orders = [];
if ($is_admin) {
    $all_orders_query = "
        SELECT o.id, o.order_date, o.total_sum, o.status, o.comment,
               c.client_name, c.fio_predst, u.fio as user_fio,
               COALESCE(SUM(p.sum), 0) as paid_sum
        FROM orders o
        LEFT JOIN clients c ON o.id_client = c.id
        LEFT JOIN users u ON o.id_user = u.id
        LEFT JOIN payments p ON o.id = p.id_order
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ";
    $all_orders = $db->dbs->query($all_orders_query)->fetchAll(PDO::FETCH_ASSOC);
}


$user_orders_query = "
    SELECT o.id, o.order_date, o.total_sum, o.status, o.comment,
           c.client_name, c.fio_predst,
           COALESCE(SUM(p.sum), 0) as paid_sum
    FROM orders o
    LEFT JOIN clients c ON o.id_client = c.id
    LEFT JOIN payments p ON o.id = p.id_order
    WHERE o.id_user = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
";
$stmt_user = $db->dbs->prepare($user_orders_query);
$stmt_user->execute([$current_user_id]);
$user_orders = $stmt_user->fetchAll(PDO::FETCH_ASSOC);


$all_payments_global = [];
if ($is_admin) {
    $global_pay_query = "
        SELECT p.id, p.id_order, p.payment_type, p.sum, p.payment_date, c.client_name
        FROM payments p
        JOIN orders o ON p.id_order = o.id
        JOIN clients c ON o.id_client = c.id
        ORDER BY p.payment_date DESC, p.id DESC
    ";
    $all_payments_global = $db->dbs->query($global_pay_query)->fetchAll(PDO::FETCH_ASSOC);
}



$payments_query = "SELECT id, id_order, payment_type, sum, payment_date FROM payments ORDER BY payment_date DESC, id DESC";
$all_payments_raw = $db->dbs->query($payments_query)->fetchAll(PDO::FETCH_ASSOC);
$payments_by_order = [];
foreach ($all_payments_raw as $p) {
    $payments_by_order[$p['id_order']][] = $p;
}


$items_by_order = [];
$all_items = $db->dbs->query("
    SELECT oi.id_order, oi.id_product, oi.quantity, oi.price AS row_price,
           p.brand, p.name, p.weight, p.price AS current_price
    FROM order_items oi
    JOIN products p ON p.id = oi.id_product
    ORDER BY oi.id_order, oi.id
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($all_items as $item) {
    $items_by_order[$item['id_order']][] = $item;
}

if ($is_admin) {
    $active_tab = $_GET['tab'] ?? 'all_orders';
    if (!in_array($active_tab, ['all_orders', 'global_payments', 'user_history'], true)) {
        $active_tab = 'all_orders';
    }
} else {
    $active_tab = 'user_history';
}


?>

<div class="admin-premium-layout d-flex">
    <main class="admin-content flex-grow-1 p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="text-white m-0 fw-bold"><i class="bi bi-wallet2 text-caramel me-2"></i>Заказы и оплаты</h2>
                <div class="text-white-50 small mt-1">Контроль статусов, состава заказов и задолженности клиентов</div>
            </div>
            <div class="orders-toolbar">
                <div class="search-glass">
                    <i class="bi bi-search"></i>
                    <input type="search" id="orderSearch" class="form-control form-control-glass"
                           placeholder="Номер, клиент, комментарий или статус…"
                           aria-label="Поиск заказов по номеру, клиенту, представителю, комментарию или статусу">
                </div>
            </div>
        </div>

        <ul class="nav nav-pills custom-pills mb-4" id="historyTabs" role="tablist">
            <?php if ($is_admin): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active_tab === 'all_orders' ? 'active' : '' ?>" id="all-orders-tab"
                            data-bs-toggle="tab" data-bs-target="#all_orders" type="button" role="tab">
                        <i class="bi bi-globe me-2"></i>Все заказы
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active_tab === 'global_payments' ? 'active' : '' ?>"
                            id="global-payments-tab" data-bs-toggle="tab" data-bs-target="#global_payments"
                            type="button" role="tab">
                        <i class="bi bi-cash-coin me-2"></i>История всех оплат
                    </button>
                </li>
            <?php endif; ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $active_tab === 'user_history' ? 'active' : '' ?>" id="user-history-tab"
                        data-bs-toggle="tab" data-bs-target="#user_history" type="button" role="tab">
                    <i class="bi bi-person-circle me-2"></i><?= $is_admin ? 'Моя личная история' : 'История моих заказов' ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" href="index.php?page=neoplach" type="button" role="tab">
                    <i class="bi bi-person-circle me-2"></i>Неоплаченные накладные
                </a>
            </li>
        </ul>

        <div class="tab-content" id="historyTabsContent">

            <?php if ($is_admin): ?>
                <div class="tab-pane fade <?= $active_tab === 'all_orders' ? 'show active' : '' ?>" id="all_orders"
                     role="tabpanel">
                    <div class="content-glass-card p-4">
                        <div class="table-responsive" style="overflow-x: visible;">
                            <table class="table admin-table align-middle">
                                <thead>
                                <tr>
                                    <th width="6%">№</th>
                                    <th width="11%">Дата</th>
                                    <th width="20%">Клиент</th>
                                    <th width="14%">Представитель</th>
                                    <th width="12%">Сумма</th>
                                    <th width="11%">Долг</th>
                                    <th width="13%">Статус</th>
                                    <th width="13%" class="text-end pe-3">Действия</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($all_orders)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-white-50 py-5">Заказов в базе данных не
                                            обнаружено
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($all_orders as $order):
                                        $current_status = $normalize_order_status($order['status'] ?? '');
                                        $debt = in_array($current_status, ['Отменен', 'Отклонен'], true) ? 0 : max(0, (float)$order['total_sum'] - (float)$order['paid_sum']);
                                        $order_payments = $payments_by_order[$order['id']] ?? [];
                                        $badge = $status_badges[$current_status] ?? ['bg' => 'rgba(255,255,255,0.1)', 'text' => '#fff', 'border' => 'none'];

                                        $items = $items_by_order[$order['id']] ?? [];
                                        $order_comment = trim((string)($order['comment'] ?? ''));
                                        $order_comment_preview = $order_comment;
                                        if ($order_comment_preview !== '') {
                                            $order_comment_preview = function_exists('mb_strimwidth')
                                                ? mb_strimwidth($order_comment_preview, 0, 76, '…', 'UTF-8')
                                                : (strlen($order_comment_preview) > 76
                                                    ? substr($order_comment_preview, 0, 73) . '...'
                                                    : $order_comment_preview);
                                        }

                                        $json_items = [];
                                        foreach ($items as $it) {
                                            $qty = (float)$it['quantity'];
                                            $single_price = (float)$it['row_price'];

                                            $json_items[] = [
                                                'id_product' => $it['id_product'],
                                                'qty' => $qty,
                                                'price' => $single_price
                                            ];
                                        }
                                        ?>
                                        <tr class="order-main-row"
                                            data-status="<?= htmlspecialchars($current_status, ENT_QUOTES, 'UTF-8') ?>"
                                            data-search="<?= htmlspecialchars(
                                                mb_strtolower(
                                                    $order['id'] . ' ' .
                                                    ($order['client_name'] ?? '') . ' ' .
                                                    ($order['fio_predst'] ?? '') . ' ' .
                                                    ($order['user_fio'] ?? '') . ' ' .
                                                    ($order['comment'] ?? '') . ' ' .
                                                    $current_status,
                                                    'UTF-8'
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">
                                            <td class="text-white fw-bold">#<?= $order['id'] ?></td>
                                            <td>
                                                <div class="text-white fw-bold"><?= date('d.m.Y', strtotime($order['order_date'])) ?></div>
                                                <div class="text-caramel small fw-bold"><?= date('H:i', strtotime($order['order_date'])) ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-white"><?= htmlspecialchars($order['client_name'] ?? 'Не указан') ?></div>
                                                <div class="text-light-translucent small"><i
                                                            class="bi bi-person me-1"></i><?= htmlspecialchars($order['fio_predst'] ?? '') ?>
                                                </div>
                                                <?php if ($order_comment !== ''): ?>
                                                    <div class="order-comment-preview mt-2"
                                                         title="<?= htmlspecialchars($order_comment, ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="bi bi-chat-left-text me-1"></i>
                                                        <?= htmlspecialchars($order_comment_preview, ENT_QUOTES, 'UTF-8') ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-white-50 small"><i
                                                        class="bi bi-briefcase me-1"></i><?= htmlspecialchars($order['user_fio'] ?? 'Удален') ?>
                                            </td>
                                            <td class="text-white fw-bold"><?= number_format($order['total_sum'], 2, '.', ' ') ?>
                                                ₽
                                            </td>
                                            <td class="<?= $debt > 0 ? 'text-danger' : 'text-success' ?> fw-bold"><?= number_format($debt, 2, '.', ' ') ?>
                                                ₽
                                            </td>
                                            <td>
                                                <span class="badge custom-status-badge"
                                                      style="background: <?= $badge['bg'] ?>; color: <?= $badge['text'] ?>; border: <?= $badge['border'] ?>;">
                                                    <?= htmlspecialchars($current_status) ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-3">
                                                <button class="btn btn-sm btn-outline-secondary me-1 text-caramel"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#sostavAll<?= $order['id'] ?>">
                                                    <i class="bi bi-chevron-down"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-warning me-1 btn-edit-order"
                                                        data-id="<?= $order['id'] ?>"
                                                        data-status="<?= htmlspecialchars($current_status) ?>"
                                                        data-items='<?= json_encode($json_items, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                                    <i class="bi bi-pencil-square"></i></button>
                                                <button class="btn btn-sm btn-success btn-payments-modal"
                                                        data-id="<?= $order['id'] ?>"
                                                        data-sum="<?= $order['total_sum'] ?>" data-debt="<?= $debt ?>"
                                                        data-can-pay="<?= $debt > 0 && !in_array($current_status, ['Отменен', 'Отклонен'], true) ? '1' : '0' ?>"
                                                        data-payments='<?= json_encode($order_payments, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                                    <i class="bi bi-wallet2"></i></button>
                                                <a href="export/export_rashod.php?order_id=<?= $order['id'] ?>"
                                                   target="_blank"
                                                   class="btn btn-sm btn-outline-warning"
                                                   title="Печать накладной">
                                                    <i class="bi bi-printer"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr class="order-details-row p-0 border-0" style="display: none;">
                                            <td colspan="8" class="p-0 border-0">
                                                <div class="collapse" id="sostavAll<?= $order['id'] ?>">
                                                    <div class="p-4 m-2 rounded-3 inner-sostav-card">
                                                        <div class="order-comment-block <?= $order_comment === '' ? 'order-comment-empty' : '' ?>">
                                                            <div class="order-comment-label">
                                                                <i class="bi bi-chat-left-text me-2"></i>Комментарий к
                                                                заказу
                                                            </div>
                                                            <div class="order-comment-text">
                                                                <?= $order_comment !== ''
                                                                    ? nl2br(htmlspecialchars($order_comment, ENT_QUOTES, 'UTF-8'))
                                                                    : 'Комментарий не указан' ?>
                                                            </div>
                                                        </div>
                                                        <table class="table table-sm table-borderless text-white m-0">
                                                            <thead>
                                                            <tr style="border-bottom: 1px solid rgba(140,100,60,0.18);">
                                                                <th>Товар</th>
                                                                <th>Кол-во</th>
                                                                <th class="text-end">Цена</th>
                                                                <th class="text-end">Итого</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            <?php foreach ($items as $item): ?>
                                                                <tr style="border-bottom: 1px solid rgba(140,100,60,0.10);">
                                                                    <td class="py-2">
                                                                        <?= htmlspecialchars(trim((string)$item['brand'] . ' ' . (string)$item['name']), ENT_QUOTES, 'UTF-8') ?>
                                                                        <?php if ((float)($item['weight'] ?? 0) > 0): ?>
                                                                            <span class="text-white-50">
                                                                                — <?= htmlspecialchars(rtrim(rtrim(number_format((float)$item['weight'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?> г
                                                                            </span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="py-2"><?= (float)$item['quantity'] ?>
                                                                        шт.
                                                                    </td>
                                                                    <td class="py-2 text-end text-white-50"><?= number_format(($item['quantity'] > 0 ? $item['row_price'] : 0), 2, '.', ' ') ?>
                                                                        ₽
                                                                    </td>
                                                                    <td class="py-2 text-end text-caramel fw-bold"><?= number_format($item['row_price'] * $item['quantity'], 2, '.', ' ') ?>
                                                                        ₽
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade <?= $active_tab === 'global_payments' ? 'show active' : '' ?>"
                     id="global_payments" role="tabpanel">
                    <div class="content-glass-card p-4">
                        <div class="table-responsive">
                            <table class="table admin-table align-middle">
                                <thead>
                                <tr>
                                    <th width="8%">ID</th>
                                    <th width="14%">Дата внесения</th>
                                    <th width="12%">Заказ №</th>
                                    <th width="28%">Контрагент (Клиент)</th>
                                    <th width="15%">Тип расчета</th>
                                    <th width="15%" class="text-end">Сумма платежа</th>
                                    <th width="8%" class="text-end pe-3">Опции</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($all_payments_global)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-white-50 py-5">Платежные транзакции
                                            отсутствуют
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($all_payments_global as $pay): ?>
                                        <tr class="order-main-row"
                                            data-search="<?= htmlspecialchars(
                                                mb_strtolower(
                                                    $pay['id'] . ' ' .
                                                    $pay['id_order'] . ' ' .
                                                    ($pay['client_name'] ?? '') . ' ' .
                                                    $pay['payment_type'],
                                                    'UTF-8'
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">
                                            <td class="text-white-50">#<?= $pay['id'] ?></td>
                                            <td class="text-white fw-bold"><?= date('d.m.Y', strtotime($pay['payment_date'])) ?></td>
                                            <td class="text-caramel fw-bold">Заказ #<?= $pay['id_order'] ?></td>
                                            <td class="text-white fw-bold"><?= htmlspecialchars($pay['client_name'] ?? 'Неизвестен') ?></td>
                                            <td>
                                                <span class="badge py-2 px-3 rounded-pill"
                                                      style="background: rgba(184,134,11,0.12); color: #4A3728; border: 1px solid rgba(184,134,11,0.30)">
                                                    <?= $pay['payment_type'] === 'Наличные' ? '💵 Наличные' : '💳 Перевод' ?>
                                                </span>
                                            </td>
                                            <td class="text-end text-success fw-bold fs-5">
                                                +<?= number_format($pay['sum'], 2, '.', ' ') ?> ₽
                                            </td>
                                            <td class="text-end pe-3">
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger border-0 rounded-circle p-2"
                                                        onclick="confirmDeletePayment(<?= $pay['id'] ?>)"
                                                        title="Аннулировать платеж">
                                                    <i class="bi bi-trash fs-6"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="tab-pane fade <?= $active_tab === 'user_history' ? 'show active' : '' ?>" id="user_history"
                 role="tabpanel">
                <div class="content-glass-card p-4">
                    <div class="table-responsive" style="overflow-x: visible;">
                        <table class="table admin-table align-middle">
                            <thead>
                            <tr>
                                <th width="8%">№</th>
                                <th width="12%">Дата</th>
                                <th width="25%">Клиент / Адрес</th>
                                <th width="14%">Сумма заказа</th>
                                <th width="14%">Остаток долга</th>
                                <th width="14%">Статус</th>
                                <th width="13%" class="text-end pe-3">Действия</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($user_orders)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-white-50 py-5">У вас пока нет оформленных
                                        заказов
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($user_orders as $order):
                                    $current_status = $normalize_order_status($order['status'] ?? '');
                                    $debt = in_array($current_status, ['Отменен', 'Отклонен'], true) ? 0 : max(0, (float)$order['total_sum'] - (float)$order['paid_sum']);
                                    $order_payments = $payments_by_order[$order['id']] ?? [];
                                    $badge = $status_badges[$current_status] ?? ['bg' => 'rgba(255,255,255,0.1)', 'text' => '#fff', 'border' => 'none'];

                                    $items = $items_by_order[$order['id']] ?? [];
                                    $order_comment = trim((string)($order['comment'] ?? ''));
                                    $order_comment_preview = $order_comment;
                                    if ($order_comment_preview !== '') {
                                        $order_comment_preview = function_exists('mb_strimwidth')
                                            ? mb_strimwidth($order_comment_preview, 0, 76, '…', 'UTF-8')
                                            : (strlen($order_comment_preview) > 76
                                                ? substr($order_comment_preview, 0, 73) . '...'
                                                : $order_comment_preview);
                                    }

                                    $json_items = [];
                                    foreach ($items as $it) {
                                        $qty = (float)$it['quantity'];
                                        $single_price = (float)$it['row_price'];

                                        $json_items[] = [
                                            'id_product' => $it['id_product'],
                                            'qty' => $qty,
                                            'price' => $single_price
                                        ];
                                    }
                                    ?>
                                    <tr class="order-main-row"
                                        data-status="<?= htmlspecialchars($current_status, ENT_QUOTES, 'UTF-8') ?>"
                                        data-search="<?= htmlspecialchars(
                                            mb_strtolower(
                                                $order['id'] . ' ' .
                                                ($order['client_name'] ?? '') . ' ' .
                                                ($order['fio_predst'] ?? '') . ' ' .
                                                ($order['comment'] ?? '') . ' ' .
                                                $current_status,
                                                'UTF-8'
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">
                                        <td class="text-white fw-bold">#<?= $order['id'] ?></td>
                                        <td>
                                            <div class="text-white fw-bold"><?= date('d.m.Y', strtotime($order['order_date'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-white"><?= htmlspecialchars($order['client_name'] ?? 'Не указан') ?></div>
                                            <?php if ($order_comment !== ''): ?>
                                                <div class="order-comment-preview mt-2"
                                                     title="<?= htmlspecialchars($order_comment, ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="bi bi-chat-left-text me-1"></i>
                                                    <?= htmlspecialchars($order_comment_preview, ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-white fw-bold"><?= number_format($order['total_sum'], 2, '.', ' ') ?>
                                            ₽
                                        </td>
                                        <td class="<?= $debt > 0 ? 'text-danger' : 'text-success' ?> fw-bold"><?= number_format($debt, 2, '.', ' ') ?>
                                            ₽
                                        </td>
                                        <td>
                                            <span class="badge custom-status-badge"
                                                  style="background: <?= $badge['bg'] ?>; color: <?= $badge['text'] ?>; border: <?= $badge['border'] ?>;">
                                                <?= htmlspecialchars($current_status) ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-3">
                                            <button class="btn btn-sm btn-outline-secondary me-1 text-caramel"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#sostavAll<?= $order['id'] ?>">
                                                <i class="bi bi-chevron-down"></i>
                                            </button>

                                            <?php if (in_array($current_status, ['Ожидает подтверждения', 'Отменен'])): ?>
                                                <button class="btn btn-sm btn-outline-warning me-1 btn-edit-order"
                                                        data-id="<?= $order['id'] ?>"
                                                        data-status="<?= htmlspecialchars($current_status) ?>"
                                                        data-items='<?= json_encode($json_items, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                            <?php endif; ?>

                                            <a href="export/export_rashod.php?order_id=<?= $order['id'] ?>"
                                               target="_blank" class="btn btn-sm btn-outline-warning me-1"
                                               title="Печать накладной">
                                                <i class="bi bi-printer"></i>
                                            </a>

                                            <button class="btn btn-sm btn-outline-success btn-payments-modal"
                                                    data-id="<?= $order['id'] ?>" data-sum="<?= $order['total_sum'] ?>"
                                                    data-debt="<?= $debt ?>"
                                                    data-can-pay="<?= $debt > 0 && !in_array($current_status, ['Отменен', 'Отклонен'], true) ? '1' : '0' ?>"
                                                    data-payments='<?= json_encode($order_payments, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                                <i class="bi bi-wallet2"></i></button>
                                        </td>
                                    </tr>
                                    <tr class="order-details-row p-0 border-0" style="display: none;">
                                        <td colspan="7" class="p-0 border-0">
                                            <div class="collapse" id="sostavAll<?= $order['id'] ?>">
                                                <div class="p-4 m-2 rounded-3 inner-sostav-card">
                                                    <div class="order-comment-block <?= $order_comment === '' ? 'order-comment-empty' : '' ?>">
                                                        <div class="order-comment-label">
                                                            <i class="bi bi-chat-left-text me-2"></i>Комментарий к
                                                            заказу
                                                        </div>
                                                        <div class="order-comment-text">
                                                            <?= $order_comment !== ''
                                                                ? nl2br(htmlspecialchars($order_comment, ENT_QUOTES, 'UTF-8'))
                                                                : 'Комментарий не указан' ?>
                                                        </div>
                                                    </div>
                                                    <table class="table table-sm table-borderless text-white m-0">
                                                        <thead>
                                                        <tr style="border-bottom: 1px solid rgba(140,100,60,0.18);">
                                                            <th>Товар</th>
                                                            <th>Кол-во</th>
                                                            <th class="text-end">Цена</th>
                                                            <th class="text-end">Итого</th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        <?php foreach ($items as $item): ?>
                                                            <tr style="border-bottom: 1px solid rgba(140,100,60,0.10);">
                                                                <td class="py-2">
                                                                    <?= htmlspecialchars(trim((string)$item['brand'] . ' ' . (string)$item['name']), ENT_QUOTES, 'UTF-8') ?>
                                                                    <?php if ((float)($item['weight'] ?? 0) > 0): ?>
                                                                        <span class="text-white-50">
                                                                                — <?= htmlspecialchars(rtrim(rtrim(number_format((float)$item['weight'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?> г
                                                                            </span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="py-2"><?= (float)$item['quantity'] ?>шт.
                                                                </td>
                                                                <td class="py-2 text-end text-white"><?= number_format($item['row_price'], 2, '.', ' ') ?>
                                                                    ₽
                                                                </td>
                                                                <td class="py-2 text-end text-caramel fw-bold"><?= number_format($item['row_price'] * $item['quantity'], 2, '.', ' ') ?>
                                                                    ₽
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php if ($is_admin): ?>
    <form id="deletePaymentForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="deletePayment">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="payment_id" id="deletePaymentIdInput">
    </form>
<?php endif; ?>

<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content admin-modal-premium">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color:#2C2422;"><i class="bi bi-wallet2 text-success me-2"></i>Оплаты
                    заказа
                    #<span id="payModalOrderIdDisplay"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between mb-3 p-3 rounded"
                     style="background: rgba(247,243,238,0.70);">
                    <div><span class="text-muted small">Сумма заказа:</span><br><span class="fw-bold"
                                                                                      style="color:#2C2422;"
                                                                                      id="payModalTotal">0.00</span>
                        ₽
                    </div>
                    <div class="text-end"><span class="text-muted small">Остаток долга:</span><br><span
                                class="text-danger fw-bold" id="payModalDebt">0.00</span> ₽
                    </div>
                </div>

                <h6 class="text-caramel mb-2 fw-bold text-uppercase small">История платежей</h6>
                <div class="table-responsive mb-4" style="max-height: 200px; overflow-y: auto;">
                    <table class="table table-sm table-borderless m-0 align-middle">
                        <tbody id="payModalHistoryContainer"></tbody>
                    </table>
                </div>

                <h6 class="text-caramel mb-2 fw-bold text-uppercase small">Внести новую оплату</h6>
                <div id="paymentUnavailableNotice" class="alert alert-secondary py-2 small d-none">Заказ полностью
                    оплачен либо не принимает оплаты в текущем статусе.
                </div>
                <form method="POST" id="paymentCreateForm">
                    <input type="hidden" name="action" value="addPayment">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="payment_order_id" id="payModalFormOrderId">

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <select name="payment_type" class="form-select border-caramel"
                                    required>
                                <option value="Наличные">Наличные</option>
                                <option value="Перевод">Перевод</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <input type="date" name="payment_date"
                                   class="form-control border-caramel" value="<?= date('Y-m-d') ?>"
                                   required>
                        </div>
                    </div>
                    <div class="input-group">
                        <input type="number" name="payment_sum" id="payModalFormSum"
                               class="form-control border-success-light" min="0.01" step="0.01"
                               placeholder="Сумма" required>
                        <span class="input-group-text bg-success-light border-success-light text-white">₽</span>
                        <button type="submit" id="paymentSubmitButton" class="btn btn-success fw-bold">Внести</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="globalEditOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content admin-modal-premium">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color:#2C2422;"><i
                            class="bi bi-pencil-square text-caramel me-2"></i>Редактирование
                    состава #<span id="modalOrderTitleId"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="saveFullOrder">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="order_id" id="modalOrderIdInput">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="text-caramel fw-bold small mb-2 text-uppercase">Статус выполнения</label>
                            <select name="status" id="modalOrderStatusSelect"
                                    class="form-select border-caramel fw-bold">
                                <option value="Ожидает подтверждения">Ожидает подтверждения</option>
                                <option value="Отменен">Отменен</option>

                                <?php if ($is_admin): ?>
                                    <option value="Подтверждён">Подтверждён</option>
                                    <option value="В работе">В работе</option>
                                    <option value="Выполнен">Выполнен</option>
                                    <option value="Отклонен">Отклонен</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end justify-content-end">
                            <div class="text-end pe-2">
                                <div class="text-muted small text-uppercase">Общая сумма заказа:</div>
                                <div class="fs-4 fw-bold text-caramel"><span id="modalGrandTotalDisplay">0.00</span> ₽
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                        <h6 class="m-0 fw-bold text-uppercase small" style="color:#2C2422;"><i
                                    class="bi bi-boxes me-2"></i>Товарные позиции</h6>
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3" id="btnModalAddRow"><i
                                    class="bi bi-plus-lg me-1"></i> Добавить
                        </button>
                    </div>

                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        <table class="table table-borderless align-middle m-0" id="modalItemsTable">
                            <thead>
                            <tr class="text-caramel border-bottom"
                                style="font-size: 0.8rem; text-transform: uppercase;">
                                <th width="50%">Наименование</th>
                                <th width="20%">Кол-во</th>
                                <th width="15%">Цена</th>
                                <th width="10%">Сумма</th>
                                <th width="5%"></th>
                            </tr>
                            </thead>
                            <tbody id="modalItemsContainer"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold text-dark"
                            style="background: #B8860B; border: none;">Сохранить
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    
    .content-glass-card {
        background: rgba(255, 255, 255, 0.90) !important;
        border: 1px solid rgba(180, 140, 90, 0.22);
        border-radius: 16px;
        min-height: 82vh;
        box-shadow: 0 8px 32px rgba(80, 50, 20, 0.10);
        color: #2C2422;
    }

    
    .admin-modal-premium {
        background: #FFFFFF !important;
        border: 2px solid rgba(184, 134, 11, 0.40) !important;
        box-shadow: 0 10px 40px rgba(80, 50, 20, 0.18);
        border-radius: 16px;
        color: #2C2422;
    }

    .text-caramel {
        color: #B8860B !important;
    }

    .text-light-translucent {
        color: #6B5A4E !important;
    }

    
    .custom-pills .nav-link {
        color: #6B5A4E;
        border: 1px solid rgba(184, 134, 11, 0.25);
        border-radius: 30px;
        padding: 8px 24px;
        margin-right: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .custom-pills .nav-link:hover {
        background: rgba(184, 134, 11, 0.10);
        color: #2C2422;
    }

    .custom-pills .nav-link.active {
        background: #B8860B;
        color: #FFFFFF !important;
        border-color: #B8860B;
    }

    
    .admin-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 12px;
        color: #2C2422;
    }

    .admin-table th {
        color: #B8860B;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
        border: none !important;
        padding: 8px 16px;
    }

    .order-main-row td {
        background: rgba(255, 255, 255, 0.80) !important;
        padding: 16px;
        border-top: 1px solid rgba(180, 140, 90, 0.14);
        border-bottom: 1px solid rgba(180, 140, 90, 0.14);
        vertical-align: middle;
        color: #2C2422;
    }

    .order-main-row td:first-child {
        border-left: 1px solid rgba(180, 140, 90, 0.14);
        border-top-left-radius: 10px;
        border-bottom-left-radius: 10px;
    }

    .order-main-row td:last-child {
        border-right: 1px solid rgba(180, 140, 90, 0.14);
        border-top-right-radius: 10px;
        border-bottom-right-radius: 10px;
    }

    .order-main-row:hover td {
        background: rgba(184, 134, 11, 0.07) !important;
        border-color: rgba(184, 134, 11, 0.28);
    }

    
    .custom-status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.8rem;
        display: inline-block;
    }

    
    .order-details-row td {
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
    }

    .inner-sostav-card {
        background: rgba(247, 243, 238, 0.80) !important;
        border: 1px solid rgba(184, 134, 11, 0.22);
        box-shadow: inset 0 0 15px rgba(80, 50, 20, 0.05);
        color: #2C2422;
    }

    .order-comment-preview {
        max-width: 100%;
        color: #7A624F;
        font-size: 0.76rem;
        line-height: 1.35;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .order-comment-preview i {
        color: #B8860B;
    }

    .order-comment-block {
        margin-bottom: 18px;
        padding: 14px 16px;
        border: 1px solid rgba(184, 134, 11, 0.24);
        border-radius: 12px;
        background: rgba(255, 249, 238, 0.92);
    }

    .order-comment-label {
        margin-bottom: 6px;
        color: #9A6A00;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .order-comment-text {
        color: #3D3028;
        font-size: 0.92rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    .order-comment-empty {
        background: rgba(247, 243, 238, 0.65);
        border-style: dashed;
    }

    .order-comment-empty .order-comment-text {
        color: #9B8880;
        font-style: italic;
    }

    
    .search-glass {
        position: relative;
    }

    .search-glass i {
        position: absolute;
        left: 15px;
        top: 11px;
        color: #B8860B;
    }

    .form-control-glass {
        background: #F7F3EE !important;
        border: 1px solid rgba(184, 134, 11, 0.30) !important;
        border-radius: 20px;
        padding: 8px 16px 8px 42px;
        color: #2C2422 !important;
        width: 320px;
        font-weight: 500;
    }

    .form-control-glass:focus {
        background: #FFFFFF !important;
        border-color: #B8860B !important;
        box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.15);
        color: #2C2422 !important;
    }

    
    .modal-item-select,
    .modal-item-qty,
    .modal-item-price {
        background: #F7F3EE !important;
        border: 1px solid rgba(140, 100, 60, 0.25) !important;
        color: #2C2422 !important;
    }

    
    .text-white {
        color: #2C2422 !important;
    }

    .text-white-50 {
        color: #9B8880 !important;
    }

    .text-muted {
        color: #9B8880 !important;
    }

    .border-white {
        border-color: rgba(180, 140, 90, 0.20) !important;
    }

    .border-secondary {
        border-color: rgba(140, 100, 60, 0.25) !important;
    }

    
    .progress {
        background: rgba(200, 180, 155, 0.25) !important;
    }

    
    .border-caramel {
        background: #F7F3EE !important;
        border: 1px solid rgba(184, 134, 11, 0.35) !important;
        color: #2C2422 !important;
    }

    .border-caramel:focus {
        background: #fff !important;
        border-color: #B8860B !important;
        box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.15) !important;
        color: #2C2422 !important;
    }

    .border-success-light {
        background: #F7F3EE !important;
        border-color: rgba(40, 167, 69, 0.40) !important;
        color: #2C2422 !important;
    }

    .bg-success-light {
        background: #28a745 !important;
    }

    
    #payModalHistoryContainer tr {
        color: #2C2422;
    }

    .orders-toolbar {
        width: min(100%, 430px);
    }

    .orders-toolbar .search-glass,
    .orders-toolbar .form-control-glass {
        width: 100%;
    }

    .order-filter-empty td {
        text-align: center;
        padding: 40px !important;
        color: #8a7c74 !important;
    }

    @media (max-width: 900px) {
        .orders-toolbar {
            width: 100%;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const allProducts = <?= json_encode($all_products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));

        const editModal = new bootstrap.Modal(document.getElementById('globalEditOrderModal'));

        
        window.confirmDeletePayment = function (paymentId) {
            if (confirm('Вы уверены, что хотите аннулировать этот платеж? Сумма будет автоматически возвращена в долг клиента.')) {
                document.getElementById('deletePaymentIdInput').value = paymentId;
                document.getElementById('deletePaymentForm').submit();
            }
        };

        document.querySelectorAll('.btn-edit-order').forEach(btn => {
            btn.addEventListener('click', function () {
                const orderId = this.getAttribute('data-id');
                const status = this.getAttribute('data-status');
                let items = JSON.parse(this.getAttribute('data-items') || '[]');

                document.getElementById('modalOrderTitleId').textContent = orderId;
                document.getElementById('modalOrderIdInput').value = orderId;
                document.getElementById('modalOrderStatusSelect').value = status || 'Ожидает подтверждения';

                const container = document.getElementById('modalItemsContainer');
                container.innerHTML = '';

                if (items.length > 0) {
                    items.forEach(item => addOrderRow(item.id_product, item.qty, item.price));
                } else {
                    addOrderRow();
                }
                calculateGrandTotal();
                editModal.show();
            });
        });

        document.getElementById('btnModalAddRow').addEventListener('click', () => addOrderRow());

        function addOrderRow(selectedId = 0, qty = 1, price = 0) {
            const container = document.getElementById('modalItemsContainer');
            const tr = document.createElement('tr');
            tr.className = 'modal-product-row border-bottom border-secondary-subtle';

            let optionsHTML = '<option value="0" disabled ' + (selectedId === 0 ? 'selected' : '') + '>Выберите товар...</option>';
            allProducts.forEach(p => {
                const weight = Number.parseFloat(p.weight || 0);
                const weightText = Number.isFinite(weight) && weight > 0
                    ? ` — ${String(weight).replace(/\.0+$/, '')} г`
                    : '';
                optionsHTML += `<option value="${p.id}" data-price="${p.price}" ${p.id == selectedId ? 'selected' : ''}>${p.brand} ${p.name}${weightText}</option>`;
            });

            tr.innerHTML = `
                <td><select name="order_products[]" class="form-select form-select-sm modal-item-select" required>${optionsHTML}</select></td>
                <td><div class="input-group input-group-sm"><input type="number" name="order_qtys[]" class="form-control modal-item-qty" min="0.01" step="any" value="${qty}" required><span class="input-group-text bg-light border-caramel text-secondary">шт</span></div></td>
                <td><input type="number" name="order_prices[]" class="form-control form-control-sm modal-item-price" min="0" step="0.01" value="${price}" required></td>
                <td class="text-end fw-bold text-caramel pt-3"><span class="row-total-val">${(qty * price).toFixed(2)}</span> ₽</td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-row"><i class="bi bi-trash"></i></button></td>
            `;
            container.appendChild(tr);

            const selectEl = tr.querySelector('.modal-item-select');
            const priceInput = tr.querySelector('.modal-item-price');
            const qtyInput = tr.querySelector('.modal-item-qty');

            selectEl.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                priceInput.value = parseFloat(opt.dataset.price || 0).toFixed(2);
                calculateRowTotal(tr);
            });

            qtyInput.addEventListener('input', () => calculateRowTotal(tr));
            priceInput.addEventListener('input', () => calculateRowTotal(tr));

            tr.querySelector('.btn-remove-row').addEventListener('click', () => {
                tr.remove();
                calculateGrandTotal();
            });
        }

        function calculateRowTotal(row) {
            const qty = parseFloat(row.querySelector('.modal-item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.modal-item-price').value) || 0;
            row.querySelector('.row-total-val').textContent = (qty * price).toFixed(2);
            calculateGrandTotal();
        }

        function calculateGrandTotal() {
            let total = 0;
            document.querySelectorAll('.modal-product-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.modal-item-qty').value) || 0;
                const price = parseFloat(row.querySelector('.modal-item-price').value) || 0;
                total += qty * price;
            });
            document.getElementById('modalGrandTotalDisplay').textContent = total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, " ");
        }

        
        
        const searchInput = document.getElementById('orderSearch');

        function normalizeSearchValue(value) {
            return String(value ?? '')
                .normalize('NFKC')
                .replace(/[\u00A0\u2007\u202F\u200B-\u200D\uFEFF]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim()
                .toLocaleLowerCase('ru-RU');
        }

        const knownStatuses = new Set([
            'Ожидает подтверждения',
            'Подтверждён',
            'В работе',
            'Выполнен',
            'Отменен',
            'Отклонен'
        ].map(normalizeSearchValue));

        function applyOrderFilters() {
            const activeTab = document.querySelector('.tab-pane.active');
            if (!activeTab) return;

            const query = normalizeSearchValue(searchInput?.value);
            const exactStatusSearch = knownStatuses.has(query);
            let visible = 0;

            activeTab.querySelectorAll('.order-main-row').forEach(row => {
                const rowStatus = normalizeSearchValue(row.dataset.status);
                const searchableText = normalizeSearchValue(
                    `${row.dataset.search || ''} ${row.textContent || ''}`
                );

                const show = !query || (
                    exactStatusSearch
                        ? rowStatus === query
                        : searchableText.includes(query)
                );

                row.style.display = show ? '' : 'none';
                if (show) visible++;

                const nextRow = row.nextElementSibling;
                if (!show && nextRow?.classList.contains('order-details-row')) {
                    nextRow.style.display = 'none';
                    nextRow.querySelector('.collapse')?.classList.remove('show');
                }
            });

            let emptyRow = activeTab.querySelector('.order-filter-empty');
            if (!emptyRow) {
                const table = activeTab.querySelector('table');
                const tbody = table?.tBodies[0];
                if (tbody) {
                    emptyRow = document.createElement('tr');
                    emptyRow.className = 'order-filter-empty';
                    const colspan = table.tHead?.rows[0]?.cells.length || 1;
                    emptyRow.innerHTML = `<td colspan="${colspan}"><i class="bi bi-search me-2"></i>По заданным условиям ничего не найдено</td>`;
                    tbody.appendChild(emptyRow);
                }
            }

            if (emptyRow) {
                emptyRow.classList.toggle('d-none', visible !== 0);
            }
        }

        searchInput?.addEventListener('input', applyOrderFilters);
        document.querySelectorAll('#historyTabs [data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('shown.bs.tab', event => {
                const target = event.target.getAttribute('data-bs-target')?.replace('#', '');
                if (target) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', target);
                    history.replaceState({}, '', url);
                }
                applyOrderFilters();
            });
        });
        applyOrderFilters();

        
        document.querySelectorAll('.btn-payments-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                const orderId = this.getAttribute('data-id');
                const totalSum = parseFloat(this.getAttribute('data-sum'));
                const debt = Math.max(0, parseFloat(this.getAttribute('data-debt')) || 0);
                const canPay = this.getAttribute('data-can-pay') === '1';
                const payments = JSON.parse(this.getAttribute('data-payments') || '[]');

                document.getElementById('payModalOrderIdDisplay').textContent = orderId;
                document.getElementById('payModalFormOrderId').value = orderId;
                document.getElementById('payModalTotal').textContent = totalSum.toFixed(2);
                document.getElementById('payModalDebt').textContent = debt.toFixed(2);
                const sumInput = document.getElementById('payModalFormSum');
                const paymentForm = document.getElementById('paymentCreateForm');
                const submitButton = document.getElementById('paymentSubmitButton');
                const unavailableNotice = document.getElementById('paymentUnavailableNotice');
                sumInput.value = canPay ? debt.toFixed(2) : '';
                paymentForm.querySelectorAll('input, select, button').forEach(control => {
                    if (control.name !== 'action' && control.name !== 'payment_order_id') control.disabled = !canPay;
                });
                submitButton.disabled = !canPay;
                unavailableNotice.classList.toggle('d-none', canPay);

                const histContainer = document.getElementById('payModalHistoryContainer');
                histContainer.innerHTML = '';

                if (payments.length === 0) {
                    histContainer.innerHTML = '<tr><td class="text-muted text-center py-3">Оплат по этому заказу еще нет</td></tr>';
                } else {
                    payments.forEach(p => {
                        let icon = p.payment_type === 'Наличные' ? '<i class="bi bi-cash me-2"></i>' : '<i class="bi bi-credit-card me-2"></i>';
                        let dateArr = p.payment_date.split('-');
                        let formattedDate = `${dateArr[2]}.${dateArr[1]}.${dateArr[0]}`;

                        histContainer.innerHTML += `
                            <tr style="border-bottom: 1px solid rgba(140,100,60,0.10);">
                                <td class="py-2 text-muted small">${formattedDate}</td>
                                <td class="py-2">${icon}${p.payment_type}</td>
                                <td class="py-2 text-end text-success fw-bold">+${parseFloat(p.sum).toFixed(2)} ₽</td>
                            </tr>
                        `;
                    });
                }
                paymentModal.show();
            });
        });
    });
    document.querySelectorAll('.order-details-row .collapse').forEach(collapseEl => {
        const row = collapseEl.closest('.order-details-row');

        
        collapseEl.addEventListener('show.bs.collapse', () => {
            row.style.display = 'table-row';
        });

        
        collapseEl.addEventListener('hidden.bs.collapse', () => {
            row.style.display = 'none';
        });
    });
</script>