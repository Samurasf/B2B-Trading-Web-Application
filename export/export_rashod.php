<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['id'])) {
    http_response_code(403);
    exit('Доступ запрещён');
}
require_once "../connect.php";
require_once "../tcpdf/tcpdf.php";

if (!isset($_GET['order_id'])) {
    die("ID заказа не указан");
}

$order_id = (int)$_GET['order_id'];


$stmt = $db->dbs->prepare("
    SELECT o.*, c.client_name, c.fio_predst
    FROM orders o
    LEFT JOIN clients c ON o.id_client = c.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Заказ не найден");
}
if ((int)($_SESSION['status'] ?? 0) !== 100 && (int)$order['id_user'] !== (int)$_SESSION['id']) {
    http_response_code(403);
    exit('Нет доступа к этому заказу');
}


$stmt_items = $db->dbs->prepare("
    SELECT oi.quantity, oi.price, p.brand, p.name, p.weight
    FROM order_items oi
    JOIN products p ON oi.id_product = p.id
    WHERE oi.id_order = ?
    ORDER BY p.brand, p.name
");
$stmt_items->execute([$order_id]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);


$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

$pdf->SetCreator('ИП Крылова И.Н.');
$pdf->SetAuthor('Система учета');
$pdf->SetTitle('Расходная накладная №' . $order_id);

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();
$pdf->SetFont('dejavusans', '', 10);


$pdf->SetFont('dejavusans', 'B', 16);
$pdf->Cell(0, 12, 'РАСХОДНАЯ НАКЛАДНАЯ', 0, 1, 'C');

$pdf->SetFont('dejavusans', 'B', 12);
$pdf->Cell(0, 8, '№ ' . str_pad($order_id, 4, '0', STR_PAD_LEFT) . ' от ' . date('d.m.Y', strtotime($order['order_date'])), 0, 1, 'C');

$pdf->Ln(6);

$pdf->SetFont('dejavusans', '', 11);
$pdf->Cell(0, 7, 'Поставщик: ИП Крылова Ирина Николаевна, Ставропольский край, г. Невинномысск', 0, 1);

$pdf->Ln(1);
$pdf->Cell(0, 4, 'Покупатель: ' . ($order['client_name'] ?? 'Частное лицо'), 0, 1);
if (!empty($order['fio_predst'])) {
    $pdf->Cell(0, 4, 'Представитель: ' . htmlspecialchars($order['fio_predst']), 0, 1);
}

$pdf->Ln(8);


$pdf->SetFont('dejavusans', 'B', 10);
$pdf->SetFillColor(240, 240, 240);

$pdf->Cell(8, 9, '№', 1, 0, 'C', true);
$pdf->Cell(92, 9, 'Наименование товара', 1, 0, 'L', true);
$pdf->Cell(22, 9, 'Кол-во', 1, 0, 'C', true);
$pdf->Cell(28, 9, 'Цена', 1, 0, 'R', true);
$pdf->Cell(35, 9, 'Сумма', 1, 1, 'R', true);

$pdf->SetFont('dejavusans', '', 9.5);
$total = 0;
$i = 1;

foreach ($items as $item) {
    $sum = $item['quantity'] * $item['price'];
    $total += $sum;

    $weightText = '';
    if ((float)($item['weight'] ?? 0) > 0) {
        $formattedWeight = rtrim(rtrim(number_format((float)$item['weight'], 2, '.', ''), '0'), '.');
        $weightText = ' — ' . $formattedWeight . ' г';
    }

    $name = htmlspecialchars(
        trim((string)$item['brand'] . ' ' . (string)$item['name']) . $weightText,
        ENT_QUOTES,
        'UTF-8'
    );

    $pdf->Cell(8, 8, $i++, 1, 0, 'C');
    $pdf->MultiCell(92, 8, $name, 1, 'L', false, 0, '', '', true, 0, false, true, 0, 'T');
    $pdf->Cell(22, 8, $item['quantity'] . ' шт.', 1, 0, 'C');
    $pdf->Cell(28, 8, number_format($item['price'], 2, '.', ' ') . ' руб.', 1, 0, 'R');
    $pdf->Cell(35, 8, number_format($sum, 2, '.', ' ') . ' руб.', 1, 1, 'R');
}


$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(122, 9, 'ИТОГО:', 1, 0, 'R', true);
$pdf->Cell(63, 9, number_format($total, 2, '.', ' ') . ' руб.', 1, 1, 'R', true);

$pdf->Ln(15);
$pdf->SetFont('dejavusans', '', 11);
$pdf->Cell(90, 8, 'Отпустил ___________________________', 0, 0);
$pdf->Cell(90, 8, 'Получил ___________________________', 0, 1, 'R');

$pdf->Output('Расходная_накладная_' . str_pad($order_id, 4, '0', STR_PAD_LEFT) . '.pdf', 'I');
exit();
?>