<?php
if (isset($_SESSION['id']) && $_SESSION['status'] == 100) {
    $clients = $db->dbs->query("SELECT id, fio_predst, client_name FROM clients WHERE status = 'Активный' ORDER BY fio_predst")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $clientsq = $db->dbs->prepare("SELECT id, fio_predst, client_name FROM clients WHERE status = 'Активный' and id_user = :id_user ORDER BY fio_predst");
    $clientsq->execute([':id_user' => $_SESSION['id']]);
    $clients = $clientsq->fetchAll();

}

$products = $db->dbs->query("SELECT p.*, t.name_type, t.category
                             FROM products p
                             JOIN product_types t ON p.id_type = t.id
                             WHERE p.status = 'Продажа' and p.hranitsya > 0
                             ORDER BY t.category, t.name_type, p.name")->fetchAll(PDO::FETCH_ASSOC);


$categories = [];
foreach ($products as $item) {
    $catName = !empty($item['category']) ? $item['category'] : 'Разное';
    $categories[$catName][] = $item;
}
?>

<div class="container-fluid py-4 h-100" style="min-height: 100vh;">
    <div class="row">
        <div class="col-lg-8">
            <!-- Каталог (оставлен без изменений) -->
            <div class="glass-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="text-white m-0 fw-bold">
                        <i class="bi bi-shop text-caramel me-2"></i>Каталог товаров
                    </h4>
                    <input type="text" id="prodSearch" class="form-control w-50 rounded-pill"
                           placeholder="Поиск по бренду или названию...">
                </div>

                <div class="catalog-scroll pe-2">
                    <div class="accordion custom-accordion" id="categoryAccordion">
                        <?php
                        $catIndex = 0;
                        foreach ($categories as $catName => $itemsList):
                            $catIndex++;
                            $collapseId = "collapseCat_" . $catIndex;
                            ?>
                            <div class="accordion-item category-group mb-3">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= $collapseId ?>"
                                            aria-expanded="false">
                                        <i class="bi bi-folder2-open text-caramel me-2"></i>
                                        <span><?= htmlspecialchars($catName) ?></span>
                                        <span class="badge bg-secondary bg-opacity-25 text-white ms-2 small"
                                              style="font-size: 0.8rem;"><?= count($itemsList) ?> шт.</span>
                                    </button>
                                </h2>
                                <div id="<?= $collapseId ?>" class="accordion-collapse collapse category-collapse"
                                     data-bs-parent="#categoryAccordion">
                                    <div class="accordion-body p-2 d-flex flex-column gap-2">

                                        <?php foreach ($itemsList as $item):
                                            $chars = json_decode($item['characteristics'], true) ?? [];
                                            $extraProps = [];
                                            foreach ($chars as $key => $val) {
                                                if ($key !== 'Вес' && $key !== 'Упаковка' && !empty($val)) {
                                                    $extraProps[] = htmlspecialchars($key . ': ' . $val);
                                                }
                                            }

                                            $maxStock = (int)($item['hranitsya'] ?? 0);
                                            ?>

                                            <div class="product-item list-row-item d-flex align-items-center py-3 px-3 cursor-pointer"
                                                 data-name="<?= htmlspecialchars(mb_strtolower(trim((string)($item['brand'] ?? '') . ' ' . (string)($item['name'] ?? '')), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                                                 data-product-id="<?= (int)$item['id'] ?>"
                                                 data-brand="<?= htmlspecialchars((string)($item['brand'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                 data-product-name="<?= htmlspecialchars((string)($item['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                 data-weight="<?= htmlspecialchars((string)($item['weight'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                 data-price="<?= htmlspecialchars(number_format((float)$item['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>"
                                                 data-max-stock="<?= $maxStock ?>"
                                                 role="button"
                                                 tabindex="0"
                                                 aria-label="Добавить товар в заказ">
                                                <!-- Весь блок товара без изменений -->
                                                <div class="row-img-container d-flex align-items-center justify-content-center me-3">
                                                    <?php
                                                    $productPhoto = trim((string)($item['photo'] ?? ''));
                                                    if ($productPhoto === '') {
                                                        $productPhoto = 'classes/images/no-product-photo.png';
                                                    }
                                                    ?>
                                                    <img src="<?= htmlspecialchars($productPhoto, ENT_QUOTES, 'UTF-8') ?>"
                                                         alt="<?= htmlspecialchars(trim(($item['brand'] ?? '') . ' ' . ($item['name'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                                                         loading="lazy"
                                                         onerror="this.onerror=null; this.src='classes/images/no-product-photo.png';">
                                                </div>

                                                <div class="flex-grow-1 min-w-0 me-3" style="flex: 2.5;">
                                                    <div class="text-white fw-bold text-truncate mb-1"
                                                         style="font-size: 1rem;">
                                                        <?= htmlspecialchars($item['brand'] . ' ' . $item['name']) ?>
                                                    </div>
                                                    <div class="mb-1">
                                                        <span class="badge bg-dark bg-opacity-50 text-light py-1 px-2"
                                                              style="font-size: 0.75rem;">
                                                            <?= htmlspecialchars($item['name_type']) ?>
                                                        </span>
                                                    </div>
                                                    <?php if (!empty($extraProps)): ?>
                                                        <div class="extra-properties-column d-flex flex-column gap-0">
                                                            <?php foreach ($extraProps as $prop): ?>
                                                                <span class="prop-item"><i
                                                                            class="bi bi-dot text-caramel"></i><?= $prop ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="text-white-50 px-2 text-truncate d-none d-md-block"
                                                     style="flex: 1; font-size: 0.88rem;">
                                                    <div class="mb-1"><i
                                                                class="bi bi-egg text-caramel me-1"></i><?= htmlspecialchars($item['weight']) ?>
                                                        гр.
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.78rem;"><i
                                                                class="bi bi-box text-muted me-1"></i><?= htmlspecialchars($item['packaging']) ?>
                                                    </div>
                                                </div>

                                                <div class="text-end ps-2 style-stock-price" style="min-width: 145px;">
                                                    <div class="small text-white-50 mb-1">Остаток: <span
                                                                class="text-white fw-bold"><?= $item['hranitsya'] ?? 0 ?> шт.</span>
                                                    </div>
                                                    <div class="text-caramel fw-bold" style="font-size: 1.15rem;">
                                                        <?= number_format($item['price'], 2, ',', ' ') ?> ₽
                                                    </div>
                                                    <span class="add-order-hint"><i class="bi bi-plus-circle me-1"></i>Добавить</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="productSearchEmpty" class="catalog-search-empty d-none">
                        <i class="bi bi-search"></i>
                        <div class="fw-bold mt-2">Товары не найдены</div>
                        <div class="small text-muted">Измените запрос поиска.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="glass-card p-4 h-100 d-flex flex-column">
                <h4 class="text-white mb-4 fw-bold">
                    <i class="bi bi-cart3 text-caramel me-2"></i>Оформление
                </h4>
                <form id="orderForm" method="POST">
                    <input type="hidden" name="action" value="addOrder">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-4">
                        <label class="form-label text-white-50 small">Торговая точка (Клиент)</label>
                        <select class="form-select rounded-pill" name="client_id" required>
                            <option value="">-- Выберите клиента --</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= htmlspecialchars($c['client_name']) ?>(<?= htmlspecialchars($c['fio_predst']) ?>
                                    )
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="orderComment" class="form-label text-white-50 small mb-0">
                                Комментарий к заказу
                            </label>
                            <span id="orderCommentCounter" class="small text-muted">0 / 1000</span>
                        </div>
                        <textarea id="orderComment"
                                  name="comment"
                                  class="form-control order-comment"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Например: доставить до 12:00, предварительно позвонить…"></textarea>
                        <div class="form-text text-muted small">
                            Необязательно. Комментарий будет сохранён вместе с заказом.
                        </div>
                    </div>

                    <div class="cart-container mb-4 flex-grow-1">
                        <h6 class="text-white border-bottom border-secondary border-opacity-25 pb-2 mb-3">Состав
                            заказа</h6>
                        <div id="cartItems" class="cart-items-scroll pe-2">
                            <p class="text-white-50 text-center my-4">Корзина пуста</p>
                        </div>
                    </div>

                    <!-- Скрытые поля, куда JS будет класть товары -->
                    <div id="hiddenFields"></div>

                    <div class="border-top border-secondary border-opacity-25 pt-3 mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-white fs-5">Итого:</span>
                            <span class="text-caramel fw-bold fs-4"><span id="cartTotal">0.00</span> ₽</span>
                        </div>
                        <button type="submit" id="submitOrderBtn" class="btn btn-premium w-100 py-3 rounded-pill fs-5"
                                disabled>
                            <i class="bi bi-check2-circle me-2"></i>Оформить заказ
                        </button>
                    </div>
                </form>
            </div>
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

    .text-caramel {
        color: #B8860B !important;
    }

    
    .btn-premium {
        background: linear-gradient(45deg, #B8860B, #C99A20) !important;
        border: none !important;
        color: #FFFFFF !important;
        border-radius: 12px !important;
        font-weight: 600;
        transition: 0.3s;
    }

    .btn-premium:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(184, 134, 11, 0.30);
        color: #FFFFFF !important;
    }

    
    .form-control,
    .form-select {
        background: #F7F3EE !important;
        border: 1px solid rgba(140, 100, 60, 0.28) !important;
        color: #2C2422 !important;
        border-radius: 10px !important;
    }

    .form-control::placeholder {
        color: #9B8880;
    }

    .order-comment {
        min-height: 92px;
        resize: vertical;
        border-radius: 14px !important;
        line-height: 1.45;
    }

    .form-control:focus,
    .form-select:focus {
        box-shadow: 0 0 0 0.25rem rgba(184, 134, 11, 0.18) !important;
        border-color: #B8860B !important;
        background: #FFFFFF !important;
        color: #2C2422 !important;
    }

    
    .custom-accordion .accordion-item {
        background: rgba(247, 243, 238, 0.80) !important;
        border: 1px solid rgba(180, 140, 90, 0.20) !important;
        border-radius: 12px !important;
        overflow: hidden;
        color: #2C2422;
    }

    .custom-accordion .accordion-button {
        background: transparent !important;
        color: #2C2422 !important;
        font-weight: bold;
        box-shadow: none !important;
        padding: 1.1rem 1.25rem;
    }

    .custom-accordion .accordion-button:not(.collapsed) {
        border-bottom: 1px solid rgba(180, 140, 90, 0.20);
        color: #B8860B !important;
    }

    .custom-accordion .accordion-button::after {
        filter: invert(0); 
    }

    .custom-accordion .accordion-body {
        background: rgba(247, 243, 238, 0.50);
        color: #2C2422;
    }

    
    .list-row-item {
        background: rgba(255, 255, 255, 0.75);
        border: 1px solid rgba(180, 140, 90, 0.15);
        border-radius: 12px;
        transition: all 0.2s ease-in-out;
        color: #2C2422;
    }

    .list-row-item:hover {
        background: #FFFFFF;
        border-color: #B8860B !important;
        transform: scale(1.005) translateX(3px);
        box-shadow: 0 4px 15px rgba(80, 50, 20, 0.10);
    }

    .cursor-pointer {
        cursor: pointer;
    }

    
    .row-img-container {
        width: 170px;
        height: 170px;
        background: rgba(240, 235, 227, 0.60);
        border: 1px solid rgba(180, 140, 90, 0.18);
        border-radius: 10px;
        overflow: hidden;
        flex-shrink: 0;
    }

    .row-img-container img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    
    .extra-properties-column {
        margin-top: 4px;
    }

    .extra-properties-column .prop-item {
        font-size: 0.78rem;
        color: #9B8880;
        line-height: 1.2;
        display: inline-flex;
        align-items: center;
    }

    .extra-properties-column .prop-item i {
        font-size: 1rem;
        margin-right: 2px;
        margin-left: -4px;
    }

    
    .catalog-scroll {
        max-height: calc(100vh - 200px);
        overflow-y: auto;
    }

    .cart-items-scroll {
        max-height: calc(100vh - 420px);
        overflow-y: auto;
    }

    .catalog-scroll::-webkit-scrollbar,
    .cart-items-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .catalog-scroll::-webkit-scrollbar-track,
    .cart-items-scroll::-webkit-scrollbar-track {
        background: #F0EBE3;
        border-radius: 10px;
    }

    .catalog-scroll::-webkit-scrollbar-thumb,
    .cart-items-scroll::-webkit-scrollbar-thumb {
        background: #C4A882;
        border-radius: 10px;
    }

    .cart-qty-input::-webkit-outer-spin-button,
    .cart-qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    
    .text-white {
        color: #2C2422 !important;
    }

    .text-white-50 {
        color: #9B8880 !important;
    }

    h6.text-white {
        color: #2C2422 !important;
    }

    .border-white {
        border-color: rgba(180, 140, 90, 0.25) !important;
    }

    .border-secondary {
        border-color: rgba(140, 100, 60, 0.25) !important;
    }

    .add-order-hint {
        display: inline-flex;
        align-items: center;
        margin-top: 7px;
        color: #8B6508;
        font-size: .78rem;
        font-weight: 700;
        opacity: .78;
    }

    .list-row-item:hover .add-order-hint {
        opacity: 1;
    }

    .catalog-search-empty {
        min-height: 260px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #6B5A4E;
        text-align: center;
    }

    .catalog-search-empty > i {
        font-size: 2.4rem;
        color: #B8860B;
    }

    .cart-line {
        background: rgba(247, 243, 238, .82);
        border: 1px solid rgba(180, 140, 90, .22);
        box-shadow: 0 3px 12px rgba(80, 50, 20, .05);
    }

    .qty-stepper {
        display: grid;
        grid-template-columns: 36px 48px 36px;
        align-items: stretch;
        border: 1px solid rgba(140, 100, 60, .28);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 3px 10px rgba(80, 50, 20, .08);
    }

    .qty-step-btn {
        border: 0;
        background: #F3EDE5;
        color: #6B5A4E;
        font-weight: 700;
        transition: .18s ease;
    }

    .qty-step-btn:hover {
        background: #E8DDD0;
        color: #2C2422;
    }

    .qty-step-btn-plus {
        background: linear-gradient(135deg, #B8860B, #C99A20);
        color: #fff;
    }

    .qty-step-btn-plus:hover {
        background: linear-gradient(135deg, #9F7308, #B8860B);
        color: #fff;
    }

    .qty-step-btn:focus-visible {
        outline: 3px solid rgba(184, 134, 11, .25);
        outline-offset: -3px;
    }

    .qty-stepper .cart-qty-input {
        width: 48px;
        min-width: 0;
        border: 0 !important;
        border-left: 1px solid rgba(140, 100, 60, .2) !important;
        border-right: 1px solid rgba(140, 100, 60, .2) !important;
        border-radius: 0 !important;
        background: #fff !important;
        color: #2C2422 !important;
        text-align: center;
        font-weight: 700;
        padding: 6px 2px;
        box-shadow: none !important;
    }

    #submitOrderBtn:disabled {
        opacity: .48;
        transform: none;
        box-shadow: none;
        cursor: not-allowed;
    }
</style>

<script>
    
    document.getElementById('prodSearch').addEventListener('input', function () {
        const text = this.value.toLocaleLowerCase('ru-RU').trim();
        const items = document.querySelectorAll('.product-item');
        let visibleCount = 0;

        items.forEach(item => {
            const matches = (item.dataset.name || '').toLocaleLowerCase('ru-RU').includes(text);
            item.classList.toggle('d-none', !matches);
            item.classList.toggle('d-flex', matches);
            if (matches) visibleCount++;
        });

        document.querySelectorAll('.category-group').forEach(group => {
            const collapse = group.querySelector('.category-collapse');
            const hasVisibleItems = group.querySelectorAll('.product-item:not(.d-none)').length > 0;
            group.classList.toggle('d-none', text.length > 0 && !hasVisibleItems);
            const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapse, {toggle: false});
            if (text.length > 0 && hasVisibleItems) bsCollapse.show();
            if (text.length > 0 && !hasVisibleItems) bsCollapse.hide();
        });

        document.getElementById('productSearchEmpty').classList.toggle('d-none', visibleCount > 0);
    });

    let cart = {};
    const productCatalog = document.getElementById('categoryAccordion');

    function addProductElementToCart(productElement) {
        const id = Number.parseInt(productElement.dataset.productId || '', 10);
        const brand = productElement.dataset.brand || '';
        const name = productElement.dataset.productName || '';
        const weight = productElement.dataset.weight || '';
        const price = Number.parseFloat(productElement.dataset.price || '');
        const maxStock = Number.parseInt(productElement.dataset.maxStock || '', 10);

        if (!Number.isInteger(id) || id <= 0 || !Number.isFinite(price) ||
            !Number.isInteger(maxStock) || maxStock <= 0) {
            console.error('Некорректные данные товара:', productElement.dataset);
            alert('Не удалось добавить товар. Обновите страницу и повторите попытку.');
            return;
        }

        addToCart(id, brand, name, weight, price, maxStock);
    }

    if (productCatalog) {
        productCatalog.addEventListener('click', function (event) {
            const productElement = event.target.closest('.product-item');
            if (!productElement || !productCatalog.contains(productElement)) {
                return;
            }

            addProductElementToCart(productElement);
        });

        productCatalog.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            const productElement = event.target.closest('.product-item');
            if (!productElement || !productCatalog.contains(productElement)) {
                return;
            }

            event.preventDefault();
            addProductElementToCart(productElement);
        });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>'"]/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
        })[char]);
    }

    
    function addToCart(id, brand, name, weight, price, maxStock) {
        if (cart[id]) {
            if (cart[id].qty >= maxStock) {
                alert(`Нельзя добавить больше! На складе доступно всего: ${maxStock} шт.`);
                return;
            }
            cart[id].qty++;
        } else {
            cart[id] = {
                brand: brand,
                name: name,
                weight: weight,
                price: parseFloat(price),
                qty: 1,
                maxStock: parseInt(maxStock)
            };
        }
        updateCartUI();
    }

    
    function changeQuantity(id, delta) {
        if (cart[id]) {
            let newQty = cart[id].qty + delta;
            if (newQty <= 0) {
                delete cart[id];
            } else if (newQty > cart[id].maxStock) {
                alert(`Превышен доступный остаток! На складе всего: ${cart[id].maxStock} шт.`);
                cart[id].qty = cart[id].maxStock;
            } else {
                cart[id].qty = newQty;
            }
            updateCartUI();
        }
    }

    
    function setQuantity(id, inputElement) {
        let val = parseInt(inputElement.value);
        if (isNaN(val) || val <= 0) {
            delete cart[id];
        } else if (val > cart[id].maxStock) {
            alert(`Введенное количество превышает остаток на складе! Будет установлено максимальное значение: ${cart[id].maxStock} шт.`);
            cart[id].qty = cart[id].maxStock;
        } else {
            cart[id].qty = val;
        }
        updateCartUI();
    }

    function removeFromCart(id) {
        delete cart[id];
        updateCartUI();
    }

    function updateCartUI() {
        let container = document.getElementById('cartItems');
        let totalSpan = document.getElementById('cartTotal');
        let hiddenContainer = document.getElementById('hiddenFields');

        container.innerHTML = '';
        hiddenContainer.innerHTML = ''; 
        let total = 0;
        let count = 0;

        for (let id in cart) {
            let item = cart[id];
            total += item.price * item.qty;
            count++;

            let weightHtml = (item.weight && item.weight !== '—') ? `<div class="text-white-50 small mb-1">${escapeHtml(item.weight)} г</div>` : '';

            const safeTitle = `${escapeHtml(item.brand)} ${escapeHtml(item.name)}`.trim();
            container.innerHTML += `
                <div class="cart-line d-flex justify-content-between align-items-center mb-3 p-3 rounded">
                    <div class="me-3" style="flex: 1; min-width: 0;">
                        <div class="fw-bold text-white text-truncate" title="${safeTitle}" style="font-size: 0.95rem;">${safeTitle}</div>
                        ${weightHtml}
                        <div class="text-caramel fw-bold mt-1">${item.price.toFixed(2)} ₽</div>
                    </div>

                    <div class="d-flex flex-column align-items-end gap-2">
                        <div class="qty-stepper" role="group" aria-label="Количество товара">
                            <button class="qty-step-btn" type="button" onclick="changeQuantity(${id}, -1)" title="Уменьшить количество" aria-label="Уменьшить количество">
                                <i class="bi bi-dash-lg"></i>
                            </button>
                            <input type="number" class="cart-qty-input"
                                   value="${item.qty}" min="1" max="${item.maxStock}"
                                   aria-label="Количество"
                                   onchange="setQuantity(${id}, this)">
                            <button class="qty-step-btn qty-step-btn-plus" type="button" onclick="changeQuantity(${id}, 1)" title="Увеличить количество" aria-label="Увеличить количество">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                        <button class="btn btn-sm btn-link text-danger p-0 text-decoration-none" style="font-size: 0.8rem;" type="button" onclick="removeFromCart(${id})">
                            <i class="bi bi-trash me-1"></i>Удалить
                        </button>
                    </div>
                </div>
            `;

            
            hiddenContainer.innerHTML += `
                <input type="hidden" name="items[${id}][product_id]" value="${id}">
                <input type="hidden" name="items[${id}][qty]" value="${item.qty}">
                <input type="hidden" name="items[${id}][price]" value="${item.price}">
            `;
        }

        if (count === 0) {
            container.innerHTML = '<p class="text-white-50 text-center my-4">Корзина пуста</p>';
        }

        totalSpan.innerText = total.toFixed(2);
        document.getElementById('submitOrderBtn').disabled = count === 0;
    }

    const orderComment = document.getElementById('orderComment');
    const orderCommentCounter = document.getElementById('orderCommentCounter');

    function updateOrderCommentCounter() {
        if (!orderComment || !orderCommentCounter) {
            return;
        }

        orderCommentCounter.textContent = `${orderComment.value.length} / 1000`;
    }

    orderComment?.addEventListener('input', updateOrderCommentCounter);
    updateOrderCommentCounter();

    
    document.getElementById('orderForm').addEventListener('submit', function (e) {
        if (Object.keys(cart).length === 0) {
            e.preventDefault();
            alert("Корзина пуста!");
        }
    });
</script>