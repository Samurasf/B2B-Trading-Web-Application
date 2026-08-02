<?php

if (!isset($_SESSION['id'])) {
    header('Location: /index.php?page=auth');
    exit();
}

$categories = $db->dbs->query("SELECT DISTINCT category FROM product_types WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$brands = $db->dbs->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' AND status = 'Продажа' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);
$types = $db->dbs->query("SELECT * FROM product_types ORDER BY category, name_type")->fetchAll();
?>


<div class="main-catalog-layout">
    <div class="container-fluid py-4">
        <div class="row">
            <aside class="col-lg-3 px-4">
                <div class="glass-card p-4 sticky-top"
                     style="top: 20px; background: rgba(255,255,255,0.85); border-radius: 15px; border: 1px solid rgba(180,140,90,0.20);">
                    <h5 class="text-caramel mb-4 fw-bold">ФИЛЬТРАЦИЯ</h5>

                    <form id="filterForm">
                        <div class="mb-3">
                            <label class="small text-muted fw-bold mb-2">ПОИСК</label>
                            <input type="text" name="search"
                                   class="form-control filter-input bg-white text-dark border-muted-warm"
                                   placeholder="Название, бренд, тип..." aria-label="Поиск по каталогу">
                        </div>
                        <div class="mb-3">
                            <label class="small text-muted fw-bold mb-2">КАТЕГОРИЯ</label>
                            <select name="category" id="categorySelect"
                                    class="form-select filter-input shadow-sm bg-white text-dark border-muted-warm">
                                <option value="">Все категории</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars(trim($cat)) ?>"><?= htmlspecialchars(trim($cat)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="small text-muted fw-bold mb-2">Тип товара</label>
                            <select name="type" id="typeSelect"
                                    class="form-select filter-input bg-white text-dark border-muted-warm">
                                <option value="">Все типы</option>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?= $t['id'] ?>"
                                            data-cat="<?= htmlspecialchars(trim($t['category'])) ?>"><?= htmlspecialchars($t['name_type']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="small text-muted fw-bold mb-2">БРЕНД</label>
                            <div class="brand-scroll" style="max-height: 200px; overflow-y: auto;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input filter-input" type="radio" name="brand" value=""
                                           id="b_all" checked>
                                    <label class="form-check-label small text-white-50" for="b_all">Все бренды</label>
                                </div>
                                <?php foreach ($brands as $b): ?>
                                    <?php $slug = md5($b); ?>
                                    <div class="form-check mb-1">
                                        <input class="form-check-input filter-input" type="radio" name="brand"
                                               value="<?= htmlspecialchars($b, ENT_QUOTES, 'UTF-8') ?>"
                                               id="b_<?= $slug ?>">
                                        <label class="form-check-label small text-white-50"
                                               for="b_<?= $slug ?>"><?= htmlspecialchars($b, ENT_QUOTES, 'UTF-8') ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-sm w-100 mt-3">
                            Сбросить всё
                        </button>
                    </form>
                </div>
            </aside>

            <main class="col-lg-9">
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4" id="productsContainer" aria-live="polite"
                     aria-busy="false">
                    <?php include 'get_filters.php'; ?>
                </div>
            </main>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterForm = document.getElementById('filterForm');
        const container = document.getElementById('productsContainer');
        const categorySelect = document.getElementById('categorySelect');
        const typeSelect = document.getElementById('typeSelect');


        const allTypeOptions = Array.from(typeSelect.options);

        filterForm.addEventListener('submit', e => e.preventDefault());


        function sendRequest() {
            container.style.opacity = '0.45';
            container.setAttribute('aria-busy', 'true');
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData).toString();

            fetch('get_filters.php?' + params)
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`Ошибка сервера: ${res.status}`);
                    }
                    return res.text();
                })
                .then(html => {
                    container.innerHTML = html;
                })
                .catch(err => {

                    container.innerHTML = `
                    <div class="col-12 text-center text-danger py-5">
                        <h5 class="fw-bold">⚠️ Не удалось загрузить товары</h5>
                        <p class="small text-muted-50">${err.message}. Проверьте соединение или обратитесь к администратору.</p>
                    </div>`;
                })
                .finally(() => {
                    container.style.opacity = '1';
                    container.setAttribute('aria-busy', 'false');
                });
        }


        filterForm.addEventListener('change', (e) => {
            if (e.target.classList.contains('filter-input')) sendRequest();
        });

        filterForm.querySelector('input[name="search"]').addEventListener('input', debounce(() => {
            sendRequest();
        }, 500));


        function updateTypeOptions() {
            const selectedCat = categorySelect.value;
            typeSelect.innerHTML = '';

            allTypeOptions.forEach(option => {
                if (!selectedCat || option.value === "" || option.getAttribute('data-cat') === selectedCat) {
                    typeSelect.appendChild(option.cloneNode(true));
                }
            });
            typeSelect.value = "";
        }

        categorySelect.addEventListener('change', updateTypeOptions);


        function resetCatalogFilters() {
            filterForm.reset();
            updateTypeOptions();
            sendRequest();
        }

        document.getElementById('resetFilters').addEventListener('click', resetCatalogFilters);
        container.addEventListener('click', (event) => {
            if (event.target.closest('[data-reset-catalog]')) {
                resetCatalogFilters();
            }
        });

        function debounce(f, t) {
            let timer;
            return (...args) => {
                clearTimeout(timer);
                timer = setTimeout(() => f.apply(this, args), t);
            };
        }
    });
