<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['id'])) {
    http_response_code(403);
    exit('Доступ запрещён');
}
require_once "../connect.php"; 
$filename = "Ostatki_Krylova_" . date('d.m.Y_H-i') . ".xls"; 

header("Content-Type: application/vnd.ms-excel; charset=utf-8"); 
header("Content-Disposition: attachment; filename=\"$filename\""); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

$query = "SELECT CONCAT(p.brand, ' ', p.name) as full_name,
                 t.name_type,
                 t.category,
                 p.hranitsya,
                 p.price
          FROM products p
          JOIN product_types t ON p.id_type = t.id
          WHERE p.status = 'Продажа'
          ORDER BY t.category, t.name_type, full_name ASC"; 

$stocks = $db->dbs->query($query)->fetchAll(PDO::FETCH_ASSOC); 
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http:
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Остатки товаров</title>
    <x:WorksheetOptions>
        <x:LayoutOrientation>Portrait</x:LayoutOrientation>
        <x:FitToPage/>
        <x:FitWidth>1</x:FitWidth>
        <x:Scale>95</x:Scale>
        <x:DisplayGridlines/>
    </x:WorksheetOptions>
    </x:ExcelWorksheet>
    </x:ExcelWorksheets>
    </x:ExcelWorkbook>
    </xml>
    <![endif]-->

    <style>
        
        .col-name {
            mso-number-format: "\@";
            text-align: left;
            width: 320pt !important;
        }

        .col-qty {
            text-align: center;
            width: 80pt !important;
        }

        .col-num {
            text-align: right;
            width: 100pt !important;
        }

        table {
            border: 1px solid #aaa; 
            border-collapse: collapse; 
            font-family: Arial, sans-serif; 
            font-size: 11pt; 
        }

        th, td {
            border: 1px solid #ccc; 
            padding: 6px 8px; 
            vertical-align: top; 
        }

        .nb {
            border: none; 
        }

        th {
            background: #5d5d5d;
            color: white;
            font-weight: bold;
            font-size: 11pt;
            text-align: center;
            border: 0.5pt solid #000000;
        }

        .category-row td {
            background: #e0e0e0; 
            font-weight: bold; 
            font-size: 12pt; 
            border-top: 1px solid #999; 
            border-bottom: 1px solid #999; 
        }

        .type-row td {
            background: #f2f2f2; 
            font-weight: bold; 
            font-style: italic; 
            border-top: 1px solid #ccc; 
            border-bottom: 1px solid #ccc; 
        }

        .total-row td {
            border-top: 2px solid #000; 
            font-weight: bold; 
            background: transparent; 
        }
    </style>
</head>
<body>

<table cellspacing="0">
    <tr>
        <td colspan="4" style="text-align:right; padding:12px 0 8px 0;" class="nb"><strong>Индивидуальный
                предприниматель</strong><br> Крылова Ирина Николаевна
        </td>
    </tr>
    <tr>
        <td class="nb" colspan="4"
            style="text-align:center; font-size:19pt; font-weight:bold; color:#4a6a8a; padding:10px 0;"> ОСТАТКИ ТОВАРОВ
        </td>
    </tr>
    <tr>
        <td class="nb" colspan="4" style="text-align:center; font-size:12pt; padding:8px 0 20px 0;"> По состоянию на:
            <b><?= date('d.m.Y H:i') ?></b></td>
    </tr>

    <tr>
        <th class="col-name">Наименование товара</th>
        <th class="col-qty">Остаток</th>
        <th class="col-num">Цена ед.</th>
        <th class="col-num">Сумма</th>
    </tr>

    <?php
    $grandTotal = 0; 
    $currentCategory = ''; 
    $currentType = ''; 

    foreach ($stocks as $s): 
        $qty = (float)$s['hranitsya']; 
        $price = (float)$s['price']; 
        $total = $qty * $price; 
        $grandTotal += $total; 

        
        if ($s['category'] !== $currentCategory): 
            $currentCategory = $s['category']; 
            ?>
            <tr class="category-row">
                <td colspan="4">📁 <?= htmlspecialchars($currentCategory) ?></td>
            </tr>
        <?php endif; 

        
        if ($s['name_type'] !== $currentType): 
            $currentType = $s['name_type']; 
            ?>
            <tr class="type-row">
                <td colspan="4">↳ <?= htmlspecialchars($currentType) ?></td>
            </tr>
        <?php endif; ?>

        <tr>
            <td class="col-name"><?= htmlspecialchars($s['full_name']) ?></td>
            <td class="col-qty"><?= $qty ?> шт.</td>
            <td class="col-num"><?= number_format($price, 2, '.', ' ') ?> ₽</td>
            <td class="col-num"><?= number_format($total, 2, '.', ' ') ?> ₽</td>
        </tr>
    <?php endforeach; ?>

    <tr class="total-row">
        <td colspan="3" style="text-align: right; font-weight: bold;">ИТОГО ПО СКЛАДУ:</td>
        <td class="col-num"><?= number_format($grandTotal, 2, '.', ' ') ?> ₽</td>
    </tr>
</table>

</body>
</html>