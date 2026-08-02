<?php


ob_start();

$sessionLifetime = 60 * 60 * 24 * 30; 
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? null) == 443);

ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
ini_set('session.cookie_lifetime', (string)$sessionLifetime);
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');


session_set_cookie_params(
    $sessionLifetime,
    '/',
    '',
    $isHttps,
    true
);

session_start();

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/action.php';
global $db;


$requestedPage = trim((string)($_GET['page'] ?? ''));
if ($requestedPage === '') {
    $requestedPage = isset($_SESSION['id']) ? 'catalog' : 'auth';
}


if (!preg_match('/^[a-zA-Z0-9_-]+$/', $requestedPage)) {
    $requestedPage = isset($_SESSION['id']) ? 'catalog' : 'auth';
}

$pageFile = __DIR__ . '/page/' . $requestedPage . '.php';
if (!is_file($pageFile)) {
    $requestedPage = isset($_SESSION['id']) ? 'catalog' : 'auth';
    $pageFile = __DIR__ . '/page/' . $requestedPage . '.php';
}


if (!isset($_SESSION['id']) && $requestedPage !== 'auth') {
    $_SESSION['message'] = [
        'text' => 'Сессия завершилась. Войдите в систему повторно.',
        'type' => 'warning'
    ];
    header('Location: index.php?page=auth');
    exit;
}


if (isset($_SESSION['id']) && $requestedPage === 'auth') {
    header('Location: index.php?page=catalog');
    exit;
}


$adminOnlyPages = ['admin', 'analiz_prodazh'];
if (in_array($requestedPage, $adminOnlyPages, true)
    && (int)($_SESSION['status'] ?? 0) !== 100) {
    $_SESSION['message'] = [
        'text' => 'Недостаточно прав для просмотра этой страницы.',
        'type' => 'danger'
    ];
    header('Location: index.php?page=catalog');
    exit;
}

$currentPage = $requestedPage;


if (isset($_SESSION['id']) && !headers_sent()) {
    
    setcookie(
        session_name(),
        session_id(),
        time() + $sessionLifetime,
        '/',
        '',
        $isHttps,
        true
    );
}
?>
<!DOCTYPE html>
<html lang="ru" >
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ИП Крылова И.Н.</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="classes/images/iconn.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style id="light-override-global">
        

        
        .bg-dark {
            background-color: #F7F3EE !important;
            color: #2C2422 !important;
        }

        
        .text-white {
            color: #2C2422 !important;
        }

        
        .text-muted,
        .text-white-50 {
            color: #9B8880 !important;
        }

        
        .toast.bg-dark,
        .toast.bg-dark .toast-body {
            background: #FFFFFF !important;
            color: #2C2422 !important;
            border: 1px solid rgba(180, 140, 90, 0.25);
        }

        
        .dropdown-menu-dark {
            background-color: rgba(255, 255, 255, 0.96) !important;
            border: 1px solid rgba(180, 140, 90, 0.22) !important;
            border-radius: 12px !important;
            box-shadow: 0 8px 25px rgba(80, 50, 20, 0.14);
        }

        .dropdown-menu-dark .dropdown-item {
            color: #4A3728 !important;
        }

        .dropdown-menu-dark .dropdown-item:hover,
        .dropdown-menu-dark .dropdown-item.active {
            background: rgba(184, 134, 11, 0.10) !important;
            color: #B8860B !important;
        }

        
        .navbar-dark .navbar-toggler-icon {
            filter: invert(1) sepia(1) saturate(2) hue-rotate(10deg) brightness(0.4);
        }

        
        .border-secondary {
            border-color: rgba(140, 100, 60, 0.28) !important;
        }

        
        .border-white {
            border-color: rgba(180, 140, 90, 0.22) !important;
        }

        
        .btn-close-white {
            filter: none;
        }
    </style>

