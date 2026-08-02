<?php

if (!isset($_SESSION['id'])) {
    header('Location: /index.php');
    exit();
}


$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-15 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$is_admin = (isset($_SESSION['status']) && $_SESSION['status'] == 100);
$current_user_id = (int)$_SESSION['id'];
$user_filter = !$is_admin ? "AND o.id_user = :user_id" : "";


$stats_query = "
    SELECT 
        COUNT(o.id) as total_orders,
        COALESCE(SUM(o.total_sum), 0) as total_revenue
    FROM orders o
    WHERE DATE(o.order_date) BETWEEN :start_date AND :end_date
AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')      $user_filter
";

$stmt = $db->dbs->prepare($stats_query);
$params = [':start_date' => $start_date, ':end_date' => $end_date];
if (!$is_admin) {
    $params[':user_id'] = $current_user_id;
}
$stmt->execute($params);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$total_orders = (int)$stats['total_orders'];
$total_revenue = (float)$stats['total_revenue'];
$avg_check = $total_orders > 0 ? $total_revenue / $total_orders : 0;


$chart_query = "
    SELECT 
        DATE(o.order_date) as order_day,
        SUM(o.total_sum) as daily_revenue
    FROM orders o
    WHERE DATE(o.order_date) BETWEEN :start_date AND :end_date
AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')
        $user_filter
    GROUP BY DATE(o.order_date)
    ORDER BY order_day ASC
";

$stmt_chart = $db->dbs->prepare($chart_query);
$stmt_chart->execute($params);
$chart_data = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);


$labels = [];
$dataset = [];
$sales_by_date = [];

foreach ($chart_data as $row) {
    $sales_by_date[$row['order_day']] = (float)$row['daily_revenue'];
}


$current = strtotime($start_date);
$last = strtotime($end_date);
while ($current <= $last) {
    $date_str = date('Y-m-d', $current);
    $labels[] = date('d.m', $current);
    $dataset[] = $sales_by_date[$date_str] ?? 0; 
    $current = strtotime("+1 day", $current);
}

$top_clients_query = "
    SELECT 
        c.client_name,
        COALESCE(SUM(o.total_sum), 0) as client_revenue
    FROM orders o
    JOIN clients c ON o.id_client = c.id
    WHERE DATE(o.order_date) BETWEEN :start_date AND :end_date
      AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')
      $user_filter
    GROUP BY c.id, c.client_name
    ORDER BY client_revenue DESC
    LIMIT 5
";

$stmt_top = $db->dbs->prepare($top_clients_query);
$stmt_top->execute($params); 
$top_clients_data = $stmt_top->fetchAll(PDO::FETCH_ASSOC);


$client_labels = [];
$client_dataset = [];

foreach ($top_clients_data as $row) {
    
    $short_name = mb_strimwidth($row['client_name'], 0, 20, "...");
    $client_labels[] = $short_name;
    $client_dataset[] = (float)$row['client_revenue'];
}


$category_query = "
    SELECT 
        t.name_type AS category_name,
        COALESCE(SUM(oi.quantity * oi.price), 0) AS category_revenue
    FROM orders o
    JOIN order_items oi ON o.id = oi.id_order
    JOIN products p ON oi.id_product = p.id
    JOIN product_types t ON p.id_type = t.id
    WHERE DATE(o.order_date) BETWEEN :start_date AND :end_date
      AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')
      $user_filter
    GROUP BY t.id, t.name_type
    ORDER BY category_revenue DESC
";

$stmt_cat = $db->dbs->prepare($category_query);
$stmt_cat->execute($params);
$category_data = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

$cat_labels = [];
$cat_dataset = [];
foreach ($category_data as $row) {
    $cat_labels[] = $row['category_name'];
    $cat_dataset[] = (float)$row['category_revenue'];
}


$top_products_query = "
    SELECT 
        CONCAT(p.brand, ' ', p.name) AS product_full_name,
        SUM(oi.quantity) AS total_qty,
        COALESCE(SUM(oi.quantity * oi.price), 0) AS total_revenue
    FROM orders o
    JOIN order_items oi ON o.id = oi.id_order
    JOIN products p ON oi.id_product = p.id
    WHERE DATE(o.order_date) BETWEEN :start_date AND :end_date
      AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')
      {$user_filter}
    GROUP BY p.id, p.brand, p.name
    ORDER BY total_revenue DESC
    LIMIT 3
";

$stmt_prod = $db->dbs->prepare($top_products_query);
$stmt_prod->execute($params);
$top_products = $stmt_prod->fetchAll(PDO::FETCH_ASSOC);

