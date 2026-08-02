<?php

if (!isset($_SESSION['id'])) {
    header('Location: /index.php');
    exit();
}

$is_admin = (isset($_SESSION['status']) && $_SESSION['status'] == 100);
$current_user_id = (int)$_SESSION['id'];


if ($is_admin) {
    $clients = $db->dbs->query("SELECT id, client_name FROM clients WHERE status = 'Активный' ORDER BY client_name")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $clientsStmt = $db->dbs->prepare("SELECT id, client_name FROM clients WHERE status = 'Активный' AND id_user = :user_id ORDER BY client_name");
    $clientsStmt->execute(['user_id' => $current_user_id]);
    $clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);
}


$agents = [];
if ($is_admin) {
    $agents = $db->dbs->query("SELECT id, fio FROM users WHERE status = 1 ORDER BY fio")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<style>
    

    
    .glass-card {
        background: rgba(255, 255, 255, 0.92) !important;
        border: 1px solid rgba(180, 140, 90, 0.25) !important;
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(80, 50, 20, 0.10);
        color: #2C2422 !important;
    }

    
    .neo-input {
        background: #F7F3EE !important;
        border: 1px solid rgba(140, 100, 60, 0.28) !important;
        color: #2C2422 !important;
        border-radius: 8px !important;
    }

    .neo-input:focus {
        background: #ffffff !important;
        border-color: #B8860B !important;
        color: #2C2422 !important;
        box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.15) !important;
    }

    
    .neo-input option {
        background: #fff;
        color: #2C2422;
    }

    
    .text-muted {
        color: #8C6D50 !important;
    }
</style>

<div class="container py-5" style="min-height: 100vh;">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="glass-card p-4 text-white"
                 style="background: rgba(255, 255, 255, 0.88); border: 1px solid rgba(229, 177, 67, 0.2); border-radius: 20px;">
                <h4 class="text-caramel fw-bold mb-4 text-center text-uppercase"
                    style="color: #B8860B; letter-spacing: 1px;">
                    <i class="bi bi-file-earmark-pdf me-2"></i>Отчет по задолженностям
                </h4>
                <div class="alert alert-light border small text-muted mb-4">
                    В отчёт попадают только активные заказы с остатком долга. Отменённые и отклонённые заказы
                    исключаются.
                </div>

                <form action="export/export_neoplach.php" method="GET">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="small text-muted fw-bold mb-2 text-uppercase">Дата С</label>
                            <input type="date" name="start_date" class="form-control neo-input"
                                   value="<?= date('Y-m-01') ?>">
                        </div>
                        <div class="col-6">
                            <label class="small text-muted fw-bold mb-2 text-uppercase">Дата По</label>
                            <input type="date" name="end_date" class="form-control neo-input"
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small text-muted fw-bold mb-2 text-uppercase">Контрагент (Клиент)</label>
                        <select name="id_client" class="form-select neo-input">
                            <option value="">-- Все контрагенты --</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['client_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($is_admin): ?>
                        <div class="mb-4">
                            <label class="small text-muted fw-bold mb-2 text-uppercase">Торговый представитель</label>
                            <select name="id_user" class="form-select neo-input">
                                <option value="">-- Все представители --</option>
                                <?php foreach ($agents as $agent): ?>
                                    <option value="<?= $agent['id'] ?>"><?= htmlspecialchars($agent['fio']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="id_user" value="<?= $current_user_id ?>">
                    <?php endif; ?>

                    <button type="submit" class="btn w-100 fw-bold text-dark py-2.5"
                            style="background: #B8860B; border-radius: 10px; transition: all 0.3s;">
                        <i class="bi bi-printer me-2"></i> Сформировать PDF
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>