</script>
<style>

    .main-catalog-layout {
        min-height: 100vh;
        margin-top: -24px;
        padding-top: 24px;
    }

    .main-catalog-layout .container-fluid {
        background: transparent !important;
    }


    .glass-card {
        background: rgba(255, 255, 255, 0.88) !important;
        backdrop-filter: blur(15px);
        border: 1px solid rgba(180, 140, 90, 0.22) !important;
        border-radius: 20px !important;
        box-shadow: 0 8px 32px rgba(80, 50, 20, 0.10);
        color: #2C2422;
    }


    .filter-input,
    .filter-input.form-control,
    .filter-input.form-select {
        background: #F7F3EE !important;
        border: 1px solid rgba(140, 100, 60, 0.25) !important;
        color: #2C2422 !important;
        border-radius: 8px !important;
    }

    .filter-input::placeholder {
        color: #9B8880 !important;
    }

    .filter-input:focus {
        border-color: #B8860B !important;
        box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.15) !important;
        background: #FFFFFF !important;
        color: #2C2422 !important;
    }


    .filter-input.bg-dark {
        background: #F7F3EE !important;
        color: #2C2422 !important;
    }


    .small.text-muted.fw-bold {
        color: #8C6D50 !important;
    }


    .brand-scroll .form-check {
        min-height: 1.5rem;
        padding-left: 1.5rem;
    }

    .brand-scroll .form-check-input {
        cursor: pointer;
        margin-top: 0.2rem;
        border-color: #CBBDAA;
        background-color: #FFF;
        box-shadow: none;
    }

    .brand-scroll .form-check-label.small.text-white-50 {
        color: #6B5A4E !important;
        cursor: pointer;
    }

    .brand-scroll .form-check-input:checked {
        background-color: #2C2422 !important;
        border-color: #2C2422 !important;
    }

    .brand-scroll .form-check-input:focus {
        border-color: #2C2422 !important;
        box-shadow: 0 0 0 0.15rem rgba(44, 36, 34, 0.12) !important;
    }


    #resetFilters {
        border-color: rgba(140, 100, 60, 0.40) !important;
        color: #6B5A4E !important;
    }

    #resetFilters:hover {
        background: rgba(184, 134, 11, 0.10) !important;
        border-color: #B8860B !important;
        color: #B8860B !important;
    }


    .product-card-premium {
        background: rgba(255, 255, 255, 0.92) !important;
        backdrop-filter: blur(5px);
        border: 1px solid rgba(180, 140, 90, 0.18) !important;
        border-radius: 22px !important;
        transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
        color: #2C2422;
    }

    .product-card-premium:hover {
        transform: translateY(-8px);
        background: #FFFFFF !important;
        border-color: #B8860B !important;
        box-shadow: 0 15px 45px rgba(80, 50, 20, 0.18);
    }


    .text-caramel {
        color: #B8860B !important;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-size: 0.75rem;
    }


    .brand-scroll::-webkit-scrollbar {
        width: 4px;
    }

    .brand-scroll::-webkit-scrollbar-track {
        background: #F0EBE3;
        border-radius: 10px;
    }

    .brand-scroll::-webkit-scrollbar-thumb {
        background: #C4A882;
        border-radius: 10px;
    }


    .product-card-premium {
        background: #FFFFFF !important;
        border: 1px solid rgba(180, 140, 90, 0.20) !important;
        box-shadow: 0 4px 18px rgba(80, 50, 20, 0.09);
        border-radius: 22px !important;
        transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
        color: #2C2422;
    }

    .product-card-premium:hover {
        transform: translateY(-8px);
        border-color: #B8860B !important;
        box-shadow: 0 15px 40px rgba(80, 50, 20, 0.18) !important;
    }


    .pf-badge-category {
        background: #B8860B;
        color: #FFFFFF;
        font-size: 0.68rem;
        letter-spacing: 0.5px;
        border: none;
        padding: 4px 8px;
        border-radius: 6px;
    }


    .pf-badge-type {
        background: #F0EBE3;
        color: #6B5A4E;
        font-size: 0.65rem;
        border: 1px solid rgba(140, 100, 60, 0.28);
        padding: 3px 8px;
        border-radius: 6px;
    }


    .pf-img-wrapper {
        height: 220px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #F7F3EE;
        border-radius: 18px 18px 0 0;
        padding: 16px;
        overflow: hidden;
    }

    .pf-img {
        max-height: 100%;
        object-fit: contain;

        filter: drop-shadow(0 6px 12px rgba(80, 50, 20, 0.15));
        transition: transform 0.3s ease;
    }

    .product-card-premium:hover .pf-img {
        transform: scale(1.04);
    }


    .pf-brand {
        display: block;
        color: #B8860B;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-bottom: 4px;
    }


    .pf-title {
        color: #2C2422;
        font-weight: 700;
        font-size: 1rem;
        min-height: 2.4em;
        line-height: 1.2;
        margin-bottom: 12px;

    }


    .pf-specs {
        background: #F7F3EE;
        border: 1px solid rgba(180, 140, 90, 0.18);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
    }


    .pf-spec-label {
        color: #8C6D50;
        font-size: 0.8rem;
        font-weight: 600;
    }


    .pf-spec-value {
        color: #2C2422;
        font-size: 0.8rem;
        font-weight: 600;
        text-align: right;
    }


    .pf-price-row {
        border-top: 1px solid rgba(180, 140, 90, 0.20);
    }


    .pf-price {
        font-size: 1.6rem;
        font-weight: 700;
        color: #2C2422;
    }


    .catalog-empty-state {
        min-height: 340px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 48px 24px;
        background: rgba(255, 255, 255, .9);
        border: 1px dashed rgba(140, 100, 60, .35);
        border-radius: 22px;
        color: #2C2422;
    }

    .catalog-empty-state h4 {
        margin: 18px 0 8px;
    }

    .catalog-empty-state p {
        color: #7A685C;
        max-width: 520px;
    }

    .catalog-empty-icon, .catalog-empty-state > i {
        width: 72px;
        height: 72px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: rgba(184, 134, 11, .12);
        color: #B8860B;
        font-size: 2rem;
    }

    .catalog-empty-state-error .catalog-empty-icon,
    .catalog-empty-state-error > i {
        color: #b02a37;
        background: rgba(176, 42, 55, .1);
    }

    .pf-img-placeholder {
        font-size: 3rem;
        color: #C4A882;
    }
</style>