$agents_query = "
    SELECT 
        u.id AS agent_id,
        u.fio AS agent_name,
        COUNT(o.id) AS total_orders,
        COALESCE(SUM(o.total_sum), 0) AS agent_revenue
    FROM users u
    LEFT JOIN orders o ON u.id = o.id_user 
        AND DATE(o.order_date) BETWEEN :start_date AND :end_date
        AND o.status IN ('Подтверждён', 'В работе', 'Выполнен')
    WHERE u.status != 100 -- Исключаем администраторов, оставляем только торгпредов
    GROUP BY u.id, u.fio
    ORDER BY agent_revenue DESC
";

$stmt_agents = $db->dbs->prepare($agents_query);
$stmt_agents->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$agents_rating = $stmt_agents->fetchAll(PDO::FETCH_ASSOC);


$max_agent_revenue = 0;
foreach ($agents_rating as $ag) {
    if ($ag['agent_revenue'] > $max_agent_revenue) {
        $max_agent_revenue = $ag['agent_revenue'];
    }
}
?>

<link rel="stylesheet" href="https:
<script src="https:

<style>
    .analytics-page {
        min-height: 100vh;
        padding: 24px 24px 36px !important;
        background: radial-gradient(circle at top right, rgba(184, 134, 11, 0.08), transparent 32%),
        linear-gradient(160deg, #F7F3EE 0%, #EFE9DF 58%, #F4EFE7 100%);
        border-radius: 24px 24px 0 0;
        color: #2C2422;
    }

    .analytics-page .text-white {
        color: #2C2422 !important;
    }

    .analytics-page .text-white-50 {
        color: #87766B !important;
    }

    .analytics-filter {
        background: rgba(255, 255, 255, 0.94) !important;
        border: 1px solid rgba(184, 134, 11, 0.24) !important;
        box-shadow: 0 8px 22px rgba(80, 50, 20, 0.09);
        backdrop-filter: blur(12px);
    }

    .analytics-filter .input-group {
        overflow: hidden;
        border: 1px solid rgba(140, 100, 60, 0.18);
        border-radius: 10px;
        background: #F8F4EF;
    }

    .analytics-filter .input-group-text,
    .analytics-filter .form-control {
        background: transparent !important;
        color: #2C2422 !important;
    }

    .analytics-kpi {
        position: relative;
        min-height: 112px;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.95) !important;
        border: 1px solid rgba(180, 140, 90, 0.22) !important;
        box-shadow: 0 9px 24px rgba(80, 50, 20, 0.09);
        backdrop-filter: blur(12px);
    }

    .analytics-kpi::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 5px;
        border-radius: 12px 0 0 12px;
    }

    .analytics-kpi-success::before {
        background: #28A745;
    }

    .analytics-kpi-primary::before {
        background: #0D6EFD;
    }

    .analytics-kpi-warning::before {
        background: #B8860B;
    }

    .analytics-card {
        background: rgba(255, 255, 255, 0.95) !important;
        border: 1px solid rgba(180, 140, 90, 0.24) !important;
        border-radius: 20px;
        box-shadow: 0 10px 28px rgba(80, 50, 20, 0.10);
        backdrop-filter: blur(14px);
    }

    .analytics-card > .d-flex:first-child,
    .analytics-card > h5:first-child {
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(180, 140, 90, 0.14);
    }

    .analytics-hit-item {
        background: linear-gradient(135deg, #FBF8F3, #F5EFE6) !important;
        border: 1px solid rgba(180, 140, 90, 0.20) !important;
        box-shadow: 0 4px 12px rgba(80, 50, 20, 0.05);
    }

    .analytics-rating-table {
        border-collapse: separate;
        border-spacing: 0 7px;
    }

    .analytics-rating-table thead th {
        padding: 12px 14px;
        background: #F5EFE6;
        color: #7B624F !important;
        border-top: 1px solid rgba(180, 140, 90, 0.16);
        border-bottom: 1px solid rgba(180, 140, 90, 0.16);
    }

    .analytics-rating-table thead th:first-child {
        border-left: 1px solid rgba(180, 140, 90, 0.16);
        border-radius: 12px 0 0 12px;
    }

    .analytics-rating-table thead th:last-child {
        border-right: 1px solid rgba(180, 140, 90, 0.16);
        border-radius: 0 12px 12px 0;
    }

    .analytics-rating-table tbody td {
        padding: 13px 14px;
        background: rgba(255, 255, 255, 0.82);
        border-top: 1px solid rgba(180, 140, 90, 0.10);
        border-bottom: 1px solid rgba(180, 140, 90, 0.10);
    }

    .analytics-rating-table tbody td:first-child {
        border-left: 1px solid rgba(180, 140, 90, 0.10);
        border-radius: 12px 0 0 12px;
    }

    .analytics-rating-table tbody td:last-child {
        border-right: 1px solid rgba(180, 140, 90, 0.10);
        border-radius: 0 12px 12px 0;
    }

    .analytics-rating-table tbody tr:hover td {
        background: #FFF9EE;
        border-color: rgba(184, 134, 11, 0.24);
    }

    @media (max-width: 768px) {
        .analytics-page {
            padding: 16px 12px 28px !important;
            border-radius: 16px 16px 0 0;
        }

        .analytics-filter {
            width: 100%;
            flex-wrap: wrap;
        }

        .analytics-filter .input-group {
            flex: 1 1 180px;
        }
    }
</style>


<div class="container-fluid pt-4 analytics-page">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="text-white fw-bold mb-0">📊 Анализ продаж</h2>
            <p class="text-white-50 small mb-0"><?= $is_admin ? 'Консолидированный отчет по всем торговым представителям' : 'Моя персональная статистика продаж' ?></p>
        </div>

        <form method="GET" action="index.php"
              class="d-flex align-items-center gap-2 bg-dark bg-opacity-25 p-2 rounded-3 border border-secondary border-opacity-25 analytics-filter"
              style="backdrop-filter: blur(10px);">
            <?php if (isset($_GET['page'])): ?>
                <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page']) ?>">
            <?php endif; ?>

            <div class="input-group input-group-sm">
                <span class="input-group-text bg-transparent border-0 text-white-50">С</span>
                <input type="date" name="start_date" class="form-control bg-dark text-white border-0"
                       value="<?= htmlspecialchars($start_date) ?>" required>
            </div>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-transparent border-0 text-white-50">По</span>
                <input type="date" name="end_date" class="form-control bg-dark text-white border-0"
                       value="<?= htmlspecialchars($end_date) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm px-3 rounded-2">
                <i class="bi bi-filter"></i> Применить
            </button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3 rounded-3 border-0 text-white analytics-kpi analytics-kpi-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-white-50 small text-uppercase fw-bold">Общая выручка</span>
                        <h3 class="text-success fw-bold m-0 mt-1"><?= number_format($total_revenue, 2, '.', ' ') ?>
                            ₽</h3>
                    </div>
                    <div class="fs-1 text-success opacity-50"><i class="bi bi-currency-ruble"></i></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3 rounded-3 border-0 text-white analytics-kpi analytics-kpi-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-white-50 small text-uppercase fw-bold">Успешных заказов</span>
                        <h3 class="text-primary fw-bold m-0 mt-1"><?= $total_orders ?> шт.</h3>
                    </div>
                    <div class="fs-1 text-primary opacity-50"><i class="bi bi-cart-check"></i></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3 rounded-3 border-0 text-white analytics-kpi analytics-kpi-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-white-50 small text-uppercase fw-bold">Средний чек</span>
                        <h3 class="text-warning fw-bold m-0 mt-1"><?= number_format($avg_check, 2, '.', ' ') ?> ₽</h3>
                    </div>
                    <div class="fs-1 text-warning opacity-50"><i class="bi bi-calculator"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7 col-lg-6">
            <div class="glass-card analytics-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0 fw-bold">
                        <i class="bi bi-graph-up text-primary me-2"></i>Динамика выручки
                    </h5>
                    <span class="badge bg-primary bg-opacity-25 text-primary">По дням</span>
                </div>
                <div style="height: 300px; position: relative;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-5 col-lg-6">
            <div class="glass-card analytics-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0 fw-bold">
                        <i class="bi bi-trophy text-warning me-2"></i>5 лучших контрагентов
                    </h5>
                    <span class="badge bg-warning bg-opacity-25 text-warning">VIP доля</span>
                </div>
                <div style="height: 300px; position: relative;">
                    <?php if (empty($client_dataset)): ?>
                        <div class="h-100 d-flex align-items-center justify-content-center text-white-50 small">
                            Нет данных о продажах за этот период
                        </div>
                    <?php else: ?>
                        <canvas id="topClientsChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-xl-5 col-lg-6">
            <div class="glass-card analytics-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white m-0 fw-bold">
                        <i class="bi bi-pie-chart text-info me-2"></i>Доли категорий
                    </h5>
                    <span class="badge bg-info bg-opacity-25 text-info">В выручке</span>
                </div>
                <div style="height: 260px; position: relative;">
                    <?php if (empty($cat_dataset)): ?>
                        <div class="h-100 d-flex align-items-center justify-content-center text-white-50 small">
                            Нет данных по категориям
                        </div>
                    <?php else: ?>
                        <canvas id="categoriesDoughnutChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-7 col-lg-6">
            <div class="glass-card analytics-card p-4 h-100">
                <h5 class="text-white mb-4 fw-bold">
                    <i class="bi bi-star-fill text-caramel me-2"></i>Хиты продаж (3 лучших товара)
                </h5>

                <div class="d-flex flex-column gap-3">
                    <?php if (empty($top_products)): ?>
                        <div class="text-white-50 text-center py-4 small">Нет проданных товаров за период</div>
                    <?php else: ?>
                        <?php foreach ($top_products as $index => $prod): ?>
                            <div class="d-flex align-items-center p-3 rounded-3 analytics-hit-item">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold me-3"
                                     style="width: 40px; height: 40px; background: <?= $index == 0 ? 'rgba(229,177,67,0.20)' : 'rgba(184,134,11,0.08)' ?>; color: <?= $index == 0 ? '#9A6A00' : '#6B5A4E' ?>; border: 1px solid <?= $index == 0 ? 'rgba(184,134,11,0.45)' : 'rgba(184,134,11,0.18)' ?>;">
                                    <?= $index + 1 ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="text-white fw-bold small"><?= htmlspecialchars($prod['product_full_name']) ?></div>
                                    <div class="text-white-50 xs-text" style="font-size: 0.8rem;">Продано: <span
                                                class="text-info fw-bold"><?= $prod['total_qty'] ?> шт.</span></div>
                                </div>
                                <div class="text-end">
                                    <span class="text-success fw-bold"><?= number_format($prod['total_revenue'], 2, '.', ' ') ?> ₽</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="glass-card analytics-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="text-white m-0 fw-bold">
                    <i class="bi bi-person-lines-fill text-caramel me-2"></i>Рейтинг эффективности торговых
                    представителей
                </h5>
                <span class="badge bg-success bg-opacity-25 text-success">Командный зачет</span>
            </div>

            <div class="table-responsive">
                <table class="table table-borderless align-middle m-0 text-white analytics-rating-table">
                    <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 0.85rem;"
                        class="text-white-50 text-uppercase">
                        <th style="width: 70px;" class="text-center">Место</th>
                        <th>Торговый представитель</th>
                        <th style="width: 150px;" class="text-center">Заказы</th>
                        <th style="width: 300px;">Доля в продажах лидера</th>
                        <th style="width: 200px;" class="text-end">Общая выручка</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($agents_rating)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-white-50 py-4 small">Нет данных по агентам</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($agents_rating as $index => $agent):
                            $rank = $index + 1;
                            
                            $is_current_user = ($agent['agent_id'] == $current_user_id);

                            
                            $percentage = $max_agent_revenue > 0 ? round(($agent['agent_revenue'] / $max_agent_revenue) * 100) : 0;

                            
                            $medal = '';
                            if ($rank == 1) $medal = '🥇';
                            elseif ($rank == 2) $medal = '🥈';
                            elseif ($rank == 3) $medal = '🥉';
                            else $medal = '<span class="text-white-50 small">' . $rank . '</span>';

                            
                            $row_style = $is_current_user
                                ? 'background: rgba(229, 177, 67, 0.12); border-left: 4px solid #e5b143; transition: 0.3s;'
                                : 'border-bottom: 1px solid rgba(180,140,90,0.14);';
                            ?>
                            <tr style="<?= $row_style ?>">
                                <td class="text-center fw-bold fs-5 py-3">
                                    <?= $medal ?>
                                </td>
                                <td>
                                    <div class="fw-bold d-flex align-items-center">
                                        <?= htmlspecialchars($agent['agent_name']) ?>
                                        <?php if ($is_current_user): ?>
                                            <span class="badge bg-warning text-dark ms-2 xs-text"
                                                  style="font-size: 0.7rem; font-weight: 800;">ЭТО ВЫ</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                        <span class="badge bg-light bg-opacity-10 text-white px-3 py-2 rounded-pill">
                                            <?= $agent['total_orders'] ?> шт.
                                        </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1"
                                             style="height: 7px; background: #EEE6DB; border: 1px solid rgba(180, 140, 90, 0.24); overflow: hidden;">
                                            <div class="progress-bar rounded-pill"
                                                 role="progressbar"
                                                 style="width: <?= $percentage ?>%; background: <?= $rank == 1 ? 'linear-gradient(90deg, #ffc107, #e5b143)' : 'linear-gradient(90deg, #007bff, #17a2b8)' ?>;"
                                                 aria-valuenow="<?= $percentage ?>" aria-valuemin="0"
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                        <span class="text-white-50 small xs-text"
                                              style="font-size: 0.75rem; min-width: 35px; text-end: right;"><?= $percentage ?>%</span>
                                    </div>
                                </td>
                                <td class="text-end py-3 fw-bold">
                                        <span class="<?= $rank == 1 ? 'text-warning' : 'text-success' ?>">
                                            <?= number_format($agent['agent_revenue'], 2, '.', ' ') ?> ₽
                                        </span>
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const chartLabels = <?= json_encode($labels) ?>;
        const chartData = <?= json_encode($dataset) ?>;

        const ctx = document.getElementById('salesChart').getContext('2d');

        const fillGradient = ctx.createLinearGradient(0, 0, 0, 300);
        fillGradient.addColorStop(0, 'rgba(0, 123, 255, 0.3)');
        fillGradient.addColorStop(1, 'rgba(0, 123, 255, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Выручка',
                    data: chartData,
                    borderColor: '#007bff',
                    borderWidth: 3,
                    pointBackgroundColor: '#007bff',
                    
                    pointRadius: chartLabels.length > 45 ? 0 : 3,
                    pointHoverRadius: 6,
                    tension: 0.3,
                    fill: true,
                    backgroundColor: fillGradient
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {display: false},
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return 'Выручка: ' + context.parsed.y.toLocaleString('ru-RU') + ' ₽';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: 'rgba(60,40,20,0.55)',
                            autoSkip: true,
                            
                            maxTicksLimit: chartLabels.length > 31 ? 12 : 31
                        },
                        grid: {display: false}
                    },
                    y: {
                        ticks: {
                            color: 'rgba(74,55,40,0.68)',
                            callback: function (value) {
                                return value.toLocaleString('ru-RU') + ' ₽';
                            }
                        },
                        grid: {color: 'rgba(140,100,60,0.12)'}
                    }
                }
            }
        });

        const clientLabels = <?= json_encode($client_labels) ?>;
        const clientData = <?= json_encode($client_dataset) ?>;

        if (clientLabels.length > 0) {
            const ctxTop = document.getElementById('topClientsChart').getContext('2d');

            
            const barGradient = ctxTop.createLinearGradient(0, 0, 400, 0);
            barGradient.addColorStop(0, 'rgba(240, 173, 78, 0.8)');
            barGradient.addColorStop(1, 'rgba(229, 177, 67, 0.2)');

            new Chart(ctxTop, {
                type: 'bar',
                data: {
                    labels: clientLabels,
                    datasets: [{
                        data: clientData,
                        backgroundColor: barGradient,
                        borderColor: '#e5b143',
                        borderWidth: 1,
                        borderRadius: 8,
                        borderSkipped: false
                    }]
                },
                options: {
                    indexAxis: 'y', 
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {display: false},
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return 'Выкуп: ' + context.parsed.x.toLocaleString('ru-RU') + ' ₽';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: 'rgba(74,55,40,0.68)',
                                callback: function (value) {
                                    return value.toLocaleString('ru-RU') + ' ₽';
                                }
                            },
                            grid: {color: 'rgba(140,100,60,0.10)'}
                        },
                        y: {
                            ticks: {
                                color: '#2C2422',
                                font: {weight: 'bold'}
                            },
                            grid: {display: false}
                        }
                    }
                }
            });
        }
        const catLabels = <?= json_encode($cat_labels) ?>;
        const catData = <?= json_encode($cat_dataset) ?>;

        if (catLabels.length > 0) {
            const ctxCat = document.getElementById('categoriesDoughnutChart').getContext('2d');

            new Chart(ctxCat, {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catData,
                        backgroundColor: [
                            'rgba(0, 123, 255, 0.6)',  
                            'rgba(23, 162, 184, 0.6)',  
                            'rgba(40, 167, 69, 0.6)',   
                            'rgba(229, 177, 67, 0.6)',  
                            'rgba(153, 102, 255, 0.6)'  
                        ],
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#2C2422',
                                font: {size: 11},
                                boxWidth: 12
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const value = context.raw;
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return ' ' + context.label + ': ' + value.toLocaleString('ru-RU') + ' ₽ (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    cutout: '70%' 
                }
            });
        }
    });
</script>