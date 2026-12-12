<?php
    if (!defined('_thien')) {
        die('Truy cập không hợp lệ');
    }
    $error_msg = '';
    // Xử lý sửa xóa
   

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action_type = $_POST['action_type'] ?? '';
        $id          = intval($_POST['id'] ?? 0);

        // Xử lý THÊM MỚI
        if ($action_type === 'add') {
            $ten_nxb = trim($_POST['ten_nxb'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
            $dia_chi       = trim($_POST['dia_chi'] ?? '');

            if ($ten_nxb === '' ) {
                $error_msg = 'Tên nhà xuất bản không được để trống!';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Định dạng email không hợp lệ!';
            } else {
                insert('nxb', [
                    'ten_nxb'       => $ten_nxb,
                    'email'         => ($email !== '') ? $email : null,
                    'so_dien_thoai' => ($so_dien_thoai !== '') ? $so_dien_thoai : null,
                    'dia_chi'       => ($dia_chi !== '') ? $dia_chi : null
                ]);
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        // Xử lý CẬP NHẬT (Sửa)
        if ($action_type === 'edit' && $id > 0) {
            $ten_nxb       = trim($_POST['ten_nxb'] ?? '');
            $email         = trim($_POST['email'] ?? '');
            $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
            $dia_chi       = trim($_POST['dia_chi'] ?? '');

            if ($ten_nxb === '') {
                $error_msg = 'Tên nhà xuất bản không được để trống!';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Định dạng email không hợp lệ!';
            } else {
                update('nxb', [
                    'ten_nxb'       => $ten_nxb,
                    'email'         => ($email !== '') ? $email : null,
                    'so_dien_thoai' => ($so_dien_thoai !== '') ? $so_dien_thoai : null,
                    'dia_chi'       => ($dia_chi !== '') ? $dia_chi : null
                ], "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        // Xử lý XÓA
        if ($action_type === 'delete' && $id > 0) {
            try {
                _delete('nxb', "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (PDOException $ex) {
                $error_msg = 'Không thể xóa nhà xuất bản này vì đang có sách thuộc NXB này!';
            }
        }
    }

    // Lấy dữ liệu
    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $keyword = trim($_GET['keyword'] ?? '');
    $where   = "WHERE 1 = 1";

    if ($keyword !== '') {
        $kw = addslashes($keyword);
        $where .= " AND n.ten_nxb LIKE '%$kw%'";
    }

    $limit      = 10;
    $total_rows = getRow("SELECT n.id FROM nxb n $where");
    $total_page = max(1, ceil($total_rows / $limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    if ($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_nxb = getAll("SELECT n.*, COUNT(s.id) AS so_dau_sach
                  FROM nxb n
                  LEFT JOIN sach s ON s.nxb_id = n.id
                  $where
                  GROUP BY n.id
                  ORDER BY n.id ASC
                  LIMIT $limit OFFSET $offset");
    
    $info_row = getAll("SELECT AUTO_INCREMENT 
                    FROM INFORMATION_SCHEMA.TABLES 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'nxb'");

    
    $next_id = intval($info_row[0]['AUTO_INCREMENT'] ?? 0);
    if ($next_id <= 1) {
        $max_row = getAll("SELECT MAX(id) AS max_id FROM nxb");
        $next_id = intval($max_row[0]['max_id'] ?? 0) + 1;
    }
    $next_code = sprintf('NXB%03d', $next_id);
?>

    <main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý nhà xuất bản</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Thêm NXB mới
            </button>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <?php if ($error_msg !== ''): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- TÌM KIẾM -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= _HOST_URL ?>/index.php">
                        <input type="hidden" name="module" value="book">
                        <input type="hidden" name="action" value="nxb">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-7">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên nhà xuất bản..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>
                            <?php if ($keyword !== ''): ?>
                                <div class="col-md-5">
                                    <a href="<?= _HOST_URL ?>/index.php?module=book&action=nxb " 
                                       class="btn btn-outline-danger" title="Đặt lại">
                                        <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- CARD THÊM / XEM / SỬA / XÁC NHẬN XÓA (MẶC ĐỊNH ẨN) -->
            <div class="card border-primary mb-4 d-none" id="itemActionCard">
                <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                    <h5 class="mb-0" id="cardTitle">Thông tin nhà xuất bản</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa nhà xuất bản này không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Mã NXB</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tên nhà xuất bản <span class="text-danger">*</span></label>
                                <input type="text" name="ten_nxb" id="card_ten_nxb" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Số đầu sách hiện có</label>
                                <input type="text" class="form-control" id="card_so_dau_sach" disabled>
                            </div>

                            <!-- Hàng 2: Email - Số điện thoại - Địa chỉ -->
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" id="card_email" class="form-control editable-field" placeholder="example@nxb.com.vn">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Số điện thoại</label>
                                <input type="text" name="so_dien_thoai" id="card_so_dien_thoai" class="form-control editable-field" placeholder="024...">
                            </div>

                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Địa chỉ</label>
                                <input type="text" name="dia_chi" id="card_dia_chi" class="form-control editable-field" placeholder="Nhập địa chỉ nhà xuất bản...">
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

            <!-- BẢNG DANH SÁCH NXB -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="110">Mã NXB</th>
                                <th>Tên nhà xuất bản</th>
                                <th>Email</th>
                                <th class="text-center" width="140">Số điện thoại</th>
                                <th class="text-center" width="140">Số đầu sách</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_nxb)): ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Không có dữ liệu nhà xuất bản phù hợp.</td></tr>
                            <?php else: foreach ($ds_nxb as $item): 
                                $json_item = htmlspecialchars(json_encode($item), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('NXB%03d', $item['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($item['ten_nxb']) ?></td>
                                    <td>
                                        <?= !empty($item['email']) 
                                            ? htmlspecialchars($item['email']) 
                                            : '<span class="text-muted fst-italic">Chưa cập nhật</span>' ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <?= !empty($item['so_dien_thoai']) 
                                            ? htmlspecialchars($item['so_dien_thoai']) 
                                            : '<span class="text-muted fst-italic">-</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= $item['so_dau_sach'] ?> đầu sách</span>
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
                        Hiển thị <b><?= count($ds_nxb) ?></b> / <b><?= $total_rows ?></b> nhà xuất bản (Trang <?= $page ?>/<?= $total_page ?>)
                    </div>
                    <?php if ($total_page >= 1): $query_params = $_GET; ?>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <!-- Nút Trang trước -->
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <?php $query_params['page'] = $page - 1; ?>
                                <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>"><i class="bi bi-chevron-left"></i></a>
                            </li>

                            <!-- Danh sách số trang -->
                            <?php for ($i = 1; $i <= $total_page; $i++): 
                                $query_params['page'] = $i;
                            ?>
                                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <!-- Nút Trang sau -->
                            <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                                <?php $query_params['page'] = $page + 1; ?>
                                <a class="page-link" href="<?= _HOST_URL ?>/index.php?<?= http_build_query($query_params) ?>"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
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
            document.getElementById('card_ten_nxb').value       = '';
            document.getElementById('card_so_dau_sach').value   = '0 đầu sách';
            document.getElementById('card_email').value         = '';
            document.getElementById('card_so_dien_thoai').value = '';
            document.getElementById('card_dia_chi').value       = '';

            title.innerHTML   = '<i class="bi bi-plus-circle me-1"></i> Thêm nhà xuất bản mới';
            card.className    = 'card border-success mb-4 shadow';
            header.className  = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value  = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm NXB';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            document.getElementById('card_id').value            = item.id;
            document.getElementById('card_id_display').value    = 'NXB' + String(item.id).padStart(3, '0');
            document.getElementById('card_ten_nxb').value       = item.ten_nxb;
            document.getElementById('card_so_dau_sach').value   = (item.so_dau_sach ?? 0) + ' đầu sách';
            document.getElementById('card_email').value         = item.email || '';
            document.getElementById('card_so_dien_thoai').value = item.so_dien_thoai || '';
            document.getElementById('card_dia_chi').value       = item.dia_chi || '';

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết nhà xuất bản';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa nhà xuất bản';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa nhà xuất bản';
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
