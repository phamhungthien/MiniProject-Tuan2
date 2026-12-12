<?php
    if (!defined('_thien')) {
        die('Truy cập không hợp lệ');
    }

    $error_msg = '';
    // Xử lý Thêm, sửa , xóa
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action_type = $_POST['action_type'] ?? '';
        $id          = intval($_POST['id'] ?? 0);

        // Xử lý THÊM MỚI
        if ($action_type === 'add') {
            $ten_the_loai = trim($_POST['ten_the_loai'] ?? '');

            if ($ten_the_loai === '') {
                $error_msg = 'Tên thể loại sách không được để trống!';
            } else {
                insert('the_loai_sach', [
                    'ten_the_loai' => $ten_the_loai
                ]);
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        // Xử lý sửa
        if ($action_type === 'edit' && $id > 0) {
            $ten_the_loai = trim($_POST['ten_the_loai'] ?? '');

            if ($ten_the_loai === '') {
                $error_msg = 'Tên thể loại sách không được để trống!';
            } else {
                update('the_loai_sach', [
                    'ten_the_loai' => $ten_the_loai
                ], "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        // Xử lý Xóa
        if ($action_type === 'delete' && $id > 0) {
            try {
                _delete('the_loai_sach', "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (PDOException $ex) {
                $error_msg = 'Không thể xóa thể loại này vì đang có sách thuộc thể loại này!';
            }
        }

    }

    //Lấy dữ liệu
    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $keyword = trim($_GET['keyword'] ?? '');
    $where   = "WHERE 1 = 1";

    if ($keyword !== '') {
        $kw = addslashes($keyword);
        $where .= " AND tl.ten_the_loai LIKE '%$kw%'";
    }

    $limit      = 10;
    $total_rows = getRow("SELECT tl.id FROM the_loai_sach tl $where");
    $total_page = max(1, ceil($total_rows / $limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    if ($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_the_loai = getAll("SELECT tl.*, COUNT(s.id) AS so_dau_sach
                        FROM the_loai_sach tl
                        LEFT JOIN sach s ON s.the_loai_id = tl.id
                        $where
                        GROUP BY tl.id
                        ORDER BY tl.id ASC
                        LIMIT $limit OFFSET $offset");

    // Lấy mã TLxxx tiếp theo từ AUTO_INCREMENT
    $info_row = getAll("SELECT AUTO_INCREMENT 
                        FROM INFORMATION_SCHEMA.TABLES 
                        WHERE TABLE_SCHEMA = DATABASE() 
                        AND TABLE_NAME = 'the_loai_sach'");

    $next_id = intval($info_row[0]['AUTO_INCREMENT'] ?? 0);
    if ($next_id <= 1) {
        $max_row = getAll("SELECT MAX(id) AS max_id FROM the_loai_sach");
        $next_id = intval($max_row[0]['max_id'] ?? 0) + 1;
    }
    $next_code = sprintf('TL%03d', $next_id);

    ?>

    <main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý thể loại sách</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Thêm thể loại mới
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
                        <input type="hidden" name="action" value="books-category">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-7">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên thể loại sách..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>
                            <?php if ($keyword !== ''): ?>
                                <div class="col-md-5">
                                    <a href="<?= _HOST_URL ?>/index.php?module=book&action=books-category" 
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
                    <h5 class="mb-0" id="cardTitle">Thông tin thể loại</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa thể loại này không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Mã thể loại</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-6" id="col_ten_the_loai">
                                <label class="form-label fw-semibold">Tên thể loại sách <span class="text-danger">*</span></label>
                                <input type="text" name="ten_the_loai" id="card_ten_the_loai" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-3" id="col_so_dau_sach">
                                <label class="form-label fw-semibold">Số đầu sách hiện có</label>
                                <input type="text" class="form-control" id="card_so_dau_sach" disabled>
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

            <!-- BẢNG DANH SÁCH THỂ LOẠI -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="110">Mã TL</th>
                                <th>Tên thể loại sách</th>
                                <th class="text-center" width="160">Số đầu sách</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_the_loai)): ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Không có dữ liệu thể loại phù hợp.</td></tr>
                            <?php else: foreach ($ds_the_loai as $tl): 
                                $json_item = htmlspecialchars(json_encode($tl), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('TL%03d', $tl['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($tl['ten_the_loai']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= $tl['so_dau_sach'] ?> đầu sách</span>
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
                        Hiển thị <b><?= count($ds_the_loai) ?></b> / <b><?= $total_rows ?></b> thể loại (Trang <?= $page ?>/<?= $total_page ?>)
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
        const card          = document.getElementById('itemActionCard');
        const header        = document.getElementById('cardHeader');
        const title         = document.getElementById('cardTitle');
        const btnSave       = document.getElementById('btnSaveCard');
        const btnDelete     = document.getElementById('btnDeleteCard');
        const warnBox       = document.getElementById('deleteWarningBox');
        const actionType    = document.getElementById('card_action_type');
        const colTenTheLoai = document.getElementById('col_ten_the_loai');
        const colSoDauSach  = document.getElementById('col_so_dau_sach');
        const fields        = document.querySelectorAll('.editable-field');

        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');

        if (mode === 'add') {
            colSoDauSach.classList.add('d-none');
            colTenTheLoai.className = 'col-md-9';

            document.getElementById('card_id').value           = '';
            document.getElementById('card_id_display').value   = '<?= $next_code ?>';
            document.getElementById('card_ten_the_loai').value = '';

            title.innerHTML   = '<i class="bi bi-plus-circle me-1"></i> Thêm thể loại sách mới';
            card.className    = 'card border-success mb-4 shadow';
            header.className  = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value  = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm thể loại';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            colSoDauSach.classList.remove('d-none');
            colTenTheLoai.className = 'col-md-6';

            document.getElementById('card_id').value           = item.id;
            document.getElementById('card_id_display').value   = 'TL' + String(item.id).padStart(3, '0');
            document.getElementById('card_ten_the_loai').value = item.ten_the_loai;
            document.getElementById('card_so_dau_sach').value  = (item.so_dau_sach ?? 0) + ' đầu sách';

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết thể loại sách';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thể loại sách';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa thể loại sách';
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