</head>
<body class="d-flex flex-column min-vh-100">
<header class="sticky-top glass-navbar">
    <div class="container-fluid px-lg-5">
        <nav class="navbar navbar-expand-lg navbar-dark p-0">
            <div class="d-flex align-items-center w-100">
                <div class="d-flex align-items-center me-auto">
                    <i class="bi bi-cup-hot-fill me-2 navbar-brand m-0 p-0"></i>
                    <span class="brand-name navbar-brand m-0 ms-2" style="white-space: nowrap;">ИП Крылова И.Н. «Торговый представитель»</span>
                </div>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse justify-content-center" id="navbarContent">
                    <ul class="navbar-nav align-items-center">
                        <?php if (!isset($_SESSION['id'])): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'auth' ? 'active' : '' ?>" href="index.php?page=auth">Вход</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'catalog' ? 'active' : '' ?>" href="index.php?page=catalog"><i class="bi bi-grid-3x3-gap"></i> Каталог</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'cart' ? 'active' : '' ?>" href="index.php?page=cart"><i class="bi bi-cart3"></i> Заказ</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'history' ? 'active' : '' ?>" href="index.php?page=history"><i class="bi bi-clock-history"></i> Заказы</a>
                            </li>
                            <?php if (isset($_SESSION['id']) && $_SESSION['status'] == 100): ?>
                                <li class="nav-item">
                                    <a class="nav-link <?= $currentPage === 'admin' ? 'active' : '' ?>" href="index.php?page=admin"><i class="bi bi-shield-lock"></i> Панель</a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'clients' ? 'active' : '' ?>" href="index.php?page=clients"><i class="bi bi-people"></i> Клиенты</a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle <?= in_array($currentPage, ['ostatki', 'prais_list', 'analiz_prodazh'], true) ? 'active' : '' ?>"
                                   href="#"
                                   id="reportsDropdown"
                                   role="button"
                                   data-bs-toggle="dropdown"
                                   aria-expanded="false">
                                    <i class="bi bi-file-earmark-bar-graph"></i> Отчеты
                                </a>
                                <ul class="dropdown-menu dropdown-menu-dark glass-dropdown" aria-labelledby="reportsDropdown">
                                    <li>
                                        <a class="dropdown-item <?= $currentPage === 'ostatki' ? 'active' : '' ?>" href="index.php?page=ostatki">
                                            <i class="bi bi-box2-heart-fill me-2"></i> Остатки на складе
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item <?= $currentPage === 'prais_list' ? 'active' : '' ?>" href="index.php?page=prais_list">
                                            <i class="bi bi-cart-check me-2"></i> Прайс-лист товаров
                                        </a>
                                    </li>
                                    <?php if (isset($_SESSION['id']) && $_SESSION['status'] == 100): ?>

                                        <li>

                                            <a class="dropdown-item <?= $currentPage === 'analiz_prodazh' ? 'active' : '' ?>" href="index.php?page=analiz_prodazh">
                                                <i class="bi bi-cart-check me-2"></i> Анализ продаж за период
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                            <li class="nav-item">
                                <form method="POST" action="index.php" class="m-0">
                                    <input type="hidden" name="action" value="quit">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="nav-link text-danger border-0 bg-transparent" title="Выйти" aria-label="Выйти"><i class="bi bi-box-arrow-right"></i></button>
                                </form>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </div>
</header>

<main class="flex-grow-1">
    <?php
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
    }
    if (isset($message)): ?>
        <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 10050;">
            <div class="toast show border-0 shadow-lg rounded-4 bg-white" role="alert" aria-live="assertive" aria-atomic="true" style="backdrop-filter: blur(15px); border: 1px solid rgba(180,140,90,0.25)">
                <div class="toast-header bg-<?= $message['type'] ?> text-white border-0 rounded-top-4" style="color: #fff !important;">
                    <i class="bi <?= $message['type'] == 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
                    <strong class="me-auto">Уведомление</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body text-dark fw-medium">
                    <?= $message['text'] ?>
                </div>
            </div>
        </div>

        <script>
            setTimeout(function() {
                $('.toast').fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
        </script>
    <?php endif; ?>


    <?php require_once $pageFile; ?>
</main>

<footer class="py-5 position-relative">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <h3 class="h4 mb-8"><i class="bi bi-cup-hot-fill me-2"></i>Крылова И.Н. "Торговый представитель"</h3>
                <p class="opacity-75">Лучший чай и кофе собран здесь. Высшее качество.</p>
            </div>
            <div class="col-lg-4">
                <h4 class="h5 mb-4">Контакты</h4>
                <ul class="list-unstyled opacity-75">
                    <li class="mb-2"><i class="bi bi-geo-alt-fill me-2"></i> г. Невинномысск, ул. Павлова, 17</li>
                    <li class="mb-2"><i class="bi bi-telephone-fill me-2"></i> +7 (928) 333-45-67</li>
                    <li><i class="bi bi-envelope-fill me-2"></i> krylovain@mail.ru</li>
                </ul>
            </div>

        </div>
        <hr class="my-4 opacity-25">
        <div class="text-center opacity-75">
            <p class="mb-0">&copy; 2026 Торговый представитель. Все права защищены.</p>
        </div>
    </div>
</footer>

<script src="https:
<script src="https:
<script src="https:

<script src="js/script.js"></script>
<script>
    $('#phone').mask('+9 (999) 999-99-99');

    $(document).ready(function () {
        $('.quantity-input').on('change', function () {
            let input = $(this);
            let productId = input.data('product-id');
            let max = parseInt(input.attr('max'));
            let val = parseInt(input.val());

            if (val > max) {
                alert("Вы не можете заказать больше, чем есть на складе (" + max + " шт.)");
                input.val(max);
                val = max;
            }

            if (val < 1) {
                input.val(1);
                val = 1;
            }

            $.ajax({
                url: 'update_cart.php',
                method: 'POST',
                data: {
                    product_id: productId,
                    quantity: val
                },
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $('#total-' + productId).text(response.item_total + ' ₽');
                        $('#total-price').text(response.total_price + ' ₽');
                    }
                },
            });
        });
    });
</script>
</body>
</html>