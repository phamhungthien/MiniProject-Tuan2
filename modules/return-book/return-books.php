<?php
if (!defined('_thien')) {
    die('Truy cập không hợp lệ');
}

$error_msg = '';
$today     = date('Y-m-d');

// Xử lý thêm, sửa, xóa

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? '';
    $id          = intval($_POST['id'] ?? 0);

    // Xử lý thêm mớ
    if ($action_type === 'add' || ($action_type === 'edit' && $id > 0)) {
        $phieu_muon_id = intval($_POST['phieu_muon_id'] ?? 0);
        $ngay_tra      = trim($_POST['ngay_tra'] ?? '');
        $sach_ids      = $_POST['sach_id'] ?? [];
        $tinh_trangs   = $_POST['tinh_trang'] ?? [];

        // Kiểm tra tình trạng của từng sách khi trả
        $map_tinh_trang_post = [];
        for ($i = 0; $i < count($sach_ids); $i++) {
            $s_id = intval($sach_ids[$i] ?? 0);
            if ($s_id > 0) {
                $map_tinh_trang_post[$s_id] = trim($tinh_trangs[$i] ?? 'Bình thường');
            }
        }

        $pm_rows = ($phieu_muon_id > 0) ? getAll("SELECT * FROM phieu_muon WHERE id = $phieu_muon_id") : [];
        $pm_info = $pm_rows[0] ?? null;

        if ($phieu_muon_id <= 0 || !$pm_info) {
            $error_msg = 'Vui lòng chọn phiếu mượn hợp lệ!';
        } elseif ($ngay_tra === '') {
            $error_msg = 'Vui lòng chọn ngày trả sách!';
        } elseif ($ngay_tra > $today) {
            $error_msg = 'Ngày trả không được lớn hơn ngày hôm nay (' . date('d/m/Y') . ')!';
        } elseif ($ngay_tra < $pm_info['ngay_muon']) {
            $error_msg = 'Ngày trả không được nhỏ hơn ngày mượn (' . date('d/m/Y', strtotime($pm_info['ngay_muon'])) . ')!';
        } else {
            // Kiểm tra phiếu mượn này đã có phiếu trả khác chưa
            $exclude_sql = ($action_type === 'edit') ? "AND id <> $id" : "";
            $da_co_pt    = getRow("SELECT id FROM phieu_tra WHERE phieu_muon_id = $phieu_muon_id $exclude_sql");

            // Lấy toàn bộ sách từ chi_tiet_phieu_muon để đảm bảo trả đủ 100%
            $ds_ct_muon = getAll("SELECT sach_id, so_luong FROM chi_tiet_phieu_muon WHERE phieu_muon_id = $phieu_muon_id");

            if ($da_co_pt > 0) {
                $error_msg = 'Phiếu mượn này đã được lập phiếu trả trước đó!';
            } elseif (empty($ds_ct_muon)) {
                $error_msg = 'Phiếu mượn này không có dữ liệu chi tiết sách!';
            } else {
                if ($action_type === 'add') {
                    insert('phieu_tra', [
                        'phieu_muon_id' => $phieu_muon_id,
                        'ngay_tra'      => $ngay_tra
                    ]);
                    $last_row = getAll("SELECT MAX(id) AS max_id FROM phieu_tra");
                    $pt_id    = intval($last_row[0]['max_id'] ?? 0);
                } else {
                    // Lấy phiếu trả cũ để hoàn tác tồn kho và trạng thái phiếu mượn cũ (nếu đổi phiếu)
                    $old_pt_rows = getAll("SELECT phieu_muon_id FROM phieu_tra WHERE id = $id");
                    $old_pm_id   = intval($old_pt_rows[0]['phieu_muon_id'] ?? 0);

                    $old_ct = getAll("SELECT sach_id, so_luong, tinh_trang FROM chi_tiet_phieu_tra WHERE phieu_tra_id = $id");
                    foreach ($old_ct as $oct) {
                        if ($oct['tinh_trang'] !== 'Mất / Hư hỏng nặng') {
                            $s_id  = intval($oct['sach_id']);
                            $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                            if (!empty($s_cur)) {
                                $new_sl = max(0, intval($s_cur[0]['so_luong']) - intval($oct['so_luong']));
                                $new_st = ($s_cur[0]['trang_thai'] !== 'Sách hỏng')
                                    ? (($new_sl <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                                    : 'Sách hỏng';
                                update('sach', ['so_luong' => $new_sl, 'trang_thai' => $new_st], "id = $s_id");
                            }
                        }
                    }

                    // Nếu đổi sang phiếu mượn khác -> trả lại trạng thái cũ cho phiếu mượn trước đó
                    if ($old_pm_id > 0 && $old_pm_id !== $phieu_muon_id) {
                        $old_pm_info = getAll("SELECT han_tra FROM phieu_muon WHERE id = $old_pm_id");
                        $st_cu       = (!empty($old_pm_info) && $old_pm_info[0]['han_tra'] < $today) ? 'Quá hạn' : 'Đang mượn';
                        update('phieu_muon', ['trang_thai' => $st_cu], "id = $old_pm_id");
                    }

                    update('phieu_tra', [
                        'phieu_muon_id' => $phieu_muon_id,
                        'ngay_tra'      => $ngay_tra
                    ], "id = $id");

                    _delete('chi_tiet_phieu_tra', "phieu_tra_id = $id");
                    $pt_id = $id;
                }

                // Lưu chi tiết trả cho TOÀN BỘ sách trong phiếu mượn & cộng lại kho
                foreach ($ds_ct_muon as $ct) {
                    $s_id       = intval($ct['sach_id']);
                    $sl_tra     = intval($ct['so_luong']);
                    $tinh_trang = $map_tinh_trang_post[$s_id] ?? 'Bình thường';

                    insert('chi_tiet_phieu_tra', [
                        'phieu_tra_id' => $pt_id,
                        'sach_id'      => $s_id,
                        'so_luong'     => $sl_tra,
                        'tinh_trang'   => $tinh_trang
                    ]);

                    // Cộng lại tồn kho nếu sách không bị mất/hư hỏng nặng
                    if ($tinh_trang !== 'Mất / Hư hỏng nặng') {
                        $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                        if (!empty($s_cur)) {
                            $new_sl = intval($s_cur[0]['so_luong']) + $sl_tra;
                            $new_st = ($s_cur[0]['trang_thai'] !== 'Sách hỏng') ? 'Sẵn sàng' : 'Sách hỏng';
                            update('sach', ['so_luong' => $new_sl, 'trang_thai' => $new_st], "id = $s_id");
                        }
                    }
                }

                // Cập nhật trạng thái phiếu mượn thành 'Đã trả'
                update('phieu_muon', ['trang_thai' => 'Đã trả'], "id = $phieu_muon_id");

                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            }
        }
    }

    // Xử lý XÓA PHIẾU TRẢ
    if ($action_type === 'delete' && $id > 0) {
        $pt_rows = getAll("SELECT phieu_muon_id FROM phieu_tra WHERE id = $id");
        $pm_id   = intval($pt_rows[0]['phieu_muon_id'] ?? 0);

        // Trừ lại tồn kho đã cộng khi lập phiếu trả này
        $ct_rows = getAll("SELECT sach_id, so_luong, tinh_trang FROM chi_tiet_phieu_tra WHERE phieu_tra_id = $id");
        foreach ($ct_rows as $ct) {
            if ($ct['tinh_trang'] !== 'Mất / Hư hỏng nặng') {
                $s_id  = intval($ct['sach_id']);
                $s_cur = getAll("SELECT so_luong, trang_thai FROM sach WHERE id = $s_id");
                if (!empty($s_cur)) {
                    $new_sl = max(0, intval($s_cur[0]['so_luong']) - intval($ct['so_luong']));
                    $new_st = ($s_cur[0]['trang_thai'] !== 'Sách hỏng')
                        ? (($new_sl <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                        : 'Sách hỏng';
                    update('sach', ['so_luong' => $new_sl, 'trang_thai' => $new_st], "id = $s_id");
                }
            }
        }

        _delete('chi_tiet_phieu_tra', "phieu_tra_id = $id");
        _delete('phieu_tra', "id = $id");

        // Hoàn lại trạng thái Đang mượn / Quá hạn cho phiếu mượn
        if ($pm_id > 0) {
            $pm_info = getAll("SELECT han_tra FROM phieu_muon WHERE id = $pm_id");
            $st_lai  = (!empty($pm_info) && $pm_info[0]['han_tra'] < $today) ? 'Quá hạn' : 'Đang mượn';
            update('phieu_muon', ['trang_thai' => $st_lai], "id = $pm_id");
        }

        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

// Lấy dữ liệu và tìm kiếm phân trang

require_once './template/layout/header.php';
require_once './template/layout/sidebar.php';

$ds_phieu_muon_all = getAll("SELECT id, ho_ten_nguoi_muon, so_dien_thoai_nguoi_muon, ngay_muon, han_tra, trang_thai 
                             FROM phieu_muon 
                             ORDER BY id DESC");

$all_ct_muon = getAll("SELECT ct.phieu_muon_id, ct.sach_id, ct.so_luong, s.ten_sach
                       FROM chi_tiet_phieu_muon ct
                       LEFT JOIN sach s ON ct.sach_id = s.id
                       ORDER BY ct.sach_id ASC");

$map_pm_books = [];
foreach ($all_ct_muon as $row) {
    $map_pm_books[$row['phieu_muon_id']][] = [
        'sach_id'  => intval($row['sach_id']),
        'ten_sach' => $row['ten_sach'] ?? ('Sách #' . $row['sach_id']),
        'so_luong' => intval($row['so_luong'])
    ];
}

// Tìm kiếm & phân trang phiếu trả
$keyword  = trim($_GET['keyword'] ?? '');
$ngay_loc = trim($_GET['ngay_tra'] ?? '');
$where    = "WHERE 1 = 1";

if ($keyword !== '') {
    $kw = addslashes($keyword);
    $where .= " AND (pm.ho_ten_nguoi_muon LIKE '%$kw%' OR pm.so_dien_thoai_nguoi_muon LIKE '%$kw%')";
}

if ($ngay_loc !== '') {
    $nl = addslashes($ngay_loc);
    $where .= " AND pt.ngay_tra = '$nl'";
}

$limit      = 10;
$total_rows = getRow("SELECT pt.id 
                      FROM phieu_tra pt 
                      LEFT JOIN phieu_muon pm ON pt.phieu_muon_id = pm.id 
                      $where");
$total_page = max(1, ceil($total_rows / $limit));

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
if ($page > $total_page) $page = $total_page;

$offset = ($page - 1) * $limit;

$ds_phieu_tra = getAll("SELECT pt.*, pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, pm.ngay_muon, pm.han_tra,
                               COALESCE(SUM(ct.so_luong), 0) AS tong_sach_tra
                        FROM phieu_tra pt
                        LEFT JOIN phieu_muon pm ON pt.phieu_muon_id = pm.id
                        LEFT JOIN chi_tiet_phieu_tra ct ON ct.phieu_tra_id = pt.id
                        $where
                        GROUP BY pt.id
                        ORDER BY pt.id DESC
                        LIMIT $limit OFFSET $offset");

// Lấy chi tiết từng phiếu trả trên trang hiện tại
$map_chi_tiet_tra = [];
if (!empty($ds_phieu_tra)) {
    $pt_ids  = array_column($ds_phieu_tra, 'id');
    $ids_str = implode(',', array_map('intval', $pt_ids));
    $all_ct  = getAll("SELECT ct.phieu_tra_id, ct.sach_id, ct.so_luong, ct.tinh_trang, s.ten_sach 
                       FROM chi_tiet_phieu_tra ct
                       LEFT JOIN sach s ON ct.sach_id = s.id
                       WHERE ct.phieu_tra_id IN ($ids_str)
                       ORDER BY ct.sach_id ASC");
    foreach ($all_ct as $row_ct) {
        $map_chi_tiet_tra[$row_ct['phieu_tra_id']][] = $row_ct;
    }
}


$max_row = getAll("SELECT COALESCE(MAX(id), 0) + 1 AS next_by_max FROM phieu_tra");
$next_id = intval($max_row[0]['next_by_max'] ?? 1);

$status_row = getAll("SHOW TABLE STATUS LIKE 'phieu_tra'");
$ai_id      = intval($status_row[0]['Auto_increment'] ?? ($status_row[0]['AUTO_INCREMENT'] ?? 0));
if ($ai_id > $next_id) {
    $next_id = $ai_id;
}
$next_code = sprintf('PT%03d', $next_id);
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Quản lý phiếu trả</h3>
            <button type="button" class="btn btn-success" onclick="openItemCard('add')">
                <i class="bi bi-plus-circle me-1"></i> Tạo phiếu trả mới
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

            <!-- TÌM KIẾM & LỌC NGÀY TRẢ -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= _HOST_URL ?>/index.php">
                        <input type="hidden" name="module" value="return-book">
                        <input type="hidden" name="action" value="return-books">

                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="keyword" class="form-control" 
                                           placeholder="Nhập tên hoặc SĐT người mượn..." value="<?= htmlspecialchars($keyword) ?>">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-search"></i> Tìm
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <input type="date" name="ngay_tra" class="form-control" 
                                       value="<?= htmlspecialchars($ngay_loc) ?>" 
                                       onchange="this.form.submit()" title="Lọc theo ngày trả">
                            </div>

                            <?php if ($keyword !== '' || $ngay_loc !== ''): ?>
                                <div class="col-md-3">
                                    <a href="<?= _HOST_URL ?>/index.php?module=return-book&action=return-books" 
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
                    <h5 class="mb-0" id="cardTitle">Thông tin phiếu trả</h5>
                    <button type="button" class="btn-close btn-close-white ms-auto" onclick="closeItemCard()"></button>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger d-none mb-3" id="deleteWarningBox">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa phiếu trả này không? Tồn kho và trạng thái phiếu mượn sẽ được hoàn tác!
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action_type" id="card_action_type" value="edit">
                        <input type="hidden" name="id" id="card_id">

                        <div class="row g-3">
                            <!-- Hàng 1: Mã phiếu trả - Phiếu mượn - Ngày trả -->
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Mã phiếu trả</label>
                                <input type="text" class="form-control" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phiếu mượn liên kết <span class="text-danger">*</span></label>
                                <select name="phieu_muon_id" id="card_phieu_muon_id" 
                                        class="form-select editable-field" 
                                        onchange="onSelectPhieuMuon(true)" required>
                                    <option value="">-- Chọn phiếu mượn cần trả --</option>
                                    <?php foreach ($ds_phieu_muon_all as $pm): ?>
                                        <option value="<?= $pm['id'] ?>" 
                                                data-ngay-muon="<?= $pm['ngay_muon'] ?>"
                                                data-han-tra="<?= $pm['han_tra'] ?>"
                                                data-trang-thai="<?= htmlspecialchars($pm['trang_thai']) ?>">
                                            <?= sprintf('PM%03d', $pm['id']) ?> - <?= htmlspecialchars($pm['ho_ten_nguoi_muon']) ?> 
                                            (Mượn: <?= date('d/m/Y', strtotime($pm['ngay_muon'])) ?> | <?= htmlspecialchars($pm['trang_thai']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Ngày trả sách <span class="text-danger">*</span></label>
                                <input type="date" name="ngay_tra" id="card_ngay_tra" 
                                       class="form-control editable-field" 
                                       max="<?= $today ?>" required>
                                <div class="form-text small" id="ngay_tra_hint">Tối đa là hôm nay (<?= date('d/m/Y') ?>)</div>
                            </div>

                            <!-- Hàng 2: Toàn bộ sách của phiếu mượn -->
                            <div class="col-12 mt-4">
                                <label class="form-label fw-semibold mb-2">
                                    <i class="bi bi-journal-check me-1"></i> Toàn bộ sách trả theo phiếu mượn
                                </label>

                                <div class="table-responsive border rounded">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-center" width="110">Mã sách</th>
                                                <th>Tên sách</th>
                                                <th class="text-center" width="130">Số lượng trả</th>
                                                <th class="text-center" width="220">Tình trạng sách khi trả</th>
                                            </tr>
                                        </thead>
                                        <tbody id="bookDetailBody">
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-3">
                                                    Vui lòng chọn phiếu mượn ở trên để hiển thị danh sách sách cần trả.
                                                </td>
                                            </tr>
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

            <!-- BẢNG DANH SÁCH PHIẾU TRẢ -->
            <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="105">Mã phiếu trả</th>
                                <th class="text-center" width="115">Mã phiếu mượn</th>
                                <th>Người mượn</th>
                                <th class="text-center" width="130">SĐT</th>
                                <th class="text-center" width="120">Ngày trả</th>
                                <th class="text-center" width="115">Số sách trả</th>
                                <th class="text-center" width="130">Tình trạng hạn</th>
                                <th class="text-center" width="140">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ds_phieu_tra)): ?>
                                <tr><td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu phiếu trả phù hợp.</td></tr>
                            <?php else: foreach ($ds_phieu_tra as $pt): 
                                $is_late        = (!empty($pt['han_tra']) && $pt['ngay_tra'] > $pt['han_tra']);
                                $pt['chi_tiet'] = $map_chi_tiet_tra[$pt['id']] ?? [];
                                $json_item      = htmlspecialchars(json_encode($pt), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="text-center text-nowrap fw-semibold text-secondary">
                                        <?= sprintf('PT%03d', $pt['id']) ?>
                                    </td>
                                    <td class="text-center text-nowrap fw-semibold text-primary">
                                        <?= sprintf('PM%03d', $pt['phieu_muon_id']) ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($pt['ho_ten_nguoi_muon'] ?? 'Không rõ') ?></td>
                                    <td class="text-center text-nowrap">
                                        <?= !empty($pt['so_dien_thoai_nguoi_muon']) 
                                            ? htmlspecialchars($pt['so_dien_thoai_nguoi_muon']) 
                                            : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td class="text-center text-nowrap"><?= date('d/m/Y', strtotime($pt['ngay_tra'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= intval($pt['tong_sach_tra']) ?> quyển</span>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <?php if ($is_late): ?>
                                            <span class="badge bg-danger">Trả trễ hạn</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Đúng hạn</span>
                                        <?php endif; ?>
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
                        Hiển thị <b><?= count($ds_phieu_tra) ?></b> / <b><?= $total_rows ?></b> phiếu trả (Trang <?= $page ?>/<?= $total_page ?>)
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
    const TODAY_STR    = '<?= $today ?>';
    const PM_BOOKS_MAP = <?= json_encode($map_pm_books, JSON_UNESCAPED_UNICODE) ?>;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Render toàn bộ danh sách sách thuộc phiếu mượn (cố định đầu sách & số lượng, chỉ chọn tình trạng)
    function renderReturnBooks(bookList, isDisabled = false) {
        const tbody = document.getElementById('bookDetailBody');
        tbody.innerHTML = '';

        if (!bookList || bookList.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center text-muted py-3">
                        Vui lòng chọn phiếu mượn ở trên để hiển thị danh sách sách cần trả.
                    </td>
                </tr>
            `;
            return;
        }

        bookList.forEach(item => {
            const tr       = document.createElement('tr');
            const sachCode = 'Sách' + String(item.sach_id).padStart(3, '0');
            const tt       = item.tinh_trang || 'Bình thường';

            tr.innerHTML = `
                <td class="text-center text-secondary fw-semibold">
                    ${sachCode}
                    <input type="hidden" name="sach_id[]" value="${item.sach_id}">
                </td>
                <td class="fw-semibold">${escapeHtml(item.ten_sach)}</td>
                <td class="text-center">
                    <span class="badge bg-primary">${item.so_luong} quyển</span>
                </td>
                <td>
                    <select name="tinh_trang[]" class="form-select form-select-sm editable-field" ${isDisabled ? 'disabled' : ''}>
                        <option value="Bình thường" ${tt === 'Bình thường' ? 'selected' : ''}>Bình thường</option>
                        <option value="Hư hỏng nhẹ" ${tt === 'Hư hỏng nhẹ' ? 'selected' : ''}>Hư hỏng nhẹ</option>
                        <option value="Mất / Hư hỏng nặng" ${tt === 'Mất / Hư hỏng nặng' ? 'selected' : ''}>Mất / Hư hỏng nặng</option>
                    </select>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Khi chọn phiếu mượn: ràng buộc ngày trả và mặc định đổ toàn bộ sách đang mượn
    function onSelectPhieuMuon(autoFillBooks = false) {
        const selectPm = document.getElementById('card_phieu_muon_id');
        const inputTra = document.getElementById('card_ngay_tra');
        const hint     = document.getElementById('ngay_tra_hint');
        const opt      = selectPm.options[selectPm.selectedIndex];

        if (opt && opt.value) {
            const ngayMuon = opt.dataset.ngayMuon || '';
            if (ngayMuon) {
                inputTra.min = ngayMuon;
                if (inputTra.value && inputTra.value < ngayMuon) {
                    inputTra.value = (TODAY_STR >= ngayMuon) ? TODAY_STR : ngayMuon;
                }
                hint.textContent = `Từ ${ngayMuon.split('-').reverse().join('/')} đến tối đa ${TODAY_STR.split('-').reverse().join('/')}`;
            }

            if (autoFillBooks) {
                const books = PM_BOOKS_MAP[opt.value] || [];
                renderReturnBooks(books, false);
            }
        } else {
            inputTra.removeAttribute('min');
            hint.textContent = `Tối đa là hôm nay (${TODAY_STR.split('-').reverse().join('/')})`;
            if (autoFillBooks) {
                renderReturnBooks([], false);
            }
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
        const warnBox    = document.getElementById('deleteWarningBox');
        const actionType = document.getElementById('card_action_type');
        const selectPm   = document.getElementById('card_phieu_muon_id');
        const fields     = document.querySelectorAll('.editable-field');

        warnBox.classList.add('d-none');
        btnSave.classList.add('d-none');
        btnDelete.classList.add('d-none');

        if (mode === 'add') {
            document.getElementById('card_id').value         = '';
            document.getElementById('card_id_display').value = '<?= $next_code ?>';
            selectPm.value                                   = '';
            document.getElementById('card_ngay_tra').value   = TODAY_STR;

            // Chỉ hiện các phiếu mượn chưa trả
            Array.from(selectPm.options).forEach(opt => {
                if (opt.value) {
                    opt.hidden = (opt.dataset.trangThai === 'Đã trả');
                }
            });

            onSelectPhieuMuon(true);

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu trả mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value = 'add';
            fields.forEach(el => el.disabled = false);

            btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Xác nhận trả sách';
            btnSave.className = 'btn btn-success';
        } else if (item) {
            Array.from(selectPm.options).forEach(opt => opt.hidden = false);

            document.getElementById('card_id').value         = item.id;
            document.getElementById('card_id_display').value = 'PT' + String(item.id).padStart(3, '0');
            selectPm.value                                   = item.phieu_muon_id || '';
            document.getElementById('card_ngay_tra').value   = item.ngay_tra || TODAY_STR;

            onSelectPhieuMuon(false);

            const isLocked = (mode === 'view' || mode === 'delete');
            const details  = (item.chi_tiet && item.chi_tiet.length > 0)
                ? item.chi_tiet
                : (PM_BOOKS_MAP[item.phieu_muon_id] || []);

            renderReturnBooks(details, isLocked);

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu trả';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML   = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu trả';
                card.className    = 'card border-warning mb-4 shadow';
                header.className  = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value  = 'edit';
                fields.forEach(el => el.disabled = false);

                btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                btnSave.className = 'btn btn-primary';
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa phiếu trả';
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