<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../connect.php";
require_once "../tcpdf/tcpdf.php";

if (!isset($_SESSION['id'])) {
    die("Доступ запрещен");
}

$is_admin = (isset($_SESSION['status']) && $_SESSION['status'] == 100);
$current_user_id = (int)$_SESSION['id'];


$start_date = !empty($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date']) ? $_GET['start_date'] : null;
$end_date = !empty($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date']) ? $_GET['end_date'] : null;
if ($start_date && $end_date && strtotime($start_date) > strtotime($end_date)) {
    [$start_date, $end_date] = [$end_date, $start_date];
}
$id_client = !empty($_GET['id_client']) ? (int)$_GET['id_client'] : 0;
$id_user = !empty($_GET['id_user']) ? (int)$_GET['id_user'] : 0;





if ($start_date && $end_date) {
    $filter_period = "с " . date('d.m.Y', strtotime($start_date)) . " по " . date('d.m.Y', strtotime($end_date));
} elseif ($start_date) {
    $filter_period = "с " . date('d.m.Y', strtotime($start_date));
} elseif ($end_date) {
    $filter_period = "по " . date('d.m.Y', strtotime($end_date));
} else {
    $filter_period = "За всё время";
}


$filter_client = "Все контрагенты";
if ($id_client > 0) {
    $clientSql = "SELECT client_name FROM clients WHERE id = :id" . (!$is_admin ? " AND id_user = :user_id" : "");
    $c_stmt = $db->dbs->prepare($clientSql);
    $clientParams = [':id' => $id_client];
    if (!$is_admin) $clientParams[':user_id'] = $current_user_id;
    $c_stmt->execute($clientParams);
    $c_name = $c_stmt->fetchColumn();
    if ($c_name) {
        $filter_client = $c_name;
    } else {
        $id_client = 0;
    }
}


$filter_agent = "Все представители";
if (!$is_admin) {

    $u_stmt = $db->dbs->prepare("SELECT fio FROM users WHERE id = :id");
    $u_stmt->execute([':id' => $current_user_id]);
    $filter_agent = $u_stmt->fetchColumn();
} elseif ($id_user > 0) {

    $u_stmt = $db->dbs->prepare("SELECT fio FROM users WHERE id = :id");
    $u_stmt->execute([':id' => $id_user]);
    $u_name = $u_stmt->fetchColumn();
    if ($u_name) {
        $filter_agent = $u_name;
    }
}



$where_clauses = ["o.status IN ('Подтверждён', 'В работе', 'Выполнен')"];
$params = [];

if ($start_date) {
    $where_clauses[] = "o.order_date >= :start_date";
    $params[':start_date'] = $start_date . ' 00:00:00';
}
if ($end_date) {
    $where_clauses[] = "o.order_date < :end_exclusive";
    $params[':end_exclusive'] = date('Y-m-d', strtotime($end_date . ' +1 day')) . ' 00:00:00';
}
if ($id_client > 0) {
    $where_clauses[] = "o.id_client = :id_client";
    $params[':id_client'] = $id_client;
}

if (!$is_admin) {
    $where_clauses[] = "o.id_user = :current_user_id";
    $params[':current_user_id'] = $current_user_id;
} else {
    if ($id_user > 0) {
        $where_clauses[] = "o.id_user = :id_user";
        $params[':id_user'] = $id_user;
    }
}

$where_sql = implode(" AND ", $where_clauses);

$query = "
    SELECT o.id AS order_id, o.order_date, o.total_sum,
           c.client_name, c.phone AS client_phone, u.fio AS agent_fio,
           COALESCE(SUM(p.sum), 0) AS total_paid,
           (o.total_sum - COALESCE(SUM(p.sum), 0)) AS debt
    FROM orders o
    LEFT JOIN clients c ON o.id_client = c.id
    LEFT JOIN users u ON o.id_user = u.id
    LEFT JOIN payments p ON o.id = p.id_order
    WHERE {$where_sql}
    GROUP BY o.id, o.order_date, o.total_sum, c.client_name, c.phone, u.fio
    HAVING debt > 0.01
    ORDER BY o.order_date ASC
";

$stmt = $db->dbs->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Задолженностей не найдено</title>
        <link href="https:
        <link rel="stylesheet" href="https:
        <style>
            body {
                background: linear-gradient(160deg, #F7F3EE 0%, #EFE9DF 50%, #F2ECE2 100%);
                color: #2C2422;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
                font-family: system-ui, -apple-system, sans-serif;
            }

            .glass-card {
                background: #FFFFFF;
                border: 1px solid rgba(180, 140, 90, 0.28);
                border-radius: 20px;
                padding: 40px;
                max-width: 500px;
                width: 100%;
                box-shadow: 0 10px 30px rgba(80, 50, 20, 0.12);
                text-align: center;
            }

            .text-caramel {
                color: #B8860B;
            }

            .text-white-50 {
                color: #9B8880 !important;
            }

            .btn-caramel {
                background: linear-gradient(135deg, #B8860B, #C99A20);
                color: #fff;
                font-weight: bold;
                border-radius: 10px;
                transition: all 0.3s ease;
                border: none;
            }

            .btn-caramel:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(184, 134, 11, 0.30);
                color: #fff;
            }
        </style>
    </head>
    <body>
    <div class="glass-card">
        <h4 class="text-caramel fw-bold mb-3 text-uppercase"><i class="bi bi-file-earmark-x me-2"></i>Документ пуст</h4>
        <p class="text-white-50 mb-4">За указанный период по выбранным фильтрам неоплаченных накладных не
            обнаружено.</p>
        <button onclick="window.close();" class="btn btn-caramel w-100 py-2.5"><i class="bi bi-x-lg me-2"></i> Закрыть
            вкладку
        </button>
    </div>
    </body>
    </html>
    <?php
    exit();
}

$total_debt_sum = 0;
foreach ($rows as $r) {
    $total_debt_sum += $r['debt'];
}


$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('ИП Крылова И.Н.');
$pdf->SetTitle('Отчет по неоплаченным заказам');
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();


$pdf->SetFont('dejavusans', 'B', 16);
$pdf->Cell(0, 10, 'ОТЧЕТ: НЕОПЛАЧЕННЫЕ ЗАКАЗЫ (ДЕБИТОРСКАЯ ЗАДОЛЖЕННОСТЬ)', 0, 1, 'C');

$pdf->SetFont('dejavusans', '', 10);
$pdf->Cell(0, 6, 'Организация: ИП Крылова И.Н.  |  Сформирован: ' . date('d.m.Y H:i'), 0, 1, 'C');
$pdf->Ln(2);




$pdf->SetDrawColor(229, 177, 67);
$pdf->SetFillColor(255, 255, 255);
$pdf->SetFont('dejavusans', 'B', 9);
$pdf->Cell(0, 5, ' Установленные параметры отчета:', 'TLR', 1, 'L', true);

$pdf->SetFont('dejavusans', '', 9);
$pdf->Cell(0, 5, '  • Период накладных: ' . $filter_period, 'LR', 1, 'L', true);
$pdf->Cell(0, 5, '  • Контрагент (клиент): ' . $filter_client, 'LR', 1, 'L', true);
$pdf->Cell(0, 5, '  • Торговый представитель: ' . $filter_agent, 'BLR', 1, 'L', true);
$pdf->Ln(4);



$pdf->SetFont('dejavusans', 'B', 12);
$pdf->SetFillColor(254, 237, 238);
$pdf->SetTextColor(220, 53, 49);
$pdf->Cell(0, 10, 'ИТОГО К ПОЛУЧЕНИЮ (ОБЩИЙ ДОЛГ): ' . number_format($total_debt_sum, 2, '.', ' ') . ' руб.', 1, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(4);


$pdf->SetFont('dejavusans', 'B', 9);
$pdf->SetFillColor(240, 240, 240);
$pdf->SetDrawColor(0, 0, 0);

$w_id = 15;
$w_date = 22;
$w_client = $is_admin ? 75 : 120;
$w_agent = $is_admin ? 45 : 0;
$w_total = 38;
$w_paid = 38;
$w_debt = 39;

$header_id = 'Заказ';
$header_date = 'Дата';
$header_client = 'Клиент / Телефон';
$header_agent = 'Торговый представитель';
$header_total = 'Сумма заказа';
$header_paid = 'Оплачено';
$header_debt = 'Остаток долга';


$header_height = max(
        10,
        $pdf->getStringHeight($w_id, $header_id),
        $pdf->getStringHeight($w_date, $header_date),
        $pdf->getStringHeight($w_client, $header_client),
        $is_admin ? $pdf->getStringHeight($w_agent, $header_agent) : 0,
        $pdf->getStringHeight($w_total, $header_total),
        $pdf->getStringHeight($w_paid, $header_paid),
        $pdf->getStringHeight($w_debt, $header_debt)
    ) + 2;

$pdf->MultiCell($w_id, $header_height, $header_id, 1, 'C', true, 0, '', '', true, 0, false, true, $header_height, 'M');
$pdf->MultiCell($w_date, $header_height, $header_date, 1, 'C', true, 0, '', '', true, 0, false, true, $header_height, 'M');
$pdf->MultiCell($w_client, $header_height, $header_client, 1, 'L', true, 0, '', '', true, 0, false, true, $header_height, 'M');

if ($is_admin) {
    $pdf->MultiCell($w_agent, $header_height, $header_agent, 1, 'L', true, 0, '', '', true, 0, false, true, $header_height, 'M');
}

$pdf->MultiCell($w_total, $header_height, $header_total, 1, 'R', true, 0, '', '', true, 0, false, true, $header_height, 'M');
$pdf->MultiCell($w_paid, $header_height, $header_paid, 1, 'R', true, 0, '', '', true, 0, false, true, $header_height, 'M');
$pdf->MultiCell($w_debt, $header_height, $header_debt, 1, 'R', true, 1, '', '', true, 0, false, true, $header_height, 'M');


$pdf->SetFont('dejavusans', '', 9);

foreach ($rows as $row) {
    $order_id_text = '#' . $row['order_id'];
    $date_text = date('d.m.Y', strtotime($row['order_date']));
    $client_text = trim((string)($row['client_name'] ?? 'Не указан'))
        . "\nТел: " . trim((string)($row['client_phone'] ?? 'нет'));
    $agent_text = trim((string)($row['agent_fio'] ?? 'Удален'));
    $total_text = number_format((float)$row['total_sum'], 2, '.', ' ') . ' руб.';
    $paid_text = number_format((float)$row['total_paid'], 2, '.', ' ') . ' руб.';
    $debt_text = number_format((float)$row['debt'], 2, '.', ' ') . ' руб.';




    $row_height = max(
            8,
            $pdf->getStringHeight($w_id, $order_id_text),
            $pdf->getStringHeight($w_date, $date_text),
            $pdf->getStringHeight($w_client, $client_text),
            $is_admin ? $pdf->getStringHeight($w_agent, $agent_text) : 0,
            $pdf->getStringHeight($w_total, $total_text),
            $pdf->getStringHeight($w_paid, $paid_text),
            $pdf->getStringHeight($w_debt, $debt_text)
        ) + 2;

    $pdf->MultiCell($w_id, $row_height, $order_id_text, 1, 'C', false, 0, '', '', true, 0, false, true, $row_height, 'M');
    $pdf->MultiCell($w_date, $row_height, $date_text, 1, 'C', false, 0, '', '', true, 0, false, true, $row_height, 'M');
    $pdf->MultiCell($w_client, $row_height, $client_text, 1, 'L', false, 0, '', '', true, 0, false, true, $row_height, 'M');

    if ($is_admin) {
        $pdf->MultiCell($w_agent, $row_height, $agent_text, 1, 'L', false, 0, '', '', true, 0, false, true, $row_height, 'M');
    }

    $pdf->MultiCell($w_total, $row_height, $total_text, 1, 'R', false, 0, '', '', true, 0, false, true, $row_height, 'M');
    $pdf->MultiCell($w_paid, $row_height, $paid_text, 1, 'R', false, 0, '', '', true, 0, false, true, $row_height, 'M');

    $pdf->SetFont('dejavusans', 'B', 9);
    $pdf->MultiCell($w_debt, $row_height, $debt_text, 1, 'R', false, 1, '', '', true, 0, false, true, $row_height, 'M');
    $pdf->SetFont('dejavusans', '', 9);
}

$filename = "Otchet_Neoplachennye_Zakazy_" . date('d.m.Y') . ".pdf";
$pdf->Output($filename, 'I');
?>