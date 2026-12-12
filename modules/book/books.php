<?php
    if(!defined('_thien')){
        die('Truy cập không hợp lệ');
    }
    // Xử lý sửa & xóa qua _post ngay trên trang này

    $error_msg ='';

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $action_type = $_POST['action_type'] ?? '';
        $id = intval($_POST['id'] ?? 0);

        // Xử lý THÊM MỚI
        if ($action_type === 'add') {
            $ten_sach    = trim($_POST['ten_sach'] ?? '');
            $tac_gia     = trim($_POST['tac_gia'] ?? '');
            $the_loai_id = intval($_POST['the_loai_id'] ?? 0);
            $nxb_id      = intval($_POST['nxb_id'] ?? 0);
            $so_luong    = intval($_POST['so_luong'] ?? 0);
            $trang_thai  = $_POST['trang_thai'] ?? 'Sẵn sàng';

            if ($ten_sach === '' || $tac_gia === '') {
                $error_msg = 'Tên sách và tác giả không được để trống';
            } elseif ($so_luong < 0) {
                $error_msg = 'Số lượng không được nhỏ hơn 0';
            } else {
                if ($trang_thai !== 'Sách hỏng') {
                    $trang_thai = ($so_luong <= 0) ? 'Tạm hết' : 'Sẵn sàng';
                }

                insert('sach', [
                    'ten_sach'    => $ten_sach,
                    'tac_gia'     => $tac_gia,
                    'the_loai_id' => $the_loai_id,
                    'nxb_id'      => $nxb_id,
                    'so_luong'    => $so_luong,
                    'trang_thai'  => $trang_thai
                ]);

                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        if($action_type === 'edit' && $id >0){
            $ten_sach    = trim($_POST['ten_sach'] ?? '');
            $tac_gia     = trim($_POST['tac_gia'] ?? '');
            $the_loai_id = intval($_POST['the_loai_id'] ?? 0);
            $nxb_id      = intval($_POST['nxb_id'] ?? 0);
            $so_luong    = intval($_POST['so_luong'] ?? 0);
            $trang_thai  = $_POST['trang_thai'] ?? 'Sẵn sàng';

            if($ten_sach==='' || $tac_gia === ''){
                $error_msg = 'Tên sách và tác giả không được để trống';
            }elseif($so_luong < 0){
                $error_msg = 'Số lượng phải lớn hơn 0';
            } else {
                if($trang_thai !== 'Sách hỏng'){
                    $trang_thai = ($so_luong<=0) ? 'Tạm hết' : 'Sẵn sàng';
                }

                update('sach', [
                    'ten_sach'    => $ten_sach,
                    'tac_gia'     => $tac_gia,
                    'the_loai_id' => $the_loai_id,
                    'nxb_id'      => $nxb_id,
                    'so_luong'    => $so_luong,
                    'trang_thai'  => $trang_thai
                ], "id = $id");

                // Load lại đúng URL hiện tại ( giữ nguyên trang và bộ lọc)
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }

        if($action_type === 'delete' && $id > 0){
            try {
                _delete('sach',"id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }catch(PDOException $ex){
                $error_msg = "Không thể xóa sách này vì đang có dữ liệu trong phiếu mượn";
            }
        }
    }

    //--------------------------------
    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $ds_the_loai = getAll("SELECT * FROM the_loai_sach ORDER BY id ASC");
    $ds_nxb = getAll("SELECT * FROM nxb ORDER BY id ASC");

    $keyword = trim($_GET['keyword'] ?? '');
    $the_loai = trim($_GET['the_loai'] ?? '');
    $nxb        = $_GET['nxb'] ?? '';
    $trang_thai = $_GET['trang_thai'] ?? '';

    $where = "WHERE 1 = 1";

    if($keyword !== ''){
        $kw = addslashes($keyword); // chống lỗi SQLInjection khi dùng trực tiếp
        $where .= " AND (s.ten_sach LIKE '%$kw%' OR s.tac_gia LIKE '%$kw%')";
    }
    if($the_loai !== ''){
        $where .= " AND s.the_loai_id = " . intval($the_loai); // chuyển dổi giá trị về kiểu số nguyên
    }

    if ($nxb !== '') {
        $where .= " AND s.nxb_id = " . intval($nxb);
    }
    
    if ($trang_thai === 'Tạm hết') {
        $where .= " AND (s.trang_thai = 'Tạm hết' OR (s.trang_thai <> 'Sách hỏng' AND s.so_luong <= 0))";
    } elseif ($trang_thai === 'Sẵn sàng') {
        $where .= " AND (s.trang_thai = 'Sẵn sàng' AND s.so_luong > 0)";
    } elseif ($trang_thai === 'Sách hỏng') {
        $where .= " AND s.trang_thai = 'Sách hỏng'";
    }

    //Xử lý phân trang
    $limit = 10;
    $total_rows = getRow("SELECT s.id FROM sach s $where");
    $total_page = max(1, ceil($total_rows/$limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if($page < 1) $page = 1;
    if($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_sach = getAll("SELECT s.*, tl.ten_the_loai, n.ten_nxb 
                        FROM sach s
                        LEFT JOIN the_loai_sach tl ON s.the_loai_id = tl.id
                        LEFT JOIN nxb n ON s.nxb_id = n.id
                        $where 
                        ORDER BY s.id ASC
                        LIMIT $limit OFFSET $offset");
    $is_filtering = ($the_loai !== '' || $nxb !== '' || $trang_thai !== '');

    $info_row = getAll("SELECT AUTO_INCREMENT 
                    FROM INFORMATION_SCHEMA.TABLES 
                    WHERE TABLE_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'sach'");

    $next_id = intval($info_row[0]['AUTO_INCREMENT'] ?? 0);

    if ($next_id <= 1) {
        $max_row = getAll("SELECT MAX(id) AS max_id FROM sach");
        $next_id = intval($max_row[0]['max_id'] ?? 0) + 1;
    }

    $next_code = sprintf('Sach%03d', $next_id);
?>

<main class="app-main">
    <div class="app-content-header">
        
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý sách</h3>
            <button type="button" class="btn btn-success" onclick="openBookCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Thêm sách mới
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
            <!-- TÌM KIẾM & FILTER -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= _HOST_URL ?>/index.php">
                        <input type="hidden" name="module" value="book">
                        <input type="hidden" name="action" value="books">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-7">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên sách hoặc tác giả..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class ="btn btn-primary" type ="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-5 d-flex gap-2">
                                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterBox">
                                    <i class="bi bi-funnel"></i> Bộ lọc
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-filter-circle"></i> Lọc
                                </button>
                                <?php if ($keyword !== '' || $is_filtering): ?>
                                    <a href="<?= _HOST_URL ?>/index.php?module=book&action=books" class="btn btn-outline-danger" title="Đặt lại">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="collapse <?= $is_filtering ? 'show' : '' ?> mt-3" id="filterBox">
                            <div class="border-top pt-3 row g-3">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold d-block mb-2">
                                        <i class="bi bi-tags"></i> Thể loại sách:
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <input type="radio" class="btn-check" name="the_loai" id="tl_all" value="" 
                                            <?= $the_loai === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                                        <label class="btn btn-sm btn-outline-primary" for="tl_all">Tất cả</label>

                                        <?php foreach ($ds_the_loai as $tl): ?>
                                            <input type="radio" class="btn-check" name="the_loai" id="tl_<?= $tl['id'] ?>" 
                                                value="<?= $tl['id'] ?>" <?= $the_loai == $tl['id'] ? 'checked' : '' ?>
                                                onchange="this.form.submit()">
                                            <label class="btn btn-sm btn-outline-primary" for="tl_<?= $tl['id'] ?>">
                                                <?= htmlspecialchars($tl['ten_the_loai']) ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label fw-semibold d-block mb-2">
                                        <i class="bi bi-check2-circle"></i> Trạng thái sách:
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <input type="radio" class="btn-check" name="trang_thai" id="st_all" value="" 
                                            <?= $trang_thai === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                                        <label class="btn btn-sm btn-outline-secondary" for="st_all">Tất cả</label>

                                        <?php 
                                        $status_styles = [
                                            'Sẵn sàng'  => 'btn-outline-success',
                                            'Tạm hết'   => 'btn-outline-warning',
                                            'Sách hỏng' => 'btn-outline-danger'
                                        ];
                                        foreach ($status_styles as $st => $btn_class): 
                                            $id_st = md5($st);
                                        ?>
                                            <input type="radio" class="btn-check" name="trang_thai" id="st_<?= $id_st ?>" 
                                                value="<?= $st ?>" <?= $trang_thai === $st ? 'checked' : '' ?>
                                                onchange="this.form.submit()">
                                            <label class="btn btn-sm <?= $btn_class ?>" for="st_<?= $id_st ?>">
                                                <?= $st ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Card xem chi tiết & sửa cách (mặc định ẩn) -->
            <div class="card border-primary mb-4 d-none" id="bookActionCard">
                <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                    <h5 class="mb-0" id="cardTitle">Thông tin sách</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeBookCard()"></button>
                </div>
                <div class="card-body">
                    <!-- Cảnh báo chỉ hiện khi bấm nút Xóa -->
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa cuốn sách này khỏi hệ thống không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="" id="bookActionForm">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Mã sách</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tên sách</label>
                                <input type="text" name="ten_sach" id="card_ten_sach" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tác giả</label>
                                <input type="text" name="tac_gia" id="card_tac_gia" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Thể loại</label>
                                <select name="the_loai_id" id="card_the_loai" class="form-select editable-field">
                                    <?php foreach ($ds_the_loai as $tl): ?>
                                        <option value="<?= $tl['id'] ?>"><?= htmlspecialchars($tl['ten_the_loai']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nhà xuất bản</label>
                                <select name="nxb_id" id="card_nxb" class="form-select editable-field">
                                    <?php foreach ($ds_nxb as $item): ?>
                                        <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['ten_nxb']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Số lượng</label>
                                <input type="number" name="so_luong" id="card_so_luong" class="form-control editable-field" min="0" required>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Trạng thái</label>
                                <select name="trang_thai" id="card_trang_thai" class="form-select editable-field">
                                    <option value="Sẵn sàng">Sẵn sàng</option>
                                    <option value="Tạm hết">Tạm hết</option>
                                    <option value="Sách hỏng">Sách hỏng</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <!-- Nút Lưu (chỉ hiện khi Sửa) -->
                            <button type="submit" class="btn btn-primary" id="btnSaveCard">
                                <i class="bi bi-save"></i> Lưu thay đổi
                            </button>

                            <!-- Nút Xác nhận xóa (chỉ hiện khi Xóa) -->
                            <button type="submit" class="btn btn-danger d-none" id="btnDeleteCard">
                                <i class="bi bi-trash"></i> Xác nhận xóa
                            </button>

                            <button type="button" class="btn btn-secondary" onclick="closeBookCard()">
                                Hủy / Đóng
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- BẢNG SÁCH -->
            <div class="card shadow-sm" id="bookTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="60">ID</th>
                                <th>Tên sách</th>
                                <th>Tác giả</th>
                                <th>Thể loại</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-center">Trạng thái</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_sach)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">Không có dữ liệu sách phù hợp.</td></tr>
                            <?php else: foreach ($ds_sach as $sach): 
                                $trang_thai_hien_tai = ($sach['trang_thai'] !== 'Sách hỏng' && $sach['so_luong'] <=0) ? 'Tạm hết' : $sach['trang_thai'];
                                $sach['trang_thai_hien_tai'] = $trang_thai_hien_tai;

                                $badge = match($trang_thai_hien_tai) {
                                    'Tạm hết'   => 'bg-warning text-dark',
                                    'Sách hỏng' => 'bg-danger',
                                    default     => 'bg-success',
                                };
                                $json_sach = htmlspecialchars(json_encode($sach),ENT_QUOTES,'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('Sach%03d', $sach['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($sach['ten_sach']) ?></td>
                                    <td><?= htmlspecialchars($sach['tac_gia']) ?></td>
                                    <td><?= htmlspecialchars($sach['ten_the_loai'] ?? '') ?></td>
                                    <td class="text-center"><?= $sach['so_luong'] ?></td>
                                    <td class="text-center"><span class="badge <?= $badge ?>"><?= $trang_thai_hien_tai ?></span></td>
                                    <td class="text-center text-nowrap" style="width: 140px;">
                                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                            <!-- 1. Xem chi tiết -->
                                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                    onclick='openBookCard("view", <?= $json_sach ?>)'>
                                                <i class="bi bi-eye"></i>
                                            </button>

                                            <!-- 2. Sửa -->
                                            <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                    onclick='openBookCard("edit", <?= $json_sach ?>)'>
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <!-- 3. Nút Xóa  -->
                                            <button type="button" class="btn btn-sm btn-danger" title="Xóa"
                                                    onclick='openBookCard("delete", <?= $json_sach ?>)'>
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
                <?php if ($total_page > 1): 
                    // Giữ lại toàn bộ tham số GET hiện tại (module, action, keyword, filter...)
                    $query_params = $_GET;
                ?>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Hiển thị <b><?= count($ds_sach) ?></b> / <b><?= $total_rows ?></b> quyển sách (Trang <?= $page ?>/<?= $total_page ?>)
                    </div>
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
        const tableCard = document.getElementById('bookTableCard');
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
    function openBookCard(mode, sach = null) {
        const card       = document.getElementById('bookActionCard');
        const header     = document.getElementById('cardHeader');
        const title      = document.getElementById('cardTitle');
        const btnSave    = document.getElementById('btnSaveCard');
        const btnDelete  = document.getElementById('btnDeleteCard');
        const warnBox    = document.getElementById('deleteWarningBox');
        const actionType = document.getElementById('card_action_type');
        const fields     = document.querySelectorAll('.editable-field');

        // Reset trạng thái hiển thị các nút & cảnh báo trước khi gán chế độ mới
        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');

        if (mode === 'add') {
            // CHẾ ĐỘ THÊM MỚI: Hiển thị mã Sáchxxx kế tiếp và làm trống form
            document.getElementById('card_id').value               = '';
            document.getElementById('card_id_display').value       = '<?= $next_code ?>';
            document.getElementById('card_ten_sach').value         = '';
            document.getElementById('card_tac_gia').value          = '';
            document.getElementById('card_the_loai').selectedIndex = 0;
            document.getElementById('card_nxb').selectedIndex      = 0;
            document.getElementById('card_so_luong').value         = 1;
            document.getElementById('card_trang_thai').value       = 'Sẵn sàng';

            title.innerHTML   = '<i class="bi bi-plus-circle me-1"></i> Thêm sách mới';
            card.className    = 'card border-success mb-4 shadow';
            header.className  = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value  = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm sách';
            btnSave.className = 'btn btn-success';
        } else if (sach) {
            // Đổ dữ liệu sách vào các ô trong Card
            document.getElementById('card_id').value         = sach.id;
            document.getElementById('card_id_display').value = 'Sách' + String(sach.id).padStart(3, '0');
            document.getElementById('card_ten_sach').value   = sach.ten_sach;
            document.getElementById('card_tac_gia').value    = sach.tac_gia;
            document.getElementById('card_the_loai').value   = sach.the_loai_id || '';
            document.getElementById('card_nxb').value        = sach.nxb_id || '';
            document.getElementById('card_so_luong').value   = sach.so_luong;
            document.getElementById('card_trang_thai').value = (sach.trang_thai_hien_tai || sach.trang_thai || 'Sẵn sàng').trim();

            if (mode === 'view') {
                // CHẾ ĐỘ XEM CHI TIẾT: Khóa ô nhập, ẩn nút Lưu
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết thông số sách';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                // CHẾ ĐỘ SỬA: Mở khóa ô nhập, hiện nút Lưu thay đổi
                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thông tin sách';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                // CHẾ ĐỘ XÓA: Khóa ô nhập, hiện khung cảnh báo và nút Xác nhận xóa
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa sách';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                actionType.value = 'delete';
                fields.forEach(el => el.disabled = true);

                warnBox.classList.remove('d-none');
                btnDelete.classList.remove('d-none');
            }
        }

        // Hiện Card, làm mờ bảng bên dưới và cuộn tới Card
        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeBookCard() {
        document.getElementById('bookActionCard').classList.add('d-none');
        setTableDimmed(false);
    }
</script>

<?php 
    require_once './template/layout/footer.php';
?>