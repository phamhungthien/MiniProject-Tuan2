<?php 
    if(!defined('_thien')){
        die('Truy cập không hợp lệ');
    }

    $error_msg = '';
    $today     = date('Y-m-d');
    // Xử lý thêm, sửa, xóa

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action_type = $_POST['action_type'] ?? '';
        $id          = intval($_POST['id'] ?? 0);

        // Xử lý thêm mới và sửa
        if ($action_type === 'add' || ($action_type === 'edit' && $id > 0)) {
            $user_id      = intval($_POST['user_id'] ?? 0);
            $ngay_muon    = trim($_POST['ngay_muon'] ?? '');
            $han_tra      = trim($_POST['han_tra'] ?? '');
            $ho_ten_nm    = trim($_POST['ho_ten_nguoi_muon'] ?? '');
            $sdt_nm       = trim($_POST['so_dien_thoai_nguoi_muon'] ?? '');
            $email_nm     = trim($_POST['email_nguoi_muon'] ?? '');
            $trang_thai   = $_POST['trang_thai'] ?? 'Đang mượn';

            $sach_ids     = $_POST['sach_id'] ?? [];
            $so_luongs    = $_POST['so_luong'] ?? [];

            // Gom nhóm các sách trùng nhau trong cùng 1 phiếu (nếu người dùng chọn 2 dòng cùng 1 sách)
            $chi_tiet_moi = [];
            for ($i = 0; $i < count($sach_ids); $i++) {
                $s_id = intval($sach_ids[$i] ?? 0);
                $sl   = intval($so_luongs[$i] ?? 0);
                if ($s_id > 0 && $sl > 0) {
                    $chi_tiet_moi[$s_id] = ($chi_tiet_moi[$s_id] ?? 0) + $sl;
                }
            }

            // Kiểm tra dữ liệu cơ bản
            if ($user_id <= 0 || $ho_ten_nm === '' || $ngay_muon === '' || $han_tra === '') {
                $error_msg = 'Vui lòng chọn nhân viên lập phiếu, nhập tên người mượn, ngày mượn và hạn trả!';
            } elseif ($email_nm !== '' && !filter_var($email_nm, FILTER_VALIDATE_EMAIL)) {
                $error_msg = 'Định dạng email người mượn không hợp lệ!';
            } elseif ($ngay_muon > $today) {
                $error_msg = 'Ngày mượn không được lớn hơn ngày hôm nay (' . date('d/m/Y') . ')!';
            } elseif ($han_tra < $ngay_muon) {
                $error_msg = 'Hạn trả không được nhỏ hơn ngày mượn!';
            } elseif (empty($chi_tiet_moi)) {
                $error_msg = 'Vui lòng chọn ít nhất 1 quyển sách với số lượng lớn hơn 0!';
            } else {
                // Kiểm tra khoảng cách ngày mượn -> hạn trả không quá 60 ngày
                $d_muon   = new DateTime($ngay_muon);
                $d_tra    = new DateTime($han_tra);
                $so_ngay  = (int)$d_muon->diff($d_tra)->days;

                if ($so_ngay > 60) {
                    $error_msg = 'Thời hạn mượn tối đa là 60 ngày kể từ ngày mượn (bạn đang chọn ' . $so_ngay . ' ngày)!';
                } else {
                    // Nếu đang SỬA: Lấy dữ liệu phiếu cũ để tính toán chênh lệch tồn kho
                    $old_pm      = null;
                    $old_details = [];
                    if ($action_type === 'edit') {
                        $rows_pm = getAll("SELECT * FROM phieu_muon WHERE id = $id");
                        $old_pm  = $rows_pm[0] ?? null;
                        $has_return = getRow("SELECT id FROM phieu_tra WHERE phieu_muon_id = $id");
                        if (($old_pm && $old_pm['trang_thai'] === 'Đã trả') || $has_return > 0) {
                            $trang_thai = 'Đã trả';
                        }

                        if ($old_pm && $old_pm['trang_thai'] !== 'Đã trả') {
                            $rows_ct = getAll("SELECT sach_id, so_luong FROM chi_tiet_phieu_muon WHERE phieu_muon_id = $id");
                            foreach ($rows_ct as $ct) {
                                $old_details[intval($ct['sach_id'])] = intval($ct['so_luong']);
                            }
                        }
                    }

                    // Kiểm tra tồn kho từng đầu sách (chỉ kiểm tra nếu trạng thái mới khác 'Đã trả')
                    if ($trang_thai !== 'Đã trả') {
                        foreach ($chi_tiet_moi as $s_id => $sl_muon) {
                            $s_row      = getAll("SELECT ten_sach, so_luong, trang_thai FROM sach WHERE id = $s_id");
                            $sach_info  = $s_row[0] ?? null;
                            $sl_da_giu  = $old_details[$s_id] ?? 0;
                            $kha_dung   = intval($sach_info['so_luong'] ?? 0) + $sl_da_giu;

                            if (!$sach_info) {
                                $error_msg = 'Có đầu sách không tồn tại trong hệ thống!';
                                break;
                            } elseif ($sach_info['trang_thai'] === 'Sách hỏng') {
                                $error_msg = 'Sách "' . $sach_info['ten_sach'] . '" hiện đang báo hỏng, không thể cho mượn!';
                                break;
                            } elseif ($sl_muon > $kha_dung) {
                                $error_msg = 'Sách "' . $sach_info['ten_sach'] . '" chỉ còn ' . $kha_dung . ' quyển khả dụng!';
                                break;
                            }
                        }
                    }

                    // Nếu không có lỗi -> Tiến hành lưu CSDL và cập nhật kho
                    if ($error_msg === '') {
                        $valid_status = in_array($trang_thai, ['Đang mượn', 'Quá hạn', 'Đã trả']) ? $trang_thai : 'Đang mượn';

                        if ($action_type === 'add') {
                            insert('phieu_muon', [
                                'user_id'                  => $user_id,
                                'ngay_muon'                => $ngay_muon,
                                'han_tra'                  => $han_tra,
                                'ho_ten_nguoi_muon'        => $ho_ten_nm,
                                'so_dien_thoai_nguoi_muon' => ($sdt_nm !== '') ? $sdt_nm : null,
                                'email_nguoi_muon'         => ($email_nm !== '') ? $email_nm : null,
                                'trang_thai'               => $valid_status
                            ]);

                            $last_row = getAll("SELECT MAX(id) AS max_id FROM phieu_muon");
                            $pm_id    = intval($last_row[0]['max_id'] ?? 0);
                        } else {
                            // Hoàn trả số lượng sách cũ vào kho trước khi ghi đè chi tiết mới
                            if (!empty($old_details)) {
                                foreach ($old_details as $s_id => $sl_cu) {
                                    $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                                    if (!empty($s_cur)) {
                                        $new_sl = intval($s_cur[0]['so_luong']) + $sl_cu;
                                        $new_st = ($s_cur[0]['trang_thai'] !== 'Sách hỏng') ? 'Sẵn sàng' : 'Sách hỏng';
                                        update('sach', ['so_luong' => $new_sl, 'trang_thai' => $new_st], "id = $s_id");
                                    }
                                }
                            }

                            update('phieu_muon', [
                                'user_id'                  => $user_id,
                                'ngay_muon'                => $ngay_muon,
                                'han_tra'                  => $han_tra,
                                'ho_ten_nguoi_muon'        => $ho_ten_nm,
                                'so_dien_thoai_nguoi_muon' => ($sdt_nm !== '') ? $sdt_nm : null,
                                'email_nguoi_muon'         => ($email_nm !== '') ? $email_nm : null,
                                'trang_thai'               => $valid_status
                            ], "id = $id");

                            _delete('chi_tiet_phieu_muon', "phieu_muon_id = $id");
                            $pm_id = $id;
                        }

                        // Lưu chi tiết phiếu mượn & trừ tồn kho (nếu chưa trả)
                        foreach ($chi_tiet_moi as $s_id => $sl_muon) {
                            insert('chi_tiet_phieu_muon', [
                                'phieu_muon_id' => $pm_id,
                                'sach_id'       => $s_id,
                                'so_luong'      => $sl_muon
                            ]);

                            if ($valid_status !== 'Đã trả') {
                                $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                                if (!empty($s_cur)) {
                                    $con_lai = max(0, intval($s_cur[0]['so_luong']) - $sl_muon);
                                    $st_sach = ($s_cur[0]['trang_thai'] !== 'Sách hỏng')
                                        ? (($con_lai <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                                        : 'Sách hỏng';
                                    update('sach', ['so_luong' => $con_lai, 'trang_thai' => $st_sach], "id = $s_id");
                                }
                            }
                        }

                        header('Location: ' . $_SERVER['REQUEST_URI']);
                        exit;
                    }
                }
            }
        }

        // Xử lý XÓA PHIẾU MƯỢN
        if ($action_type === 'delete' && $id > 0) {
            try {
                $pm_row = getAll("SELECT trang_thai FROM phieu_muon WHERE id = $id");
                $st_pm  = $pm_row[0]['trang_thai'] ?? '';

                // Nếu phiếu chưa trả -> hoàn lại số lượng sách vào kho
                if ($st_pm !== 'Đã trả') {
                    $ct_rows = getAll("SELECT sach_id, so_luong FROM chi_tiet_phieu_muon WHERE phieu_muon_id = $id");
                    foreach ($ct_rows as $ct) {
                        $s_id  = intval($ct['sach_id']);
                        $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                        if (!empty($s_cur)) {
                            $new_sl = intval($s_cur[0]['so_luong']) + intval($ct['so_luong']);
                            $new_st = ($s_cur[0]['trang_thai'] !== 'Sách hỏng') ? 'Sẵn sàng' : 'Sách hỏng';
                            update('sach', ['so_luong' => $new_sl, 'trang_thai' => $new_st], "id = $s_id");
                        }
                    }
                }

                _delete('chi_tiet_phieu_muon', "phieu_muon_id = $id");
                _delete('phieu_muon', "id = $id");
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (PDOException $ex) {
                $error_msg = 'Không thể xóa phiếu mượn này vì đã phát sinh phiếu trả liên quan!';
            }
        }
    }

    //Xử lý lấy dữ liệu, phân trang
    require_once './template/layout/header.php';
    require_once './template/layout/sidebar.php';

    $ds_users = getAll("SELECT id, ho_ten FROM users ORDER BY id ASC");
    $ds_sach  = getAll("SELECT id, ten_sach, so_luong, trang_thai FROM sach ORDER BY id ASC");

    $keyword    = trim($_GET['keyword'] ?? '');
    $trang_thai = $_GET['trang_thai'] ?? '';
    $where      = "WHERE 1 = 1";

    if ($keyword !== '') {
        $kw = addslashes($keyword);
        $where .= " AND (pm.ho_ten_nguoi_muon LIKE '%$kw%' OR pm.so_dien_thoai_nguoi_muon LIKE '%$kw%' OR pm.email_nguoi_muon LIKE '%$kw%')";
    }

    if ($trang_thai === 'Quá hạn') {
        $where .= " AND (pm.trang_thai = 'Quá hạn' OR (pm.trang_thai = 'Đang mượn' AND pm.han_tra < '$today'))";
    } elseif ($trang_thai === 'Đang mượn') {
        $where .= " AND (pm.trang_thai = 'Đang mượn' AND pm.han_tra >= '$today')";
    } elseif ($trang_thai === 'Đã trả') {
        $where .= " AND pm.trang_thai = 'Đã trả'";
    }

    $limit      = 10;
    $total_rows = getRow("SELECT pm.id FROM phieu_muon pm $where");
    $total_page = max(1, ceil($total_rows / $limit));

    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    if ($page < 1) $page = 1;
    if ($page > $total_page) $page = $total_page;

    $offset = ($page - 1) * $limit;

    $ds_phieu_muon = getAll("SELECT pm.*, u.ho_ten AS ten_nhan_vien,
                                    COALESCE(SUM(ct.so_luong), 0) AS tong_so_sach
                            FROM phieu_muon pm
                            LEFT JOIN users u ON pm.user_id = u.id
                            LEFT JOIN chi_tiet_phieu_muon ct ON ct.phieu_muon_id = pm.id
                            $where
                            GROUP BY pm.id
                            ORDER BY pm.id DESC
                            LIMIT $limit OFFSET $offset");

    
    $map_chi_tiet = [];
    if (!empty($ds_phieu_muon)) {
        $pm_ids     = array_column($ds_phieu_muon, 'id');
        $ids_str    = implode(',', array_map('intval', $pm_ids));
        $all_ct     = getAll("SELECT ct.phieu_muon_id, ct.sach_id, ct.so_luong, s.ten_sach 
                            FROM chi_tiet_phieu_muon ct
                            LEFT JOIN sach s ON ct.sach_id = s.id
                            WHERE ct.phieu_muon_id IN ($ids_str)");
        foreach ($all_ct as $row_ct) {
            $map_chi_tiet[$row_ct['phieu_muon_id']][] = $row_ct;
        }
    }

    // Lấy mã PMxxx tiếp theo từ AUTO_INCREMENT
    $max_row = getAll("SELECT COALESCE(MAX(id), 0) + 1 AS next_by_max FROM phieu_muon");
    $next_id = intval($max_row[0]['next_by_max'] ?? 1);

    $status_row = getAll("SHOW TABLE STATUS LIKE 'phieu_muon'");
    $ai_id      = intval($status_row[0]['Auto_increment'] ?? ($status_row[0]['AUTO_INCREMENT'] ?? 0));

    if ($ai_id > $next_id) {
        $next_id = $ai_id;
    }

    $next_code   = sprintf('PM%03d', $next_id);
    $default_due = date('Y-m-d', strtotime('+14 days'));
?>
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý phiếu mượn</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới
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
                        <input type="hidden" name="module" value="borrowing-slip">
                        <input type="hidden" name="action" value="borrow-books">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên, SĐT hoặc email người mượn..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <select name="trang_thai" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Tất cả trạng thái --</option>
                                    <option value="Đang mượn" <?= $trang_thai === 'Đang mượn' ? 'selected' : '' ?>>Đang mượn</option>
                                    <option value="Quá hạn" <?= $trang_thai === 'Quá hạn' ? 'selected' : '' ?>>Quá hạn</option>
                                    <option value="Đã trả" <?= $trang_thai === 'Đã trả' ? 'selected' : '' ?>>Đã trả</option>
                                </select>
                            </div>

                            <?php if ($keyword !== '' || $trang_thai !== ''): ?>
                                <div class="col-md-3">
                                    <a href="<?= _HOST_URL ?>/index.php?module=borrowing-slip&action=borrow-books" 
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
                    <h5 class="mb-0" id="cardTitle">Thông tin phiếu mượn</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa phiếu mượn này không? Hành động này không thể hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <!-- Hàng 1: Mã phiếu - Nhân viên lập - Ngày mượn - Hạn trả -->
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Mã phiếu</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nhân viên lập phiếu <span class="text-danger">*</span></label>
                                <select name="user_id" id="card_user_id" class="form-select editable-field" required>
                                    <option value="">-- Chọn nhân viên --</option>
                                    <?php foreach ($ds_users as $u): ?>
                                        <option value="<?= $u['id'] ?>">
                                            <?= sprintf('NV%03d', $u['id']) ?> - <?= htmlspecialchars($u['ho_ten']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Ngày mượn <span class="text-danger">*</span></label>
                                <input type="date" name="ngay_muon" id="card_ngay_muon" 
                                       class="form-control editable-field" 
                                       max="<?= $today ?>" 
                                       onchange="updateHanTraBounds()" required>
                                <div class="form-text small">Tối đa là hôm nay (<?= date('d/m/Y') ?>)</div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Hạn trả <span class="text-danger">*</span></label>
                                <input type="date" name="han_tra" id="card_han_tra" 
                                       class="form-control editable-field" required>
                                <div class="form-text small" id="han_tra_hint">Tối đa 60 ngày kể từ ngày mượn</div>
                            </div>

                            <!-- Hàng 2: Thông tin người mượn & Trạng thái -->
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Họ tên người mượn <span class="text-danger">*</span></label>
                                <input type="text" name="ho_ten_nguoi_muon" id="card_ho_ten_nguoi_muon" class="form-control editable-field" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Số điện thoại</label>
                                <input type="text" name="so_dien_thoai_nguoi_muon" id="card_sdt_nguoi_muon" class="form-control editable-field" placeholder="09...">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Email người mượn</label>
                                <input type="email" name="email_nguoi_muon" id="card_email_nguoi_muon" class="form-control editable-field" placeholder="reader@gmail.com">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Trạng thái</label>
                                <select name="trang_thai" id="card_trang_thai" class="form-select editable-field">
                                    <option value="Đang mượn">Đang mượn</option>
                                    <option value="Quá hạn">Quá hạn</option>
                                    <option value="Đã trả">Đã trả</option>
                                </select>
                            </div>

                            <!-- Hàng 3: Danh sách sách mượn (chi_tiet_phieu_muon) -->
                            <div class="col-12 mt-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-semibold mb-0">
                                        <i class="bi bi-journal-bookmark me-1"></i> Danh sách sách mượn <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" class="btn btn-sm btn-outline-success" id="btnAddBookRow" onclick="addBookRow()">
                                        <i class="bi bi-plus-lg"></i> Thêm đầu sách
                                    </button>
                                </div>

                                <div class="table-responsive border rounded">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Tên sách</th>
                                                <th class="text-center" width="150">Số lượng mượn</th>
                                                <th class="text-center" width="70">Xóa</th>
                                            </tr>
                                        </thead>
                                        <tbody id="bookDetailBody">
                                            <!-- Các dòng sách được render tự động bằng JS -->
                                        </tbody>
                                    </table>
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

            <!-- BẢNG DANH SÁCH PHIẾU MƯỢN -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="100">Mã phiếu</th>
                                <th>Người mượn</th>
                                <th class="text-center" width="125">SĐT</th>
                                <th>Nhân viên lập</th>
                                <th class="text-center" width="115">Ngày mượn</th>
                                <th class="text-center" width="115">Hạn trả</th>
                                <th class="text-center" width="100">Số sách</th>
                                <th class="text-center" width="125">Trạng thái</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_phieu_muon)): ?>
                                <tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu phiếu mượn phù hợp.</td></tr>
                            <?php else: foreach ($ds_phieu_muon as $pm): 
                                // Tự động hiển thị Quá hạn nếu đang mượn mà vượt qua hạn trả
                                $trang_thai_ht = ($pm['trang_thai'] === 'Đang mượn' && $pm['han_tra'] < $today)
                                    ? 'Quá hạn'
                                    : $pm['trang_thai'];

                                $badge = match($trang_thai_ht) {
                                    'Đã trả'  => 'bg-success',
                                    'Quá hạn' => 'bg-danger',
                                    default   => 'bg-warning text-dark',
                                };

                                $pm['trang_thai_hien_tai'] = $trang_thai_ht;
                                $pm['chi_tiet']            = $map_chi_tiet[$pm['id']] ?? [];
                                $json_item                 = htmlspecialchars(json_encode($pm), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('PM%03d', $pm['id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($pm['ho_ten_nguoi_muon']) ?></td>
                                    <td class="text-center text-nowrap">
                                        <?= !empty($pm['so_dien_thoai_nguoi_muon']) 
                                            ? htmlspecialchars($pm['so_dien_thoai_nguoi_muon']) 
                                            : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td><?= htmlspecialchars($pm['ten_nhan_vien'] ?? 'Không rõ') ?></td>
                                    <td class="text-center text-nowrap"><?= date('d/m/Y', strtotime($pm['ngay_muon'])) ?></td>
                                    <td class="text-center text-nowrap"><?= date('d/m/Y', strtotime($pm['han_tra'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= intval($pm['tong_so_sach']) ?> quyển</span>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge <?= $badge ?>"><?= htmlspecialchars($trang_thai_ht) ?></span>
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
                        Hiển thị <b><?= count($ds_phieu_muon) ?></b> / <b><?= $total_rows ?></b> phiếu mượn (Trang <?= $page ?>/<?= $total_page ?>)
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
    const TODAY_STR       = '<?= $today ?>';
    const DEFAULT_DUE_STR = '<?= $default_due ?>';
    const BOOK_OPTIONS_HTML = `
        <option value="">-- Chọn sách --</option>
        <?php foreach ($ds_sach as $s): ?>
            <option value="<?= $s['id'] ?>">
                 <?= htmlspecialchars($s['ten_sach'], ENT_QUOTES) ?> (Kho: <?= intval($s['so_luong']) ?>)
            </option>
        <?php endforeach; ?>
    `;

    // Cộng thêm số ngày vào chuỗi YYYY-MM-DD (xử lý chuẩn múi giờ nội bộ)
    function addDaysToDateStr(dateStr, days) {
        const parts = dateStr.split('-').map(Number);
        const dt    = new Date(parts[0], parts[1] - 1, parts[2]);
        dt.setDate(dt.getDate() + days);
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    // Ràng buộc hạn trả: không nhỏ hơn ngày mượn và không vượt quá ngày mượn + 60 ngày
    function updateHanTraBounds(keepCurrentIfValid = true) {
        const inputMuon = document.getElementById('card_ngay_muon');
        const inputTra  = document.getElementById('card_han_tra');
        const hint      = document.getElementById('han_tra_hint');

        if (!inputMuon.value) return;

        // Khóa ngày mượn không được vượt quá hôm nay
        if (inputMuon.value > TODAY_STR) {
            inputMuon.value = TODAY_STR;
        }

        const minTra = inputMuon.value;
        const maxTra = addDaysToDateStr(inputMuon.value, 60);

        inputTra.min = minTra;
        inputTra.max = maxTra;

        const maxParts = maxTra.split('-');
        hint.textContent = `Từ ${minTra.split('-').reverse().join('/')} đến tối đa ${maxParts[2]}/${maxParts[1]}/${maxParts[0]} (60 ngày)`;

        if (!keepCurrentIfValid || !inputTra.value || inputTra.value < minTra || inputTra.value > maxTra) {
            const suggested = addDaysToDateStr(inputMuon.value, 14);
            inputTra.value  = (suggested <= maxTra) ? suggested : maxTra;
        }
    }

    // Thêm một dòng chọn sách vào bảng chi tiết trong Card
    function addBookRow(sachId = '', soLuong = 1, isDisabled = false) {
        const tbody = document.getElementById('bookDetailBody');
        const tr    = document.createElement('tr');

        tr.innerHTML = `
            <td>
                <select name="sach_id[]" class="form-select form-select-sm editable-field" required ${isDisabled ? 'disabled' : ''}>
                    ${BOOK_OPTIONS_HTML}
                </select>
            </td>
            <td>
                <input type="number" name="so_luong[]" class="form-control form-control-sm text-center editable-field" 
                       min="1" value="${soLuong}" required ${isDisabled ? 'disabled' : ''}>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-book" 
                        onclick="removeBookRow(this)" ${isDisabled ? 'disabled' : ''}>
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        if (sachId) {
            tr.querySelector('select').value = sachId;
        }
    }

    function removeBookRow(btn) {
        const tbody = document.getElementById('bookDetailBody');
        if (tbody.rows.length > 1) {
            btn.closest('tr').remove();
        } else {
            alert('Phiếu mượn phải có ít nhất 1 đầu sách!');
        }
    }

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
        const btnAddBook = document.getElementById('btnAddBookRow');
        const warnBox    = document.getElementById('deleteWarningBox');
        const actionType = document.getElementById('card_action_type');
        const tbody      = document.getElementById('bookDetailBody');
        const fields     = document.querySelectorAll('.editable-field');
        
        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');
        tbody.innerHTML = '';

        if (mode === 'add') {
            document.getElementById('card_id').value                 = '';
            document.getElementById('card_id_display').value         = '<?= $next_code ?>';
            document.getElementById('card_user_id').selectedIndex    = <?= !empty($ds_users) ? 1 : 0 ?>;
            document.getElementById('card_ngay_muon').value          = TODAY_STR;
            document.getElementById('card_han_tra').value            = DEFAULT_DUE_STR;
            document.getElementById('card_ho_ten_nguoi_muon').value  = '';
            document.getElementById('card_sdt_nguoi_muon').value     = '';
            document.getElementById('card_email_nguoi_muon').value   = '';
            document.getElementById('card_trang_thai').value         = 'Đang mượn';

            updateHanTraBounds(false);
            addBookRow('', 1, false);

            title.innerHTML     = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới';
            card.className      = 'card border-success mb-4 shadow';
            header.className    = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value    = 'add';
            btnAddBook.disabled = false;
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Lưu phiếu mượn';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            document.getElementById('card_id').value                = item.id;
            document.getElementById('card_id_display').value        = 'PM' + String(item.id).padStart(3, '0');
            document.getElementById('card_user_id').value           = item.user_id || '';
            document.getElementById('card_ngay_muon').value         = item.ngay_muon || TODAY_STR;
            document.getElementById('card_han_tra').value           = item.han_tra || '';
            document.getElementById('card_ho_ten_nguoi_muon').value = item.ho_ten_nguoi_muon || '';
            document.getElementById('card_sdt_nguoi_muon').value    = item.so_dien_thoai_nguoi_muon || '';
            document.getElementById('card_email_nguoi_muon').value  = item.email_nguoi_muon || '';
            document.getElementById('card_trang_thai').value        = (item.trang_thai_hien_tai || item.trang_thai || 'Đang mượn').trim();

            updateHanTraBounds(true);

            const isLocked = (mode === 'view' || mode === 'delete');
            const details  = item.chi_tiet || [];

            if (details.length > 0) {
                details.forEach(ct => addBookRow(ct.sach_id, ct.so_luong, isLocked));
            } else {
                addBookRow('', 1, isLocked);
            }

            if (mode === 'view') {
                title.innerHTML     = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn';
                card.className      = 'card border-info mb-4 shadow';
                header.className    = 'card-header bg-info text-white d-flex align-items-center';
                btnAddBook.disabled = true;
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML     = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu mượn';
                card.className      = 'card border-warning mb-4 shadow';
                header.className    = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value    = 'edit';
           
                fields.forEach(el => el.disabled = false);
                const isReturned = ((item.trang_thai_hien_tai || item.trang_thai || '').trim() === 'Đã trả');
                document.getElementById('card_trang_thai').disabled = isReturned;
                btnAddBook.disabled = isReturned;

                if (isReturned) {
                    document.querySelectorAll('#bookDetailBody select, #bookDetailBody input, #bookDetailBody button')
                        .forEach(el => el.disabled = true);
                }
                
                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                title.innerHTML     = '<i class="bi bi-trash me-1"></i> Xác nhận xóa phiếu mượn';
                card.className      = 'card border-danger mb-4 shadow';
                header.className    = 'card-header bg-danger text-white d-flex align-items-center';
                actionType.value    = 'delete';
                btnAddBook.disabled = true;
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