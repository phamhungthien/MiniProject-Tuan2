<?php
$currentRole = (string) (session()->get('role') ?? '');
$isAdmin     = in_array($currentRole, ['qtv', 'super_admin'], true);
$roleLabel   = match ($currentRole) {
    'super_admin' => 'Super Admin',
    'qtv'         => 'Quản trị viên',
    'nv'          => 'Nhân viên',
    default       => 'Chưa xác định',
};
?>
<!doctype html>
<html lang="vi">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title><?= esc($title ?? 'Quản Lý Thư Viện') ?></title>

    <!--begin::Theme Init-->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <!--end::Theme Init-->

    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <meta name="supported-color-schemes" content="light dark" />

    <!-- Đã sửa sang base_url() -->
    <link rel="preload" href="<?= base_url('assets/css/adminlte.css') ?>" as="style" />

    <!--begin::Fonts-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.1/index.css"
      crossorigin="anonymous"
      media="print"
      onload="this.media = 'all'"
    />
    <!--begin::OverlayScrollbars-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <!--begin::Bootstrap Icons-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <!--begin::AdminLTE CSS-->
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.css') ?>" />
  </head>
  <!--end::Head-->

  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
              </a>
            </li>
          </ul>

          <ul class="navbar-nav ms-auto">
            <!--begin::Color Mode Toggle-->
            <li class="nav-item dropdown">
              <a class="nav-link" href="#" id="bd-theme" aria-label="Toggle color scheme" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme" style="--bs-dropdown-min-width: 8rem">
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light" aria-pressed="false">
                    <i class="bi bi-sun-fill me-2"></i> Light <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false">
                    <i class="bi bi-moon-fill me-2"></i> Dark <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto" aria-pressed="true">
                    <i class="bi bi-circle-half me-2"></i> Auto <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
              </ul>
            </li>
            <!--end::Color Mode Toggle-->

            <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <span class="d-none d-xl-inline"><?= esc(session()->get('fullname') ?? 'Người dùng') ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <li class="user-header text-bg-primary">
                  <p>
                    <?= esc(session()->get('fullname') ?? 'Người dùng') ?>
                    <small><?= esc($roleLabel) ?> — Hệ thống Quản lý Thư viện</small>
                  </p>
                </li>
                <li class="user-footer">
                  <a href="<?= base_url('profile') ?>" class="btn btn-outline-secondary">Hồ sơ</a>
                  <form method="POST" action="<?= base_url('logout') ?>" class="d-inline float-end">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger">Đăng xuất</button>
                  </form>
                </li>
              </ul>
            </li>
            <!--end::User Menu Dropdown-->
          </ul>
        </div>
      </nav>
      <!--end::Header-->

      <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
          <a href="<?= base_url('/') ?>" class="brand-link">
            <span class="brand-text fw-light">Quản Lý Thư Viện</span>
          </a>
        </div>

        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" id="navigation">
              <li class="nav-item">
                <a href="<?= base_url('books') ?>" class="nav-link <?= url_is('books*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-book"></i>
                  <p>Sách</p>
                </a>
              </li>

            <?php if ($isAdmin): ?>
              <li class="nav-item">
                <a href="<?= base_url('categories') ?>" class="nav-link <?= url_is('categories*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-tags"></i>
                  <p>Thể loại sách</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="<?= base_url('publishers') ?>" class="nav-link <?= url_is('publishers*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-building"></i>
                  <p>Nhà xuất bản</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="<?= base_url('employees') ?>" class="nav-link <?= url_is('employees*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Thông tin nhân viên</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="<?= base_url('accounts') ?>" class="nav-link <?= url_is('accounts*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-shield-lock"></i>
                  <p>Tài khoản nhân viên</p>
                </a>
              </li>
            <?php endif; ?>

              <li class="nav-item">
                <a href="<?= base_url('borrows') ?>" class="nav-link <?= url_is('borrows*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-journal-arrow-up"></i>
                  <p>Phiếu mượn</p>
                </a>
              </li>

              <li class="nav-item">
                <a href="<?= base_url('returns') ?>" class="nav-link <?= url_is('returns*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-journal-check"></i>
                  <p>Phiếu trả</p>
                </a>
              </li>
              
              <li class="nav-item">
                <a href="<?= base_url('overdue') ?>" class="nav-link <?= url_is('overdue*') ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-exclamation-octagon"></i>
                  <p>Quá hạn &amp; Phạt</p>
                </a>
              </li>
              
            </ul>
          </nav>
        </div>
      </aside>
      <!--end::Sidebar-->

      <!--begin::App Main-->
      <main class="app-main">
        <?= $this->renderSection('content') ?>
      </main>
      <!--end::App Main-->

      <!--begin::Footer-->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">Hệ thống Quản lý Thư viện</div>
        <strong>Copyright &copy; 2026 Quản Lý Thư Viện.</strong> All rights reserved.
      </footer>
      <!--end::Footer-->
    </div>

    <!--begin::Script-->
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <!-- Đã sửa sang base_url() -->
    <script src="<?= base_url('assets/js/adminlte.js') ?>"></script>

    <script>
      const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
      const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
      };
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
        const isMobile = window.innerWidth <= 992;
        if (sidebarWrapper && globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined && !isMobile) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: Default.scrollbarTheme,
              autoHide: Default.scrollbarAutoHide,
              clickScroll: Default.scrollbarClickScroll,
            },
          });
        }
      });
    </script>
  </body>
</html>
