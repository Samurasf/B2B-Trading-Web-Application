<div class="container d-flex align-items-center justify-content-center flex-grow-1 py-5">
    <div class="auth-card-premium">
        <form method="POST" action="">
            <input type="hidden" name="action" value="auth">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="text-center mb-5">
                <i class="bi bi-shield-lock-fill" style="font-size: 3rem; color: var(--caramel-drip);"></i>
                <h2 class="mt-3 display-6" style="font-family: 'Playfair Display', serif; color: var(--text-primary);">Вход в систему</h2>
                <p class="text-muted small">Панель управления торгового представителя</p>
                <div class="divider-center" style="width: 100px;"></div>
            </div>

            <div class="mb-4">
                <label class="auth-label">Логин</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0"><i class="bi bi-person text-coffee"></i></span>
                    <input type="text" name="login" class="form-control auth-input" placeholder="Введите логин" required>
                </div>
            </div>

            <div class="mb-5">
                <label class="auth-label">Пароль</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0"><i class="bi bi-key text-coffee"></i></span>
                    <input type="password" name="password" class="form-control auth-input" placeholder="Введите пароль" required>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-gold btn-lg">
                    Авторизоваться
                </button>
            </div>
        </form>
    </div>
</div>