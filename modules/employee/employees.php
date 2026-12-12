<?php
    if(!defined('_thien')){
        die('Truy cập không hợp lệ');
    }

    $error_msg = '';

    // Xử lý thêm, sửa xóa

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action_type = $_POST['action_type'] ?? '';
        $id          = intval($_POST['id'] ?? 0);

        // Xử lý thêm
        if ($action_type === 'add') {
            $ho_ten        = trim($_POST['ho_ten'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
            $vai_tro       = $_POST['vai_tro'] ?? 'nv';

            if ($ho_ten === '' || $so_dien_thoai === '') {
                $error_msg = 'Họ tên và số điện thoại nhân viên không được để trống!';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Định dạng email không hợp lệ!';
            } else {
                $email_esc   = addslashes($email);
                $check_email = ($email !== '') ? getRow("SELECT id FROM users WHERE email = '$email_esc'") : 0;

                if ($check_email > 0) {
                    $error_msg = 'Email này đã tồn tại trên hệ thống!';
                } else {
                    insert('users', [
                        'ho_ten'        => $ho_ten,
                        'email'         => ($email !== '') ? $email : null,
                        'so_dien_thoai' => ($so_dien_thoai !== '') ? $so_dien_thoai : null,
                        'vai_tro'       => in_array($vai_tro, ['nv', 'qtv']) ? $vai_tro : 'nv'
                    ]);
                    header('Location: ' . $_SERVER['REQUEST_URI']);
                    exit;
                } 
                
            } 
        }

        // Xử lý sửa
        if ($action_type === 'edit' && $id > 0) {
            $ho_ten        = trim($_POST['ho_ten'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
            $vai_tro       = $_POST['vai_tro'] ?? 'nv';

            if ($ho_ten === '') {
                $error_msg = 'Họ tên nhân viên không được để trống!';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Định dạng email không hợp lệ!';
            } else {
                $email_esc   = addslashes($email);
                $check_email = ($email !== '') ? getRow("SELECT id FROM users WHERE email = '$email_esc' AND id <> $id") : 0;

                if ($check_email > 0) {
                    $error_msg = 'Email này đã được sử dụng bởi nhân viên khác!';
                } else {
                    update('users', [
                        'ho_ten'        => $ho_ten,
                        'email'         => ($email !== '') ? $email : null,
                        'so_dien_thoai' => ($so_dien_thoai !== '') ? $so_dien_thoai : null,
                        'vai_tro'       => in_array($vai_tro, ['nv', 'qtv']) ? $vai_tro : 'nv'
                    ], "id = $id");
                    header('Location: ' . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }
        // Xử lý xóa
        if ($action_type === 'delete' && $id > 0) {
            try {
                _delete('users', "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (PDOException $ex) {
                $error_msg = 'Không thể xóa nhân viên này vì đang liên kết với tài khoản hoặc phiếu mượn!';
            }
        }
    }

    // Lấy dữ liệu, tìm kiếm và phân trang
    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $keyword    = trim($_GET['keyword'] ?? '');
    $vai_tro = $_GET['vai_tro'] ?? '';
    $where      = "WHERE 1 = 1";

    if ($keyword !== '') {
        $kw = addslashes($keyword);
        // Đổi nv. thành u. cho khớp với "FROM users u"
        $where .= " AND (u.ho_ten LIKE '%$kw%' OR u.so_dien_thoai LIKE '%$kw%' OR u.email LIKE '%$kw%')";
    }

    if ($vai_tro !== '' && in_array($vai_tro, ['nv', 'qtv'])) {
        $where .= " AND u.vai_tro = '$vai_tro'";
    }

    $limit      = 10;
    $total_rows = getRow("SELECT u.id FROM users u $where");
    $total_page = max(1, ceil($total_rows / $limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    if ($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_nhan_vien = getAll("SELECT u.* 
                            FROM users u 
                            $where 
                            ORDER BY u.id ASC 
                            LIMIT $limit OFFSET $offset");

    // Lấy mã NVxxx tiếp theo từ AUTO_INCREMENT
    $info_row = getAll("SELECT AUTO_INCREMENT 
                    FROM INFORMATION_SCHEMA.TABLES 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'users'");

    $next_id = intval($info_row[0]['AUTO_INCREMENT'] ?? 0);
    if ($next_id <= 1) {
        $max_row = getAll("SELECT MAX(id) AS max_id FROM users");
        $next_id = intval($max_row[0]['max_id'] ?? 0) + 1;
    }
    $next_code = sprintf('NV%03d', $next_id);
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý thông tin nhân viên</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Thêm nhân viên mới
            </button>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- TÌM KIẾM & LỌC TRẠNG THÁI -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= _HOST_URL ?>/index.php">
                        <input type="hidden" name="module" value="employee">
                        <input type="hidden" name="action" value="employees">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập họ tên, SĐT hoặc email nhân viên..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <select name="vai_tro" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Tất cả trạng thái --</option>
                                    <option value="qtv" <?= $vai_tro === 'qtv' ? 'selected' : '' ?>>Quản trị viên</option>
                                    <option value="nv" <?= $vai_tro === 'nv' ? 'selected' : '' ?>>Nhân viên</option>
                                </select>
                            </div>

                            <?php if ($keyword !== '' || $vai_tro !== ''): ?>
                                <div class="col-md-3">
                                    <a href="<?= _HOST_URL ?>/index.php?module=employee&action=employees" 
                                       class="btn btn-outline-danger" title="Đặt lại">
                                        <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- CARD THÊM / XEM CHI TIẾT / SỬA / XÁC NHẬN XÓA (MẶC ĐỊNH ẨN) -->
            <div class="card border-primary mb-4 d-none" id="itemActionCard">
                <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                    <h5 class="mb-0" id="cardTitle">Thông tin nhân viên</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa hồ sơ nhân viên này không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <!-- Hàng 1 -->
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Mã NV</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                <input type="text" name="ho_ten" id="card_ho_ten" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" id="card_email" class="form-control editable-field" placeholder="example@library.vn">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Số điện thoại</label>
                                <input type="text" name="so_dien_thoai" id="card_so_dien_thoai" class="form-control editable-field" placeholder="09...">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Vai trò</label>
                                <select name="vai_tro" id="card_vai_tro" class="form-select editable-field">
                                    <option value="nv">Nhân viên</option>
                                    <option value="qtv">Quản trị viên</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="btnSaveCard">
                                <i class="bi bi-save"></i> Lưu thay đổi
                            </button>

                            <button type="submit" class="btn btn-danger d-none" id="btnDeleteCard">
                                <i class="bi bi-trash"></i> Xác nhận xóa
                            </button>

                            <button type="button" class="btn btn-secondary" onclick="closeItemCard()">
                                Hủy / Đóng
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- BẢNG DANH SÁCH NHÂN VIÊN -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="110">Mã NV</th>
                                <th>Họ và tên</th>
                                <th>Email</th>
                                <th class="text-center" width="140">Số điện thoại</th>
                                <th class="text-center" width="150">Vai trò</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_nhan_vien)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu nhân viên phù hợp.</td></tr>
                            <?php else: foreach ($ds_nhan_vien as $nv): 
                                $role_text  = ($nv['vai_tro'] === 'qtv') ? 'Quản trị viên' : 'Nhân viên';
                                $role_badge = ($nv['vai_tro'] === 'qtv') ? 'bg-primary' : 'bg-info text-dark';
                                $json_item  = htmlspecialchars(json_encode($nv), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('NV%03d', $nv['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($nv['ho_ten']) ?></td>
                                    <td>
                                        <?= !empty($nv['email']) 
                                            ? htmlspecialchars($nv['email']) 
                                            : '<span class="text-muted fst-italic">Chưa cập nhật</span>' ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <?= !empty($nv['so_dien_thoai']) 
                                            ? htmlspecialchars($nv['so_dien_thoai']) 
                                            : '<span class="text-muted fst-italic">-</span>' ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?= $role_badge ?>"><?= $role_text ?></span>
                                    </td>
                                    <td class="text-center text-nowrap" style="width: 140px;">
                                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                    onclick='openItemCard("view", <?= $json_item ?>)'>
                                                <i class="bi bi-eye"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                    onclick='openItemCard("edit", <?= $json_item ?>)'>
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-danger" title="Xóa"
                                                    onclick='openItemCard("delete", <?= $json_item ?>)'>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- THANH PHÂN TRANG -->
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Hiển thị <b><?= count($ds_nhan_vien) ?></b> / <b><?= $total_rows ?></b> nhân viên (Trang <?= $page ?>/<?= $total_page ?>)
                    </div>
                    <?php if ($total_page >= 1): $query_params = $_GET; ?>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <?php $query_params['page'] = $page - 1; ?>
                                <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                                <?php $query_params['page'] = $page + 1; ?>
                                <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    function setTableDimmed(isDimmed) {
        const tableCard = document.getElementById('itemTableCard');
        if (!tableCard) return;

        if (isDimmed) {
            tableCard.style.setProperty('opacity', '0.25', 'important');
            tableCard.style.setProperty('filter', 'blur(2px)', 'important');
            tableCard.style.setProperty('pointer-events', 'none', 'important');
        } else {
            tableCard.style.removeProperty('opacity');
            tableCard.style.removeProperty('filter');
            tableCard.style.removeProperty('pointer-events');
        }
    }

    function openItemCard(mode, item = null) {
        const card       = document.getElementById('itemActionCard');
        const header     = document.getElementById('cardHeader');
        const title      = document.getElementById('cardTitle');
        const btnSave    = document.getElementById('btnSaveCard');
        const btnDelete  = document.getElementById('btnDeleteCard');
        const warnBox    = document.getElementById('deleteWarningBox');
        const actionType = document.getElementById('card_action_type');
        const fields     = document.querySelectorAll('.editable-field');

        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');

        if (mode === 'add') {
            document.getElementById('card_id').value            = '';
            document.getElementById('card_id_display').value    = '<?= $next_code ?>';
            document.getElementById('card_ho_ten').value        = '';
            document.getElementById('card_email').value         = '';
            document.getElementById('card_so_dien_thoai').value = '';
            document.getElementById('card_vai_tro').value       = 'nv';

            title.innerHTML   = '<i class="bi bi-plus-circle me-1"></i> Thêm nhân viên mới';
            card.className    = 'card border-success mb-4 shadow';
            header.className  = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value  = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm nhân viên';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            document.getElementById('card_id').value            = item.id;
            document.getElementById('card_id_display').value    = 'NV' + String(item.id).padStart(3, '0');
            document.getElementById('card_ho_ten').value        = item.ho_ten || '';
            document.getElementById('card_email').value         = item.email || '';
            document.getElementById('card_so_dien_thoai').value = item.so_dien_thoai || '';
            document.getElementById('card_vai_tro').value       = (item.vai_tro || 'nv').trim();

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết thông tin nhân viên';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thông tin nhân viên';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa nhân viên';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                actionType.value = 'delete';
                fields.forEach(el => el.disabled = true);

                warnBox.classList.remove('d-none');
                btnDelete.classList.remove('d-none');
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeItemCard() {
        document.getElementById('itemActionCard').classList.add('d-none');
        setTableDimmed(false);
    }
</script>

<?php require_once './template/layout/footer.php'; ?>