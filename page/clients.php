<?php
if (!isset($_SESSION['id'])) {
    header('Location: index.php?page=auth');
    exit;
}

$isAdmin = (int)($_SESSION['status'] ?? 0) === 100;

if ($isAdmin) {
    $stmt = $db->dbs->query(
        "SELECT c.*, u.fio AS user_fio
         FROM clients c
         LEFT JOIN users u ON u.id = c.id_user
         ORDER BY c.client_name ASC"
    );
} else {
    $stmt = $db->dbs->prepare(
        "SELECT c.*, u.fio AS user_fio
         FROM clients c
         LEFT JOIN users u ON u.id = c.id_user
         WHERE c.id_user = :user_id
         ORDER BY c.client_name ASC"
    );
    $stmt->execute(['user_id' => (int)$_SESSION['id']]);
}
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeCount = count(array_filter($clients, static function (array $client) {
    return $client['status'] === 'Активный';
}));
$totalDebt = array_sum(array_map(static function (array $client) {
    return max(0, (float)$client['dolg']);
}, $clients));

$editClient = null;
if (isset($_GET['edit'], $_GET['id']) && $_GET['edit'] === 'client') {
    $sql = "SELECT * FROM clients WHERE id = :id" . ($isAdmin ? '' : ' AND id_user = :user_id');
    $editStmt = $db->dbs->prepare($sql);
    $params = ['id' => (int)$_GET['id']];
    if (!$isAdmin) {
        $params['user_id'] = (int)$_SESSION['id'];
    }
    $editStmt->execute($params);
    $editClient = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$users = [];
if ($isAdmin) {
    $users = $db->dbs->query(
        "SELECT id, fio FROM users WHERE status IN ('1', '100') ORDER BY fio ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="admin-premium-layout d-flex">
    <main class="admin-content flex-grow-1 p-4">
        <div class="content-glass-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="m-0 fw-light">
                        <i class="bi bi-people-fill text-caramel me-2"></i>
                        <?= $isAdmin ? 'Все клиенты' : 'Мои клиенты' ?>
                    </h2>
                    <div class="text-muted mt-1">
                        Всего: <strong><?= count($clients) ?></strong>, активных: <strong><?= $activeCount ?></strong>,
                        задолженность: <strong><?= number_format($totalDebt, 2, ',', ' ') ?> ₽</strong>
                    </div>
                </div>
                <button class="btn btn-premium shadow-sm" data-bs-toggle="modal" data-bs-target="#addClientModal">
                    <i class="bi bi-plus-lg me-2"></i>Добавить клиента
                </button>
            </div>

            <div class="client-toolbar mb-4">
                <div class="client-search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="search" id="clientSearch" class="form-control"
                           placeholder="Поиск по названию, ИНН, телефону, адресу, представителю…"
                           autocomplete="off">
                </div>
                <select id="clientStatusFilter" class="form-select" aria-label="Фильтр по статусу">
                    <option value="">Все статусы</option>
                    <option value="Активный">Активные</option>
                    <option value="Архив">Архив</option>
                </select>
                <select id="clientSort" class="form-select" aria-label="Сортировка клиентов">
                    <option value="name-asc">Название: А—Я</option>
                    <option value="name-desc">Название: Я—А</option>
                    <option value="debt-desc">Долг: сначала большой</option>
                    <option value="debt-asc">Долг: сначала небольшой</option>
                    <?php if ($isAdmin): ?>
                        <option value="user-asc">Торгпред: А—Я</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table admin-table-premium align-middle" id="clientsTable">
                    <thead>
                    <tr>
                        <th>Название / реквизиты</th>
                        <th>Контакты</th>
                        <th>Адрес</th>
                        <?php if ($isAdmin): ?>
                            <th>Торгпред</th><?php endif; ?>
                        <th class="client-debt-heading">Долг</th>
                        <th>Статус</th>
                        <?php if ($isAdmin): ?>
                            <th class="text-end">Действия</th><?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clients as $client):
                        $searchText = implode(' ', [
                            $client['id'], $client['client_name'], $client['fio_predst'], $client['phone'],
                            $client['address'], $client['bank_number'], $client['inn'], $client['status'],
                            $client['user_fio'] ?? ''
                        ]);
                        ?>
                        <tr class="client-row"
                            data-name="<?= htmlspecialchars(mb_strtolower((string)$client['client_name'])) ?>"
                            data-user="<?= htmlspecialchars(mb_strtolower((string)($client['user_fio'] ?? ''))) ?>"
                            data-debt="<?= (float)$client['dolg'] ?>"
                            data-status="<?= htmlspecialchars($client['status']) ?>"
                            data-search="<?= htmlspecialchars(mb_strtolower($searchText)) ?>">
                            <td>
                                <div class="fw-bold fs-5"><?= htmlspecialchars($client['client_name']) ?></div>
                                <div class="small text-muted">ИНН: <?= htmlspecialchars($client['inn']) ?></div>
                                <div class="small text-muted">
                                    Счёт: <?= htmlspecialchars($client['bank_number'] ?: 'не указан') ?></div>
                            </td>
                            <td>
                                <div>
                                    <i class="bi bi-telephone text-caramel me-2"></i><?= htmlspecialchars($client['phone']) ?>
                                </div>
                                <div class="small text-muted mt-1">
                                    Представитель: <?= htmlspecialchars($client['fio_predst']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="small client-address">
                                    <i class="bi bi-geo-alt text-caramel me-1"></i><?= htmlspecialchars($client['address'] ?: 'не указан') ?>
                                </div>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td><?= htmlspecialchars($client['user_fio'] ?: 'Не назначен') ?></td>
                            <?php endif; ?>
                            <td class="client-debt-cell">
                                <span class="client-debt-value fw-bold fs-5 <?= (float)$client['dolg'] > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= number_format((float)$client['dolg'], 2, ',', ' ') ?>&nbsp;₽
                                </span>
                            </td>
                            <td>
                                <?php if ($client['status'] === 'Активный'): ?>
                                    <span class="status-badge status-active"><i class="bi bi-check-circle me-1"></i>Активен</span>
                                <?php else: ?>
                                    <span class="status-badge status-archive"><i
                                                class="bi bi-archive me-1"></i>Архив</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td class="text-end text-nowrap">
                                    <a href="index.php?page=clients&edit=client&id=<?= (int)$client['id'] ?>"
                                       class="btn-icon-glass text-decoration-none" title="Редактировать">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Изменить статус клиента?')">
                                        <input type="hidden" name="action"
                                               value="<?= $client['status'] === 'Активный' ? 'arhClient' : 'vostClient' ?>">
                                        <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
                                        <button type="submit" class="btn-icon-glass ms-1"
                                                title="<?= $client['status'] === 'Активный' ? 'Архивировать' : 'Восстановить' ?>">
                                            <i class="bi <?= $client['status'] === 'Активный' ? 'bi-archive text-danger' : 'bi-arrow-counterclockwise text-success' ?>"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="clientsEmptyRow" class="d-none">
                        <td colspan="<?= $isAdmin ? 7 : 5 ?>" class="text-center py-5">
                            <div class="empty-state-icon"><i class="bi bi-person-x"></i></div>
                            <h5 class="mt-3">Клиенты не найдены</h5>
                            <p class="text-muted mb-0">Измените запрос или сбросьте фильтр статуса.</p>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div class="modal fade" id="addClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-caramel me-2"></i>Новый клиент
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body p-4">
                <form method="post">
                    <input type="hidden" name="action" value="addClient">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($isAdmin): ?>
                        <div class="mb-3">
                            <label class="form-label">Привязать к сотруднику</label>
                            <select name="id_user" class="form-select" required>
                                <option value="" selected disabled>Выберите сотрудника…</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= (int)$user['id'] ?>"><?= htmlspecialchars($user['fio']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="id_user" value="<?= (int)$_SESSION['id'] ?>">
                    <?php endif; ?>
                    <div class="mb-3"><label class="form-label">Наименование организации</label><input type="text"
                                                                                                       name="client_name"
                                                                                                       class="form-control"
                                                                                                       required
                                                                                                       maxlength="255">
                    </div>
                    <div class="mb-3"><label class="form-label">ФИО представителя</label><input type="text"
                                                                                                name="fio_predst"
                                                                                                class="form-control"
                                                                                                required
                                                                                                maxlength="255"></div>
                    <div class="mb-3"><label class="form-label">Телефон</label><input type="tel" name="phone"
                                                                                      class="form-control" required
                                                                                      maxlength="30"
                                                                                      placeholder="+7 (___) ___-__-__">
                    </div>
                    <div class="mb-3"><label class="form-label">ИНН</label><input type="text" name="inn"
                                                                                  class="form-control" required
                                                                                  inputmode="numeric"
                                                                                  pattern="\d{10}|\d{12}"
                                                                                  title="ИНН должен содержать 10 или 12 цифр">
                    </div>
                    <div class="mb-3"><label class="form-label">Расчётный счёт</label><input type="text"
                                                                                             name="bank_number"
                                                                                             class="form-control"
                                                                                             maxlength="50"></div>
                    <div class="mb-4"><label class="form-label">Адрес</label><input type="text" name="address"
                                                                                    class="form-control"
                                                                                    maxlength="255"></div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-premium btn-lg"><i class="bi bi-check2-circle me-2"></i>Добавить
                            клиента
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($editClient): ?>
    <div class="modal fade" id="editClientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-modal border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-caramel me-2"></i>Редактировать
                        клиента</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="post">
                        <input type="hidden" name="action" value="editClient">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="client_id" value="<?= (int)$editClient['id'] ?>">
                        <?php if ($isAdmin): ?>
                            <div class="mb-3"><label class="form-label">Ответственный сотрудник</label><select
                                        name="id_user" class="form-select" required>
                                    <?php foreach ($users as $user): ?>
                                        <option
                                        value="<?= (int)$user['id'] ?>" <?= (int)$user['id'] === (int)$editClient['id_user'] ? 'selected' : '' ?>><?= htmlspecialchars($user['fio']) ?></option><?php endforeach; ?>
                                </select></div>
                        <?php endif; ?>
                        <div class="mb-3"><label class="form-label">Наименование организации</label><input type="text"
                                                                                                           name="client_name"
                                                                                                           class="form-control"
                                                                                                           value="<?= htmlspecialchars($editClient['client_name']) ?>"
                                                                                                           required
                                                                                                           maxlength="255">
                        </div>
                        <div class="mb-3"><label class="form-label">ФИО представителя</label><input type="text"
                                                                                                    name="fio_predst"
                                                                                                    class="form-control"
                                                                                                    value="<?= htmlspecialchars($editClient['fio_predst']) ?>"
                                                                                                    required
                                                                                                    maxlength="255">
                        </div>
                        <div class="mb-3"><label class="form-label">Телефон</label><input type="tel" name="phone"
                                                                                          class="form-control"
                                                                                          value="<?= htmlspecialchars($editClient['phone']) ?>"
                                                                                          required maxlength="30"></div>
                        <div class="mb-3"><label class="form-label">ИНН</label><input type="text" name="inn"
                                                                                      class="form-control"
                                                                                      value="<?= htmlspecialchars($editClient['inn']) ?>"
                                                                                      required inputmode="numeric"
                                                                                      pattern="\d{10}|\d{12}"></div>
                        <div class="mb-3"><label class="form-label">Расчётный счёт</label><input type="text"
                                                                                                 name="bank_number"
                                                                                                 class="form-control"
                                                                                                 value="<?= htmlspecialchars($editClient['bank_number']) ?>"
                                                                                                 maxlength="50"></div>
                        <div class="mb-4"><label class="form-label">Адрес</label><input type="text" name="address"
                                                                                        class="form-control"
                                                                                        value="<?= htmlspecialchars($editClient['address']) ?>"
                                                                                        maxlength="255"></div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-premium btn-lg">Сохранить изменения</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('editClientModal')).show());</script>
<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const search = document.getElementById('clientSearch');
        const status = document.getElementById('clientStatusFilter');
        const sort = document.getElementById('clientSort');
        const tbody = document.querySelector('#clientsTable tbody');
        const emptyRow = document.getElementById('clientsEmptyRow');
        const rows = Array.from(tbody.querySelectorAll('.client-row'));

        const normalize = value => value.toLocaleLowerCase('ru').trim();
        const apply = () => {
            const query = normalize(search.value);
            const selectedStatus = status.value;
            let visible = 0;

            rows.forEach(row => {
                const matchesSearch = !query || row.dataset.search.includes(query);
                const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
                const show = matchesSearch && matchesStatus;
                row.classList.toggle('d-none', !show);
                if (show) visible++;
            });

            const [field, direction] = sort.value.split('-');
            const factor = direction === 'desc' ? -1 : 1;
            rows.sort((a, b) => {
                if (field === 'debt') return (Number(a.dataset.debt) - Number(b.dataset.debt)) * factor;
                const key = field === 'user' ? 'user' : 'name';
                return a.dataset[key].localeCompare(b.dataset[key], 'ru', {sensitivity: 'base'}) * factor;
            }).forEach(row => tbody.insertBefore(row, emptyRow));

            emptyRow.classList.toggle('d-none', visible !== 0);
        };

        search.addEventListener('input', apply);
        status.addEventListener('change', apply);
        sort.addEventListener('change', apply);
    });
</script>

<style>
    .admin-premium-layout {
        min-height: 100vh;
        background: linear-gradient(160deg, #f7f3ee 0%, #efe9df 60%, #f2ece2 100%);
        color: #2c2422
    }

    .content-glass-card {
        background: rgba(255, 255, 255, .92);
        border: 1px solid rgba(180, 140, 90, .22);
        border-radius: 20px;
        min-height: 82vh;
        color: #2c2422
    }

    .client-toolbar {
        display: grid;
        grid-template-columns:minmax(280px, 1fr) 180px 230px;
        gap: 12px
    }

    .client-search-wrap {
        position: relative
    }

    .client-search-wrap .bi {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #9b8880;
        z-index: 2
    }

    .client-search-wrap input {
        padding-left: 42px
    }

    .client-toolbar .form-control, .client-toolbar .form-select, .modal .form-control, .modal .form-select {
        border: 1px solid rgba(140, 100, 60, .25);
        background: #fff;
        color: #2c2422;
        border-radius: 12px;
        min-height: 44px
    }

    .admin-table-premium {
        border-collapse: separate;
        border-spacing: 0 8px;
        color: #2c2422;
        min-width: 1180px;
    }

    .admin-table-premium th {
        color: #96700b;
        border: 0;
        text-transform: uppercase;
        font-size: .74rem;
        letter-spacing: .06em;
        padding: 10px 15px;
        white-space: nowrap
    }

    .admin-table-premium td {
        background: #fff;
        border-top: 1px solid rgba(180, 140, 90, .12);
        border-bottom: 1px solid rgba(180, 140, 90, .12);
        padding: 15px;
        color: #2c2422
    }

    .admin-table-premium td:first-child {
        border-left: 1px solid rgba(180, 140, 90, .12);
        border-radius: 12px 0 0 12px
    }

    .admin-table-premium td:last-child {
        border-right: 1px solid rgba(180, 140, 90, .12);
        border-radius: 0 12px 12px 0
    }

    .admin-table-premium tbody tr:not(#clientsEmptyRow):hover td {
        background: #fffaf0;
        border-color: rgba(184, 134, 11, .25)
    }

    .client-address {
        max-width: 230px;
        line-height: 1.35
    }

    .client-debt-heading,
    .client-debt-cell {
        min-width: 145px;
        white-space: nowrap;
    }

    .client-debt-cell {
        text-align: right;
    }

    .client-debt-value {
        display: inline-block;
        white-space: nowrap;
        word-break: keep-all;
    }

    .btn-premium {
        background: linear-gradient(135deg, #b8860b, #c99a20);
        color: #fff;
        border: 0;
        border-radius: 14px;
        padding: 10px 20px;
        font-weight: 600
    }

    .btn-premium:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(184, 134, 11, .25);
        color: #fff
    }

    .btn-icon-glass {
        background: #f7f3ee;
        border: 1px solid rgba(180, 140, 90, .2);
        color: #4a3728;
        padding: 7px 10px;
        border-radius: 8px;
        transition: .2s
    }

    .btn-icon-glass:hover {
        background: #f4ead7;
        color: #96700b
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 6px 10px;
        font-size: .8rem;
        font-weight: 600;
        white-space: nowrap
    }

    .status-active {
        background: rgba(25, 135, 84, .1);
        color: #147246;
        border: 1px solid rgba(25, 135, 84, .25)
    }

    .status-archive {
        background: rgba(108, 117, 125, .1);
        color: #626a70;
        border: 1px solid rgba(108, 117, 125, .22)
    }

    .text-caramel {
        color: #b8860b !important
    }

    .empty-state-icon {
        width: 62px;
        height: 62px;
        margin: auto;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: #f7f3ee;
        color: #b8860b;
        font-size: 1.8rem
    }

    .glass-modal {
        background: #fff !important;
        border: 1px solid rgba(180, 140, 90, .3) !important;
        color: #2c2422
    }

    @media (max-width: 900px) {
        .client-toolbar {
            grid-template-columns:1fr
        }

        .admin-content {
            padding: 14px !important
        }

        .content-glass-card {
            padding: 18px !important
        }

        .table-responsive {
            overflow-x: auto
        }
    }
</style>