<?php
    if (!defined('_thien')) {
        die('Truy cập không hợp lệ');
    }

    $error_msg = '';

    // Xử lý thêm, sửa, xóa

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action_type = $_POST['action_type'] ?? '';
        $id          = intval($_POST['id'] ?? 0);

        // Xử lý thêm
        if ($action_type === 'add') {
            $user_id  = intval($_POST['user_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if ($user_id <= 0 || $username === '' || $password === '') {
                $error_msg = 'Vui lòng chọn nhân viên, nhập tên đăng nhập và mật khẩu!';
            } elseif (strlen($password) < 6) {
                $error_msg = 'Mật khẩu phải có ít nhất 6 ký tự!';
            } else {
                $user_esc   = addslashes($username);
                $check_user = getRow("SELECT id FROM accounts WHERE username = '$user_esc'");
                $check_nv   = getRow("SELECT id FROM accounts WHERE user_id = $user_id");

                if ($check_user > 0) {
                    $error_msg = 'Tên đăng nhập này đã tồn tại trên hệ thống!';
                } elseif ($check_nv > 0) {
                    $error_msg = 'Nhân viên này đã được cấp tài khoản rồi!';
                } else {
                    insert('accounts', [
                        'user_id'  => $user_id,
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT)
                    ]);
                    header('Location: ' . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }

        // Xử lý SỬA TÀI KHOẢN
        if ($action_type === 'edit' && $id > 0) {
            $user_id  = intval($_POST['user_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if ($user_id <= 0 || $username === '') {
                $error_msg = 'Vui lòng chọn nhân viên và nhập tên đăng nhập!';
            } elseif ($password !== '' && strlen($password) < 6) {
                $error_msg = 'Mật khẩu mới phải có ít nhất 6 ký tự!';
            } else {
                $user_esc   = addslashes($username);
                $check_user = getRow("SELECT id FROM accounts WHERE username = '$user_esc' AND id <> $id");
                $check_nv   = getRow("SELECT id FROM accounts WHERE user_id = $user_id AND id <> $id");

                if ($check_user > 0) {
                    $error_msg = 'Tên đăng nhập này đã được sử dụng bởi tài khoản khác!';
                } elseif ($check_nv > 0) {
                    $error_msg = 'Nhân viên này đã có một tài khoản khác!';
                } else {
                    $data_update = [
                        'user_id'  => $user_id,
                        'username' => $username
                    ];

                    // Chỉ cập nhật mật khẩu nếu có nhập mật khẩu mới
                    if ($password !== '') {
                        $data_update['password'] = password_hash($password, PASSWORD_DEFAULT);
                    }

                    update('accounts', $data_update, "id = $id");
                    header('Location: ' . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }

        // Xử lý XÓA TÀI KHOẢN
        if ($action_type === 'delete' && $id > 0) {
            try {
                _delete('accounts', "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (PDOException $ex) {
                $error_msg = 'Không thể xóa tài khoản này!';
            }
        }
    }

    //Lấy dữ liệu, tìm kiếm và phân trang

    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $ds_users = getAll("SELECT u.id, u.ho_ten, u.vai_tro, a.id AS account_id 
                        FROM users u 
                        LEFT JOIN accounts a ON a.user_id = u.id 
                        ORDER BY u.id ASC");

    $keyword = trim($_GET['keyword'] ?? '');
    $vai_tro = $_GET['vai_tro'] ?? '';
    $where   = "WHERE 1 = 1";

    if ($keyword !== '') {
        $kw = addslashes($keyword);
        $where .= " AND (a.username LIKE '%$kw%' OR u.ho_ten LIKE '%$kw%')";
    }

    if ($vai_tro !== '' && in_array($vai_tro, ['nv', 'qtv'])) {
        $where .= " AND u.vai_tro = '$vai_tro'";
    }

    $limit      = 10;
    $total_rows = getRow("SELECT a.id 
                        FROM accounts a 
                        LEFT JOIN users u ON a.user_id = u.id 
                        $where");
    $total_page = max(1, ceil($total_rows / $limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    if ($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_accounts = getAll("SELECT a.id, a.user_id, a.username, u.ho_ten, u.vai_tro 
                        FROM accounts a
                        LEFT JOIN users u ON a.user_id = u.id
                        $where
                        ORDER BY a.id ASC
                        LIMIT $limit OFFSET $offset");

    // Lấy mã TKxxx tiếp theo từ AUTO_INCREMENT
    $info_row = getAll("SELECT AUTO_INCREMENT 
                        FROM INFORMATION_SCHEMA.TABLES 
                        WHERE TABLE_SCHEMA = DATABASE() 
                        AND TABLE_NAME = 'accounts'");

    $next_id = intval($info_row[0]['AUTO_INCREMENT'] ?? 0);
    if ($next_id <= 1) {
        $max_row = getAll("SELECT MAX(id) AS max_id FROM accounts");
        $next_id = intval($max_row[0]['max_id'] ?? 0) + 1;
    }
    $next_code = sprintf('TK%03d', $next_id);
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý tài khoản nhân viên</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Cấp tài khoản mới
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

            <!-- TÌM KIẾM & LỌC VAI TRÒ -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= _HOST_URL ?>/index.php">
                        <input type="hidden" name="module" value="employee">
                        <input type="hidden" name="action" value="employees-account">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên đăng nhập hoặc họ tên nhân viên..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <select name="vai_tro" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Tất cả vai trò --</option>
                                    <option value="qtv" <?= $vai_tro === 'qtv' ? 'selected' : '' ?>>Quản trị viên</option>
                                    <option value="nv" <?= $vai_tro === 'nv' ? 'selected' : '' ?>>Nhân viên</option>
                                </select>
                            </div>

                            <?php if ($keyword !== '' || $vai_tro !== ''): ?>
                                <div class="col-md-3">
                                    <a href="<?= _HOST_URL ?>/index.php?module=employee&action=employees-account" 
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
                    <h5 class="mb-0" id="cardTitle">Thông tin tài khoản</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa tài khoản này không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Mã TK</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nhân viên sở hữu <span class="text-danger">*</span></label>
                                <select name="user_id" id="card_user_id" class="form-select editable-field" required>
                                    <option value="">-- Chọn nhân viên --</option>
                                    <?php foreach ($ds_users as $u): ?>
                                        <option value="<?= $u['id'] ?>" data-has-acc="<?= !empty($u['account_id']) ? '1' : '0' ?>">
                                            <?= sprintf('NV%03d', $u['id']) ?> - <?= htmlspecialchars($u['ho_ten']) ?>
                                            <?= !empty($u['account_id']) ? ' (Đã có TK)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tên đăng nhập <span class="text-danger">*</span></label>
                                <input type="text" name="username" id="card_username" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold" id="lbl_password">Mật khẩu</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="card_password" class="form-control editable-field">
                                    <button class="btn btn-outline-secondary" type="button" id="btnTogglePass" onclick="togglePassword()">
                                        <i class="bi bi-eye" id="iconTogglePass"></i>
                                    </button>
                                </div>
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

            <!-- BẢNG DANH SÁCH TÀI KHOẢN -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="110">Mã TK</th>
                                <th>Tên đăng nhập</th>
                                <th>Chủ tài khoản</th>
                                <th class="text-center" width="150">Vai trò</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_accounts)): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Không có dữ liệu tài khoản phù hợp.</td></tr>
                            <?php else: foreach ($ds_accounts as $acc): 
                                $role_text  = ($acc['vai_tro'] === 'qtv') ? 'Quản trị viên' : 'Nhân viên';
                                $role_badge = ($acc['vai_tro'] === 'qtv') ? 'bg-primary' : 'bg-info text-dark';
                                $json_item  = htmlspecialchars(json_encode($acc), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('TK%03d', $acc['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($acc['username']) ?></td>
                                    <td>
                                        <?php if (!empty($acc['ho_ten'])): ?>
                                            <span class="text-secondary small"><?= sprintf('NV%03d', $acc['user_id']) ?></span> - 
                                            <?= htmlspecialchars($acc['ho_ten']) ?>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">Chưa gán nhân viên</span>
                                        <?php endif; ?>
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
                        Hiển thị <b><?= count($ds_accounts) ?></b> / <b><?= $total_rows ?></b> tài khoản (Trang <?= $page ?>/<?= $total_page ?>)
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

    function togglePassword() {
        const input = document.getElementById('card_password');
        const icon  = document.getElementById('iconTogglePass');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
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
        const selectUser = document.getElementById('card_user_id');
        const inputPass  = document.getElementById('card_password');
        const lblPass    = document.getElementById('lbl_password');
        const btnToggle  = document.getElementById('btnTogglePass');
        const fields     = document.querySelectorAll('.editable-field');

        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');

        // Reset trạng thái ẩn/hiện mật khẩu về mặc định
        inputPass.type = 'password';
        document.getElementById('iconTogglePass').className = 'bi bi-eye';

        if (mode === 'add') {
            document.getElementById('card_id').value         = '';
            document.getElementById('card_id_display').value = '<?= $next_code ?>';
            selectUser.value                                 = '';
            document.getElementById('card_username').value   = '';

            // Khóa chọn những nhân viên đã có tài khoản khi cấp mới
            Array.from(selectUser.options).forEach(opt => {
                opt.disabled = (opt.dataset.hasAcc === '1');
            });

            inputPass.value       = '';
            inputPass.required    = true;
            inputPass.placeholder = 'Nhập mật khẩu (>= 6 ký tự)...';
            lblPass.innerHTML     = 'Mật khẩu <span class="text-danger">*</span>';
            btnToggle.disabled    = false;

            title.innerHTML   = '<i class="bi bi-plus-circle me-1"></i> Cấp tài khoản nhân viên mới';
            card.className    = 'card border-success mb-4 shadow';
            header.className  = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value  = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Tạo tài khoản';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            // Mở khóa lại các option để hiển thị đúng chủ tài khoản hiện tại
            Array.from(selectUser.options).forEach(opt => {
                opt.disabled = (opt.dataset.hasAcc === '1' && opt.value != item.user_id);
            });

            document.getElementById('card_id').value         = item.id;
            document.getElementById('card_id_display').value = 'TK' + String(item.id).padStart(3, '0');
            selectUser.value                                 = item.user_id || '';
            document.getElementById('card_username').value   = item.username || '';

            inputPass.value    = '';
            inputPass.required = false;

            if (mode === 'view') {
                inputPass.placeholder = '•••••••• (Đã mã hóa)';
                lblPass.innerHTML     = 'Mật khẩu';
                btnToggle.disabled    = true;

                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết tài khoản nhân viên';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                inputPass.placeholder = 'Để trống nếu giữ nguyên mật khẩu cũ...';
                lblPass.innerHTML     = 'Mật khẩu mới';
                btnToggle.disabled    = false;

                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa tài khoản nhân viên';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                inputPass.placeholder = '••••••••';
                lblPass.innerHTML     = 'Mật khẩu';
                btnToggle.disabled    = true;

                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa tài khoản';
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