<?php
$query = "SELECT p.*, t.name_type, t.category
          FROM products p 
          JOIN product_types t ON p.id_type = t.id 
          WHERE p.status = 'Продажа' 
          ORDER BY t.name_type, CONCAT(p.brand, ' ', p.name)";

$stocks = $db->dbs->query($query)->fetchAll(PDO::FETCH_ASSOC);

$totalItems = count($stocks);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-white fw-bold m-0">
            <i class="bi bi-tags text-caramel me-3"></i>Прайс-лист товаров
        </h2>
        <a href="export/export_prais.php" class="btn btn-success rounded-pill px-4 ms-2">
            <i class="bi bi-file-earmark-excel"></i> Экспорт в Excel
        </a>
    </div>

    <!-- Карточки -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="glass-card p-3 d-flex align-items-center">
                <div class="icon-box bg-primary bg-opacity-25 p-3 rounded-3 me-3">
                    <i class="bi bi-list-stars text-primary fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-bold text-uppercase">Всего наименований</div>
                    <div class="fs-4 text-white fw-bold"><?= $totalItems ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="glass-card p-3 d-flex align-items-center">
                <div class="icon-box bg-success bg-opacity-25 p-3 rounded-3 me-3">
                    <i class="bi bi-currency-dollar text-success fs-4"></i>
                </div>
                <div>
                    <div class="small text-muted fw-bold text-uppercase">Актуальный прайс</div>
                    <div class="fs-4 text-white fw-bold">По состоянию на <?= date('d.m.Y') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0" style="color: #2C2422 !important;">
                <thead>
                <tr style="background: rgba(184, 134, 11, 0.10); border-bottom: 2px solid #B8860B;">
                    <th class="ps-4 py-3 text-caramel border-0">Наименование товара</th>
                    <th class="py-3 text-caramel border-0 text-end">Цена продажи</th>
                </tr>
                </thead>
                <tbody class="border-0">
                <?php
                $currentCategory = '';
                $currentTip = '';
                foreach ($stocks as $s):
                    $fullName = trim($s['brand'] . ' ' . $s['name']);

                    
                    if ($s['category'] !== $currentCategory):
                        $currentCategory = $s['category'];
                        ?>
                        <tr style="background: rgba(184, 134, 11, 0.12);">
                            <td colspan="2" class="ps-4 py-3 fw-bold text-caramel fs-5 border-0">
                                <?= htmlspecialchars($currentCategory) ?>
                            </td>
                        </tr>
                    <?php endif;

                    
                    if ($s['name_type'] !== $currentTip):
                        $currentTip = $s['name_type'];
                        ?>
                        <tr style="background: rgba(184, 134, 11, 0.12);">
                            <td colspan="2" class="ps-4 py-3 fw-bold text-caramel fs-5 border-0">
                                <?= htmlspecialchars($currentTip) ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <tr style="border-bottom: 1px solid rgba(140,100,60,0.12);">
                        <td class="ps-4 py-3 fw-bold text-white"><?= htmlspecialchars($fullName) ?></td>
                        <td class="text-end pe-4 fw-bold text-caramel fs-5">
                            <?= number_format($s['price'], 2, '.', ' ') ?> ₽
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<style>
    
    .glass-card {
        background: rgba(255, 255, 255, 0.90) !important;
        backdrop-filter: blur(15px);
        border: 1px solid rgba(180, 140, 90, 0.22) !important;
        border-radius: 20px !important;
        box-shadow: 0 10px 30px rgba(80, 50, 20, 0.10);
        color: #2C2422;
    }

    
    .table {
        background: transparent !important;
        color: #2C2422 !important;
    }

    .table td,
    .table th {
        background: transparent !important;
        border: none !important;
        color: #2C2422;
    }

    .table-hover tbody tr:hover {
        background: rgba(184, 134, 11, 0.07) !important;
    }

    
    .text-caramel {
        color: #B8860B !important;
    }

    
    .icon-box {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    
    .text-white   { color: #2C2422 !important; }
    .text-muted   { color: #9B8880 !important; }
    .border-white { border-color: rgba(180, 140, 90, 0.20) !important; }
</style>
