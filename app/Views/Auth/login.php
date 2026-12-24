<?php
$form_errors  = session()->getFlashdata('form_errors') ?? [];
$old_username = (string) (session()->getFlashdata('old_username') ?? '');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= esc($title ?? 'Đăng nhập') ?> - Quản Lý Thư Viện</title>

    <script>
        (() => {
            'use strict';
            const root = document.documentElement;
            let stored = null;
            try { stored = localStorage.getItem('lte-theme'); } catch {}
            const resolved = (stored === 'dark' || stored === 'light')
                ? stored
                : (globalThis.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            root.setAttribute('data-bs-theme', resolved);
            root.style.colorScheme = resolved;
        })();
    </script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.1/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.css') ?>" />
</head>
<body class="login-page bg-body-secondary">
    <div class="login-box">
        <div class="card card-outline card-primary shadow">
            <div class="card-header text-center">
                <span class="h4 mb-0 fw-semibold">
                    <i class="bi bi-book-half text-primary me-1"></i> Quản Lý Thư Viện
                </span>
            </div>
            <div class="card-body login-card-body">
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger fade show d-flex align-items-center justify-content-between py-2 px-3 small">
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                        <button type="button" class="btn-close p-0 ms-2 flex-shrink-0" data-bs-dismiss="alert" aria-label="Đóng"></button>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success fade show d-flex align-items-center justify-content-between py-2 px-3 small">
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                        <button type="button" class="btn-close p-0 ms-2 flex-shrink-0" data-bs-dismiss="alert" aria-label="Đóng"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= base_url('login') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="username">Tên đăng nhập</label>
                        <div class="input-group has-validation">
                            <input type="text"
                                   id="username"
                                   name="username"
                                   value="<?= esc($old_username) ?>"
                                   class="form-control <?= !empty($form_errors['username']) ? 'is-invalid' : '' ?>"
                                   placeholder="Nhập tên đăng nhập"
                                   autocomplete="username"
                                   autofocus>
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <?php if (!empty($form_errors['username'])): ?>
                                <div class="invalid-feedback"><?= esc($form_errors['username']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="password">Mật khẩu</label>
                        <div class="input-group">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control <?= !empty($form_errors['password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Nhập mật khẩu"
                                   autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="Hiện / ẩn mật khẩu">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                            <?php if (!empty($form_errors['password'])): ?>
                                <div class="invalid-feedback"><?= esc($form_errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script>
        const btnToggle = document.getElementById('togglePassword');
        const pwdInput  = document.getElementById('password');
        const iconEl    = document.getElementById('togglePasswordIcon');
        if (btnToggle && pwdInput && iconEl) {
            btnToggle.addEventListener('click', () => {
                const isPwd = pwdInput.type === 'password';
                pwdInput.type = isPwd ? 'text' : 'password';
                iconEl.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        }
    </script>
</body>
</html>