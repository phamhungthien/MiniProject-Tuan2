<?php
    if(!defined('_thien')){
        die('Truy vấn không hợp lệ');
    }
?>

<!--begin::Sidebar-->
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <!--begin::Sidebar Brand-->
    <div class="sidebar-brand">
        <a href="<?php echo _HOST_URL; ?>/index.php" class="brand-link">
            <span class="brand-text fw-light">Quản Lý Thư Viện</span>
        </a>
    </div>
    <!--end::Sidebar Brand-->

    <!--begin::Sidebar Wrapper-->
    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Main navigation">
            <!--begin::Sidebar Menu-->
            <ul
                class="nav sidebar-menu flex-column"
                data-lte-toggle="treeview"
                data-accordion="false"
                id="navigation"
            >
                <li class="nav-header">CHỨC NĂNG CHÍNH</li>

                <!-- Thêm class menu-open nếu muốn mục này mặc định mở sẵn -->
                <li class="nav-item menu-open">
                    <a href="#" class="nav-link ">
                        <i class="nav-icon bi bi-book"></i>
                        <p>
                            Quản lý sách
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </p>
                    </a>
                    <!-- Danh sách 3 chức năng con -->
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="<?php echo _HOST_URL; ?>/index.php?module=book&action=books" class="nav-link active">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Sách</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo _HOST_URL; ?>/index.php?module=book&action=nxb" class="nav-link">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Thể loại sách</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo _HOST_URL; ?>/index.php?module=book&action=books-category" class="nav-link">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Nhà xuất bản</p>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a href="#" class="nav-link ">
                        <i class="nav-icon bi bi-book"></i>
                        <p>
                            Quản lý Nhân Viên
                            <i class="nav-arrow bi bi-chevron-right"></i>
                        </p>
                    </a>

                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="<?php echo _HOST_URL; ?>/index.php?module=employee&action=employees" class="nav-link active">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Thông tin nhân viên</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo _HOST_URL; ?>/index.php?module=employee&action=employees-account" class="nav-link">
                                <i class="nav-icon bi bi-circle"></i>
                                <p>Tài khoản nhân viên</p>
                            </a>
                        </li>
                    </ul>

                </li>

                <li class="nav-item">
                    <a href="<?php echo _HOST_URL; ?>/index.php?module=borrowing-slip&action=borrow-books" class="nav-link">
                        <i class="nav-icon bi bi-journal-arrow-up"></i>
                        <p>Phiếu mượn</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?php echo _HOST_URL; ?>/index.php?module=return-book&action=return-books" class="nav-link">
                        <i class="nav-icon bi bi-journal-check"></i>
                        <p>Phiếu trả</p>
                    </a>
                </li>
            </ul>
            <!--end::Sidebar Menu-->
        </nav>
    </div>
    <!--end::Sidebar Wrapper-->
</aside>
<!--end::Sidebar-->