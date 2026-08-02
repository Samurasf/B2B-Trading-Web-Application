<?php

global $db;
$action = $_POST['action'] ?? null;
if ($action !== null) {
    $csrfExemptActions = ['auth'];
    if (!in_array($action, $csrfExemptActions, true) && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['message'] = ['text' => 'Сессия формы устарела. Обновите страницу и повторите действие.', 'type' => 'warning'];
        header('Location: index.php?page=catalog');
        exit;
    }

    if ($action === 'auth') {
        $login = trim((string)($_POST['login'] ?? $_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? $_POST['password'] ?? '');
        if ($login === '' || $password === '') {
            $_SESSION['message'] = ['text' => 'Не введены логин или пароль', 'type' => 'danger'];
        } else {
            $stmtAuth = $db->dbs->prepare('SELECT id, login, password, status FROM users WHERE login = :login AND status <> 0 LIMIT 1');
            $stmtAuth->execute(['login' => $login]);
            $user = $stmtAuth->fetch(PDO::FETCH_ASSOC);
            $storedHash = (string)($user['password'] ?? '');
            $legacyMd5 = preg_match('/^[a-f0-9]{32}$/i', $storedHash) === 1;
            $passwordValid = $user && ($legacyMd5
                    ? hash_equals(strtolower($storedHash), md5($password))
                    : password_verify($password, $storedHash));

            if ($passwordValid) {
                if ($legacyMd5 || password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                    $db->dbs->prepare('UPDATE users SET password = :password WHERE id = :id')
                        ->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);
                }
                session_regenerate_id(true);
                $_SESSION['id'] = (int)$user['id'];
                $_SESSION['login'] = $user['login'];
                $_SESSION['status'] = (int)$user['status'];
                $_SESSION['message'] = ['text' => 'Вы успешно авторизовались', 'type' => 'success'];
                header('Location: index.php?page=catalog');
                exit;
            } else {
                $_SESSION['message'] = ['text' => 'Неверный логин или пароль', 'type' => 'danger'];
            }
        }
    }
    if ($action == 'quit') {
        session_unset();
        session_regenerate_id(true);
        $_SESSION['message'] = ['text' => 'Вы вышли из аккаунта', 'type' => 'success'];
    }

    if (!in_array($action, ['auth', 'quit'], true) && !isset($_SESSION['id'])) {
        $_SESSION['message'] = ['text' => 'Сначала войдите в систему', 'type' => 'warning'];
        header('Location: index.php?page=auth');
        exit;
    }

    $adminOnlyActions = [
        'addProduct', 'editProduct', 'arhProduct', 'vostProduct',
        'addUser', 'editUser', 'otkUser', 'vostUser', 'admUser', 'arhUser',
        'addSupplier', 'editSupplier', 'addDelivery', 'editDelivery',
        'addProductType', 'editProductType'
    ];
    if (in_array($action, $adminOnlyActions, true)
        && (int)($_SESSION['status'] ?? 0) !== 100) {
        $_SESSION['message'] = ['text' => 'Недостаточно прав для выполнения операции', 'type' => 'danger'];
        header('Location: index.php?page=catalog');
        exit;
    }


    if ($action == 'addProduct') {
        $mas_files = $db->uploading('images');

        $chars_json = isset($_POST['chars']) ? json_encode($_POST['chars'], JSON_UNESCAPED_UNICODE) : null;

        if (!empty($mas_files)) {
            foreach ($mas_files as $res) {
                $mas = [
                    'id_type' => $_POST['id_type'],
                    'brand' => $_POST['brand'],
                    'name' => $_POST['name'],
                    'price' => $_POST['price'],
                    'weight' => $_POST['weight'],
                    'packaging' => $_POST['packaging'],
                    'characteristics' => $chars_json,
                    'photo' => $res
                ];

                ($r = $db->actionTable('add', $mas, 'products'))
                    ? $_SESSION['message'] = ['text' => 'Товар с фото успешно добавлен', 'type' => 'success']
                    : $_SESSION['message'] = ['text' => 'Ошибка при добавлении товара', 'type' => 'danger'];
            }
        } else {
            $_SESSION['message'] = ['text' => ($GLOBALS['upload_error'] ?: 'Загрузите хотя бы одно изображение!'), 'type' => 'warning'];
        }
        header("Location: index.php?page=admin&items=products");
        exit;
    }
    if ($action == 'editProduct') {
        $id = $_POST['id'];

        $stmt = $db->dbs->prepare("SELECT photo FROM products WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $currentProduct = $stmt->fetch(PDO::FETCH_ASSOC);

        $characteristics = "";
        if (isset($_POST['chars']) && is_array($_POST['chars'])) {
            $characteristics = json_encode($_POST['chars'], JSON_UNESCAPED_UNICODE);
        }
        $photoPath = $currentProduct['photo'];

        if (isset($_FILES['images']['name'][0]) && $_FILES['images']['error'][0] === UPLOAD_ERR_OK) {
            $mas_files = $db->uploading('images');
            if (!empty($mas_files) && !empty($mas_files[0])) {
                $photoPath = $mas_files[0];
            }
        }
        $mas = [
            'id' => $id,
            'name' => $_POST['name'],
            'brand' => $_POST['brand'],
            'id_type' => $_POST['id_type'], 
            'packaging' => $_POST['packaging'],
            'price' => $_POST['price'],
            'weight' => $_POST['weight'],
            'characteristics' => $characteristics, 
            'photo' => $photoPath 
        ];


        $result = $db->actionTable('edit', $mas, 'products');

        if ($result) {
            $_SESSION['message'] = ['text' => 'Товар успешно обновлен', 'type' => 'success'];
        } else {
            $_SESSION['message'] = ['text' => 'Ошибка при обновлении базы данных', 'type' => 'danger'];
        }

        header("Location: index.php?page=admin&items=products");
        exit();
    }
    if ($action == 'arhProduct') {
        $r = $db->dbs->prepare('UPDATE products SET status="Архив" where id = :id');
        ($r->execute(['id' => $_POST['id']])) ? $_SESSION['message'] = ['text' => 'Товар успешно архивирован', 'type' => 'success'] : $_SESSION['message'] = ['text' => 'Произошла ошибка при архивировании товара', 'type' => 'danger'];
    }
    if ($action == 'vostProduct') {
        $r = $db->dbs->prepare('UPDATE products SET status="Продажа" where id = :id');
        ($r->execute(['id' => $_POST['id']])) ? $_SESSION['message'] = ['text' => 'Товар успешно возвращен в продажу', 'type' => 'success'] : $_SESSION['message'] = ['text' => 'Произошла ошибка при возвращении товара в продажу', 'type' => 'danger'];
    }


    if (isset($_POST['action']) && $_POST['action'] == 'addOrder') {

        $client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];


        $comment = trim((string)($_POST['comment'] ?? ''));
        $comment = str_replace("\0", '', $comment);

        if (function_exists('mb_substr')) {
            $comment = mb_substr($comment, 0, 1000, 'UTF-8');
        } else {
            $comment = substr($comment, 0, 1000);
        }

        $comment = $comment !== '' ? $comment : null;

        if ($client_id <= 0 || empty($items)) {
            $_SESSION['message'] = ['text' => 'Ошибка: не выбран клиент или корзина пуста', 'type' => 'danger'];
            header('Location: index.php?page=cart');
            exit();
        }

        try {
            $db->dbs->beginTransaction();

            $clientSql = "SELECT id FROM clients WHERE id = :id AND status = 'Активный'";
            $clientParams = [':id' => $client_id];
            if ((int)($_SESSION['status'] ?? 0) !== 100) {
                $clientSql .= ' AND id_user = :user_id';
                $clientParams[':user_id'] = (int)$_SESSION['id'];
            }
            $clientStmt = $db->dbs->prepare($clientSql . ' FOR UPDATE');
            $clientStmt->execute($clientParams);
            if (!$clientStmt->fetchColumn()) {
                throw new Exception('Клиент не найден, архивирован или недоступен текущему пользователю.');
            }

            $total_price = 0;
            $validItemCount = 0;

            
            $r = $db->dbs->prepare("INSERT INTO orders
            (id_user, id_client, total_sum, comment)
            VALUES (:id_user, :id_client, :total_sum, :comment)");

            $r->execute([
                ':id_user' => (int)$_SESSION['id'],
                ':id_client' => $client_id,
                ':total_sum' => 0,
                ':comment' => $comment
            ]);

            $order_id = $db->dbs->lastInsertId();

            $check_stock_stmt = $db->dbs->prepare("SELECT hranitsya, name, brand, price, status FROM products WHERE id = :id FOR UPDATE");
            $insert_item_stmt = $db->dbs->prepare("INSERT INTO order_items (id_order, id_product, quantity, price) VALUES (:id_order, :id_product, :quantity, :price)");
            $update_stock_stmt = $db->dbs->prepare("UPDATE products SET hranitsya = hranitsya - :quantity WHERE id = :id");

            foreach ($items as $item) {
                $product_id = (int)($item['product_id'] ?? 0);
                $quantity = (int)($item['qty'] ?? 0);

                if ($product_id <= 0 || $quantity <= 0) {
                    continue;
                }

                $check_stock_stmt->execute([':id' => $product_id]);
                $product = $check_stock_stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception("Товар с ID {$product_id} не найден в базе данных.");
                }

                if ($product['status'] !== 'Продажа') {
                    throw new Exception("Товар «{$product['brand']} {$product['name']}» недоступен для продажи.");
                }

                if ((int)$product['hranitsya'] < $quantity) {
                    throw new Exception("Недостаточно товара на складе: «{$product['brand']} {$product['name']}» (доступно: {$product['hranitsya']} шт., запрошено: {$quantity} шт.).");
                }

                $price = (float)$product['price'];
                $total = $price * $quantity;

                $insert_item_stmt->execute([
                    ':id_order' => $order_id,
                    ':id_product' => $product_id,
                    ':quantity' => $quantity,
                    ':price' => $price 
                ]);
                $validItemCount++;

                $update_stock_stmt->execute([
                    ':quantity' => $quantity,
                    ':id' => $product_id
                ]);

                $total_price += $total;
            }

            if ($validItemCount === 0) {
                throw new Exception('В заказе нет корректных товарных позиций.');
            }

            
            $update = $db->dbs->prepare("UPDATE orders SET total_sum = :total_sum WHERE id = :id_order");
            $update->execute([':total_sum' => $total_price, ':id_order' => $order_id]);

            
            
            
            $overpaid_stmt = $db->dbs->prepare("
                SELECT o.id as old_order_id, (SUM(p.sum) - o.total_sum) as overpayment
                FROM orders o
                JOIN payments p ON p.id_order = o.id
                WHERE o.id_client = :id_client AND o.status NOT IN ('Отменен', 'Отклонен')
                GROUP BY o.id
                HAVING overpayment > 0
            ");
            $overpaid_stmt->execute([':id_client' => $client_id]);
            $overpaid_orders = $overpaid_stmt->fetchAll(PDO::FETCH_ASSOC);

            $remaining_debt_to_cover = $total_price;
            $insert_payment = $db->dbs->prepare("INSERT INTO payments (id_order, payment_type, sum, payment_date) VALUES (:id_order, 'Наличные', :sum, CURDATE())");

            foreach ($overpaid_orders as $old_order) {
                if ($remaining_debt_to_cover <= 0) break; 

                $available_funds = (float)$old_order['overpayment'];
                $transfer_amount = min($available_funds, $remaining_debt_to_cover);

                
                $insert_payment->execute([
                    ':id_order' => $old_order['old_order_id'],
                    ':sum' => -$transfer_amount
                ]);

                
                $insert_payment->execute([
                    ':id_order' => $order_id,
                    ':sum' => $transfer_amount
                ]);

                $remaining_debt_to_cover -= $transfer_amount;
            }
            

            
            $updateClient = $db->dbs->prepare("
                UPDATE clients c SET c.dolg = (
                    (SELECT COALESCE(SUM(total_sum), 0) FROM orders WHERE id_client = c.id AND status NOT IN ('Отменен', 'Отклонен'))
                    -
                    (SELECT COALESCE(SUM(p.sum), 0) FROM payments p JOIN orders o ON p.id_order = o.id WHERE o.id_client = c.id)
                ) WHERE c.id = :id_client
            ");
            $updateClient->execute([':id_client' => $client_id]);

            
            $db->dbs->commit();

            $_SESSION['message'] = [
                'text' => "Заказ №{$order_id} успешно оформлен!",
                'type' => 'success'
            ];

            header('Location: index.php?page=history');
            exit();

        } catch (Exception $e) {
            
            if ($db->dbs->inTransaction()) {
                $db->dbs->rollBack();
            }

            $_SESSION['message'] = [
                'text' => 'Ошибка при оформлении: ' . $e->getMessage(),
                'type' => 'danger'
            ];
            header('Location: index.php?page=cart');
            exit();
        }
    }


    
    if ($action == 'addUser') {
        $mas = [
            'login' => trim((string)$_POST['login']),
            'password' => (string)$_POST['password'],
            'fio' => trim((string)$_POST['fio']),
            'phone' => trim((string)$_POST['phone']),
            'status' => 1
        ];
        try {
            $db->actionTable('add', $mas, 'users');
            $_SESSION['message'] = ['text' => 'Пользователь успешно добавлен', 'type' => 'success'];
        } catch (Throwable $e) {
            $_SESSION['message'] = ['text' => 'Не удалось добавить пользователя. Проверьте уникальность логина.', 'type' => 'danger'];
        }
        header('Location: index.php?page=admin&items=users');
        exit;
    }
    if ($action == 'editUser') {
        $userId = (int)($_POST['id'] ?? 0);
        $allowedStatuses = [0, 1, 100];
        $status = (int)($_POST['status'] ?? 1);
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 1;
        }
        if ($userId === (int)$_SESSION['id'] && $status !== 100) {
            $_SESSION['message'] = ['text' => 'Нельзя снять административные права у текущей учётной записи', 'type' => 'warning'];
        } else {
            $mas = [
                'id' => $userId,
                'login' => trim((string)$_POST['login']),
                'fio' => trim((string)$_POST['fio']),
                'phone' => trim((string)$_POST['phone']),
                'status' => $status
            ];
            if (!empty($_POST['password'])) {
                $mas['password'] = (string)$_POST['password'];
            }
            try {
                $db->actionTable('edit', $mas, 'users');
                $_SESSION['message'] = ['text' => 'Пользователь успешно изменён', 'type' => 'success'];
            } catch (Throwable $e) {
                $_SESSION['message'] = ['text' => 'Не удалось изменить пользователя', 'type' => 'danger'];
            }
        }
        header('Location: index.php?page=admin&items=users');
        exit;
    }
    if (in_array($action, ['otkUser', 'arhUser', 'vostUser', 'admUser'], true)) {
        $userId = (int)($_POST['id'] ?? 0);
        if ($userId === (int)$_SESSION['id'] && in_array($action, ['otkUser', 'arhUser'], true)) {
            $_SESSION['message'] = ['text' => 'Нельзя архивировать текущую учётную запись', 'type' => 'warning'];
        } else {
            $newStatus = $action === 'admUser' ? 100 : ($action === 'vostUser' ? 1 : 0);
            $stmt = $db->dbs->prepare('UPDATE users SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $newStatus, 'id' => $userId]);
            $message = $newStatus === 100 ? 'Пользователь назначен администратором' : ($newStatus === 1 ? 'Представитель восстановлен' : 'Представитель архивирован');
            $_SESSION['message'] = ['text' => $message, 'type' => 'success'];
        }
        header('Location: index.php?page=admin&items=users');
        exit;
    }


    if ($action == 'addSupplier') {
        $mas = [
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address'],
            'contact_person' => $_POST['contact_person']
        ];
        ($r = $db->actionTable('add', $mas, 'suppliers')) ? $_SESSION['message'] = ['text' => 'Поставщик успешно добавлен', 'type' => 'success'] : $_SESSION['message'] = ['text' => 'Произошла ошибка при добавлении поставщика', 'type' => 'danger'];
        header("Location: index.php?page=admin&items=suppliers");
        exit;
    }
    if ($action == 'editSupplier') {
        $mas = [
            'id' => $_POST['id'],
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address'],
            'contact_person' => $_POST['contact_person']
        ];
        ($r = $db->actionTable('edit', $mas, 'suppliers')) ? $_SESSION['message'] = ['text' => 'Поставщик успешно изменен', 'type' => 'success'] : $_SESSION['message'] = ['text' => 'Произошла ошибка при изменении поставщика', 'type' => 'danger'];
        header("Location: index.php?page=admin&items=suppliers");
        exit;
    }


    
    if ($action == 'addDelivery') {
        try {
            $db->dbs->beginTransaction(); 

            $stmt = $db->dbs->prepare("INSERT INTO deliveries (id_supplier, delivery_date, total_sum) VALUES (?, ?, ?)");
            $stmt->execute([
                $_POST['id_supplier'],
                $_POST['delivery_date'],
                $_POST['total_sum']
            ]);

            $delivery_id = $db->dbs->lastInsertId();

            if (!empty($_POST['items']) && is_array($_POST['items'])) {

                
                $item_stmt = $db->dbs->prepare("INSERT INTO delivery_items (id_delivery, id_product, quantity, price) VALUES (?, ?, ?, ?)");

                
                $update_stock_stmt = $db->dbs->prepare("UPDATE products SET hranitsya = hranitsya + ? WHERE id = ?");

                foreach ($_POST['items'] as $item) {
                    if (empty($item['id_product']) || empty($item['quantity'])) continue;

                    
                    $item_stmt->execute([
                        $delivery_id,
                        $item['id_product'],
                        $item['quantity'],
                        $item['price']
                    ]);

                    
                    $update_stock_stmt->execute([
                        $item['quantity'],
                        $item['id_product']
                    ]);
                }
            }

            $db->dbs->commit();
            $_SESSION['message'] = ['text' => 'Поставка оформлена, остатки на складе обновлены', 'type' => 'success'];

        } catch (Exception $e) {
            $db->dbs->rollBack();
            $_SESSION['message'] = ['text' => 'Ошибка при оформлении поставки ', 'type' => 'danger'];
        }

        header("Location: index.php?page=admin&items=deliveries");
        exit();
    }
    if ($action == 'editDelivery') {
        try {
            $db->dbs->beginTransaction();
            $id_delivery = $_POST['id'];

            
            $stmt = $db->dbs->prepare("UPDATE deliveries SET id_supplier=?, delivery_date=?, total_sum=? WHERE id=?");
            $stmt->execute([$_POST['id_supplier'], $_POST['delivery_date'], $_POST['total_sum'], $id_delivery]);

            
            $old_items = $db->dbs->prepare("SELECT id_product, quantity FROM delivery_items WHERE id_delivery = ?");
            $old_items->execute([$id_delivery]);
            $update_stock = $db->dbs->prepare("UPDATE products SET hranitsya = hranitsya - ? WHERE id = ?");
            while ($old = $old_items->fetch()) {
                $update_stock->execute([$old['quantity'], $old['id_product']]);
            }

            
            $db->dbs->prepare("DELETE FROM delivery_items WHERE id_delivery = ?")->execute([$id_delivery]);

            
            $ins_item = $db->dbs->prepare("INSERT INTO delivery_items (id_delivery, id_product, quantity, price) VALUES (?, ?, ?, ?)");
            $up_stock = $db->dbs->prepare("UPDATE products SET hranitsya = hranitsya + ? WHERE id = ?");

            foreach ($_POST['items'] as $item) {
                $ins_item->execute([$id_delivery, $item['id_product'], $item['quantity'], $item['price']]);
                $up_stock->execute([$item['quantity'], $item['id_product']]);
            }

            $db->dbs->commit();
            $_SESSION['message'] = ['text' => 'Поставка успешно обновлена', 'type' => 'success'];
        } catch (Exception $e) {
            $db->dbs->rollBack();
            $_SESSION['message'] = ['text' => 'Ошибка при редактировании поставки ', 'type' => 'danger'];
        }
        header("Location: index.php?page=admin&items=deliveries");
        exit();
    }


    if (isset($action) && $action == 'addProductType') {
        
        $template_raw = $_POST['characteristics_template'];
        $template_array = array_map('trim', explode(',', $template_raw));
        $template_json = json_encode($template_array, JSON_UNESCAPED_UNICODE);
        $mas = [
            'name_type' => $_POST['name_type'],
            'category' => $_POST['category'],
            'characteristics_template' => $template_json
        ];
        ($r = $db->actionTable('add', $mas, 'product_types')) ? $_SESSION['message'] = ['text' => 'Тип товара успешно добавлен', 'type' => 'success'] : $_SESSION['message'] = ['text' => 'Произошла ошибка при добавлении типа товара', 'type' => 'danger'];


        header("Location: index.php?page=admin&items=tiptovara");
        exit;
    }
    if (isset($action) && $action == 'editProductType') {
        $template_raw = $_POST['characteristics_template'];
        $template_array = array_map('trim', explode(',', $template_raw));
        $template_json = json_encode($template_array, JSON_UNESCAPED_UNICODE);

        $sql = "UPDATE product_types SET name_type = ?, category = ?, characteristics_template = ? WHERE id = ?";
        $db->dbs->prepare($sql)->execute([
            $_POST['name_type'],
            $_POST['category'],
            $template_json,
            $_POST['id']
        ]);

        header("Location: index.php?page=admin&items=tiptovara");
        exit;
    }


    if ($action === 'addClient') {
        $isAdmin = (int)($_SESSION['status'] ?? 0) === 100;
        $ownerId = $isAdmin ? (int)($_POST['id_user'] ?? 0) : (int)($_SESSION['id'] ?? 0);
        $inn = preg_replace('/\D+/', '', (string)($_POST['inn'] ?? ''));
        if ($ownerId <= 0 || !in_array(strlen($inn), [10, 12], true)
            || trim((string)($_POST['client_name'] ?? '')) === '') {
            $_SESSION['message'] = ['text' => 'Проверьте обязательные поля и корректность ИНН', 'type' => 'danger'];
        } else {
            $stmt = $db->dbs->prepare(
                'INSERT INTO clients (client_name, fio_predst, phone, address, bank_number, inn, id_user)
'
                . 'VALUES (:client_name, :fio_predst, :phone, :address, :bank_number, :inn, :id_user)'
            );
            $stmt->execute([
                'client_name' => trim((string)$_POST['client_name']),
                'fio_predst' => trim((string)$_POST['fio_predst']),
                'phone' => trim((string)$_POST['phone']),
                'address' => trim((string)($_POST['address'] ?? '')),
                'bank_number' => trim((string)($_POST['bank_number'] ?? '')),
                'inn' => $inn,
                'id_user' => $ownerId
            ]);
            $_SESSION['message'] = ['text' => 'Клиент успешно добавлен', 'type' => 'success'];
        }
        header('Location: index.php?page=clients');
        exit;
    }

    if ($action === 'editClient') {
        $isAdmin = (int)($_SESSION['status'] ?? 0) === 100;
        $clientId = (int)($_POST['client_id'] ?? 0);
        $ownerCheck = $db->dbs->prepare('SELECT id_user FROM clients WHERE id = :id');
        $ownerCheck->execute(['id' => $clientId]);
        $currentOwner = (int)$ownerCheck->fetchColumn();
        if (!$clientId || (!$isAdmin && $currentOwner !== (int)$_SESSION['id'])) {
            $_SESSION['message'] = ['text' => 'Клиент не найден или недостаточно прав', 'type' => 'danger'];
        } else {
            $ownerId = $isAdmin ? (int)($_POST['id_user'] ?? $currentOwner) : $currentOwner;
            $inn = preg_replace('/\D+/', '', (string)($_POST['inn'] ?? ''));
            if (!in_array(strlen($inn), [10, 12], true)) {
                $_SESSION['message'] = ['text' => 'ИНН должен содержать 10 или 12 цифр', 'type' => 'danger'];
            } else {
                $stmt = $db->dbs->prepare(
                    'UPDATE clients SET client_name=:client_name, fio_predst=:fio_predst, phone=:phone,
'
                    . 'address=:address, bank_number=:bank_number, inn=:inn, id_user=:id_user WHERE id=:id'
                );
                $stmt->execute([
                    'client_name' => trim((string)$_POST['client_name']),
                    'fio_predst' => trim((string)$_POST['fio_predst']),
                    'phone' => trim((string)$_POST['phone']),
                    'address' => trim((string)($_POST['address'] ?? '')),
                    'bank_number' => trim((string)($_POST['bank_number'] ?? '')),
                    'inn' => $inn,
                    'id_user' => $ownerId,
                    'id' => $clientId
                ]);
                $_SESSION['message'] = ['text' => 'Клиент успешно изменён', 'type' => 'success'];
            }
        }
        header('Location: index.php?page=clients');
        exit;
    }

    if (in_array($action, ['arhClient', 'vostClient'], true)) {
        if ((int)($_SESSION['status'] ?? 0) !== 100) {
            $_SESSION['message'] = ['text' => 'Изменять статус клиента может только администратор', 'type' => 'danger'];
        } else {
            $status = $action === 'arhClient' ? 'Архив' : 'Активный';
            $stmt = $db->dbs->prepare('UPDATE clients SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => (int)($_POST['id'] ?? 0)]);
            $_SESSION['message'] = ['text' => $status === 'Архив' ? 'Клиент архивирован' : 'Клиент восстановлен', 'type' => 'success'];
        }
        header('Location: index.php?page=clients');
        exit;
    }
}