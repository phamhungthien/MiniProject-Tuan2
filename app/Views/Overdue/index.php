
<?php

/**
 * @var \CodeIgniter\View\View $this
 * @var array  $ds_qua_han
 * @var string $ov_keyword
 * @var string $ov_mode
 * @var string $ov_state
 * @var int    $ov_limit
 * @var int    $ov_total
 * @var int    $ov_pages
 * @var int    $ov_page
 * @var array  $ds_phat
 * @var string $fn_keyword
 * @var string $fn_trang_thai
 * @var string $fn_loai_phat
 * @var string $fn_tu_ngay
 * @var string $fn_den_ngay
 * @var int    $fn_limit
 * @var int    $fn_total
 * @var int    $fn_pages
 * @var int    $fn_page
 * @var string $active_tab
 * @var array  $stats
 * @var array  $borrow_options
 * @var bool   $can_manage
 * @var string $today
 * @var int    $fine_per_day
 * @var int    $max_renewals
 * @var int    $max_renew_days
 */


$toast_success = session()->getFlashdata('success');
$toast_error   = session()->getFlashdata('error');
$toast_msg     = $toast_error ?: $toast_success;
$toast_class   = $toast_error ? 'text-bg-danger' : 'text-bg-success';

$ovHasFilter = ($ov_keyword !== '' || $ov_mode !== 'qua_han' || $ov_state !== '' || $ov_limit !== 10);
$fnHasFilter = ($fn_keyword !== '' || $fn_trang_thai !== '' || $fn_loai_phat !== '' || $fn_tu_ngay !== '' || $fn_den_ngay !== '' || $fn_limit !== 10);

$ovExportQs = http_build_query(array_filter([
    'type'    => 'overdue',
    'keyword' => $ov_keyword,
    'mode'    => $ov_mode !== 'qua_han' ? $ov_mode : '',
    'state'   => $ov_state,
]));
$fnExportQs = http_build_query(array_filter([
    'type'          => 'fines',
    'fn_keyword'    => $fn_keyword,
    'fn_trang_thai' => $fn_trang_thai,
    'fn_loai_phat'  => $fn_loai_phat,
    'fn_tu_ngay'    => $fn_tu_ngay,
    'fn_den_ngay'   => $fn_den_ngay,
]));

$overdueMap = [];
foreach ($ds_qua_han as $row) {
    $overdueMap[(int) $row['id']] = $row;
}
$finesMap = [];
foreach ($ds_phat as $row) {
    $finesMap[(int) $row['id']] = $row;
}
?>

<?php $this->extend('Layouts/admin') ?>

<?php $this->section('content') ?>

<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="mb-0">Thống kê quá hạn &amp; Xử lý phạt / Gia hạn</h3>
            <small class="text-muted">
                Mức phạt quá hạn: <b><?= number_format($fine_per_day, 0, ',', '.') ?>đ/ngày</b> &bull;
                Gia hạn tối đa: <b><?= $max_renewals ?> lần</b> (mỗi lần ≤ <?= $max_renew_days ?> ngày)
            </small>
        </div>
        <button type="button" class="btn btn-danger" data-action="open-manual-fine">
            <i class="bi bi-receipt-cutoff me-1"></i> Lập phiếu phạt mới
        </button>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <?php if ($toast_error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= esc($toast_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($toast_success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc($toast_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="alert alert-danger alert-dismissible fade show d-none" id="ajaxErrorAlert">
            <span id="ajaxErrorText"></span>
            <button type="button" class="btn-close" id="btnCloseAjaxError" aria-label="Đóng"></button>
        </div>

        <!-- 4 THẺ KPI -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card border-danger shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Phiếu quá hạn chưa trả</div>
                            <div class="fs-4 fw-bold text-danger" id="kpi_overdue_count"><?= (int) $stats['overdue_count'] ?></div>
                        </div>
                        <i class="bi bi-clock-history fs-1 text-danger opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-warning shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Tổng quyển sách quá hạn</div>
                            <div class="fs-4 fw-bold text-warning-emphasis" id="kpi_overdue_books"><?= (int) $stats['overdue_books'] ?></div>
                        </div>
                        <i class="bi bi-book fs-1 text-warning opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Tiền phạt chưa thu</div>
                            <div class="fs-4 fw-bold text-primary" id="kpi_unpaid_amount"><?= number_format((float) $stats['unpaid_amount'], 0, ',', '.') ?>đ</div>
                        </div>
                        <i class="bi bi-hourglass-split fs-1 text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Tiền phạt đã thu</div>
                            <div class="fs-4 fw-bold text-success" id="kpi_paid_amount"><?= number_format((float) $stats['paid_amount'], 0, ',', '.') ?>đ</div>
                        </div>
                        <i class="bi bi-cash-stack fs-1 text-success opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABS -->
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $active_tab === 'overdue' ? 'active' : '' ?>" id="tab-overdue-btn" type="button" data-tab="overdue">
                    <i class="bi bi-exclamation-triangle me-1"></i> Sách quá hạn &amp; Gia hạn
                    <span class="badge bg-danger ms-1" id="badge_overdue_tab"><?= (int) $stats['overdue_count'] ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $active_tab === 'fines' ? 'active' : '' ?>" id="tab-fines-btn" type="button" data-tab="fines">
                    <i class="bi bi-receipt me-1"></i> Danh sách phiếu phạt
                    <span class="badge bg-primary ms-1" id="badge_fines_tab"><?= (int) $stats['active_fines'] ?></span>
                </button>
            </li>
        </ul>

        <!-- PANE 1: QUÁ HẠN & GIA HẠN -->
        <div id="pane-overdue" class="<?= $active_tab === 'overdue' ? '' : 'd-none' ?>">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="<?= base_url('overdue') ?>" id="overdueFilterForm" novalidate>
                        <div class="row g-2 align-items-center">
                            <div class="col-lg-4 col-md-12">
                                <div class="input-group">
                                    <input type="text" name="keyword" id="ov_keyword" class="form-control"
                                           placeholder="Mã PM, tên, SĐT hoặc email..." value="<?= esc($ov_keyword) ?>" autocomplete="off">
                                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Tìm</button>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <select name="mode" id="ov_mode" class="form-select">
                                    <option value="qua_han" <?= $ov_mode === 'qua_han' ? 'selected' : '' ?>>Quá hạn chưa trả</option>
                                    <option value="tra_tre" <?= $ov_mode === 'tra_tre' ? 'selected' : '' ?>>Đã trả trễ</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <select name="state" id="ov_state" class="form-select">
                                    <option value="">-- Mọi trạng thái --</option>
                                    <option value="chua_phat" <?= $ov_state === 'chua_phat' ? 'selected' : '' ?>>Chưa lập phạt</option>
                                    <option value="co_phat_chua_thu" <?= $ov_state === 'co_phat_chua_thu' ? 'selected' : '' ?>>Có phạt chưa thu</option>
                                    <option value="da_xu_ly_phat" <?= $ov_state === 'da_xu_ly_phat' ? 'selected' : '' ?>>Đã xử lý phạt</option>
                                    <option value="con_gia_han" <?= $ov_state === 'con_gia_han' ? 'selected' : '' ?>>Còn lượt gia hạn</option>
                                    <option value="het_gia_han" <?= $ov_state === 'het_gia_han' ? 'selected' : '' ?>>Hết lượt gia hạn</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <select name="limit" id="ov_limit" class="form-select">
                                    <option value="10" <?= $ov_limit === 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                    <option value="25" <?= $ov_limit === 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                    <option value="50" <?= $ov_limit === 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                                </select>
                            </div>
                            <div class="col-lg-2 d-flex gap-2 align-items-center">
                                <a href="<?= base_url('overdue') ?>" class="btn btn-outline-danger <?= $ovHasFilter ? '' : 'd-none' ?>" id="btnResetOverdue">
                                    <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                </a>
                                <span class="spinner-border spinner-border-sm text-primary d-none" id="ovSpinner" role="status"></span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
                            <a href="<?= base_url('overdue/export-excel?' . $ovExportQs) ?>" class="btn btn-sm btn-success" id="btnExportOverdueExcel">
                                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel quá hạn
                            </a>
                            <a href="<?= base_url('overdue/export-word?' . $ovExportQs) ?>" class="btn btn-sm btn-outline-primary" id="btnExportOverdueWord">
                                <i class="bi bi-file-earmark-word me-1"></i> Xuất Word tổng hợp
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="90">Mã PM</th>
                                <th>Người mượn</th>
                                <th class="text-center" width="110">SĐT</th>
                                <th>Sách mượn</th>
                                <th class="text-center" width="105">Hạn trả</th>
                                <th class="text-center" width="100">Quá hạn</th>
                                <th class="text-end" width="120">Phạt dự kiến</th>
                                <th class="text-center" width="90">Gia hạn</th>
                                <th class="text-center" width="125">Phiếu phạt</th>
                                <th class="text-center" width="190">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="overdueTableBody">
                            <?php if (empty($ds_qua_han)): ?>
                                <tr><td colspan="10" class="text-center py-4 text-muted">Không có phiếu mượn phù hợp.</td></tr>
                            <?php else: foreach ($ds_qua_han as $row):
                                $pmId = (int) $row['id'];
                                $fineBadge = $row['unpaid_fines'] > 0
                                    ? '<span class="badge bg-danger">' . $row['unpaid_fines'] . ' chưa thu</span>'
                                    : ($row['total_fines'] > 0
                                        ? '<span class="badge bg-success">Đã xử lý</span>'
                                        : '<span class="badge bg-secondary">Chưa lập</span>');
                            ?>
                                <tr>
                                    <td class="text-center fw-semibold text-primary"><?= esc($row['ma_pm_hien_thi']) ?></td>
                                    <td class="fw-semibold"><?= esc($row['ho_ten_nguoi_muon']) ?></td>
                                    <td class="text-center text-nowrap"><?= esc($row['so_dien_thoai_nguoi_muon'] ?: '-') ?></td>
                                    <td class="small"><?= esc($row['books_summary'] ?: '-') ?></td>
                                    <td class="text-center text-nowrap">
                                        <?= esc(date('d/m/Y', strtotime($row['han_tra']))) ?>
                                        <?php if ($row['is_returned'] && !empty($row['max_ngay_tra'])): ?>
                                            <div class="small text-muted">Trả: <?= esc(date('d/m/Y', strtotime($row['max_ngay_tra']))) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap"><span class="badge bg-danger"><?= (int) $row['so_ngay_qua_han'] ?> ngày</span></td>
                                    <td class="text-end fw-semibold text-danger text-nowrap"><?= number_format((float) $row['tien_phat_du_kien'], 0, ',', '.') ?>đ</td>
                                    <td class="text-center">
                                        <span class="badge <?= $row['so_lan_gia_han'] >= $row['max_gia_han'] ? 'bg-secondary' : 'bg-info text-dark' ?>">
                                            <?= (int) $row['so_lan_gia_han'] ?>/<?= (int) $row['max_gia_han'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center"><?= $fineBadge ?></td>
                                    <td class="text-center text-nowrap">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết & lịch sử" data-action="detail" data-id="<?= $pmId ?>"><i class="bi bi-eye"></i></button>
                                            <?php if ($row['can_renew']): ?>
                                                <button type="button" class="btn btn-sm btn-warning" title="Gia hạn hạn trả" data-action="renew" data-id="<?= $pmId ?>"><i class="bi bi-calendar-plus"></i></button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-danger" title="Lập phiếu phạt" data-action="create-fine" data-id="<?= $pmId ?>"><i class="bi bi-receipt"></i></button>
                                            <a href="<?= base_url('overdue/export-word?type=notice&pm_id=' . $pmId) ?>" class="btn btn-sm btn-outline-primary" title="Xuất thông báo Word"><i class="bi bi-file-earmark-word"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted small" id="overduePaginationInfo">
                        Hiển thị <b><?= count($ds_qua_han) ?></b> / <b><?= $ov_total ?></b> phiếu (Trang <?= $ov_page ?>/<?= $ov_pages ?>)
                    </div>
                    <nav><ul class="pagination pagination-sm mb-0" id="overduePaginationNav">
                        <li class="page-item <?= $ov_page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="#" data-ov-page="<?= max(1, $ov_page - 1) ?>"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        <?php for ($i = 1; $i <= $ov_pages; $i++): ?>
                            <li class="page-item <?= $i === $ov_page ? 'active' : '' ?>">
                                <a class="page-link" href="#" data-ov-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $ov_page >= $ov_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="#" data-ov-page="<?= min($ov_pages, $ov_page + 1) ?>"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul></nav>
                </div>
            </div>
        </div>

        <!-- PANE 2: DANH SÁCH PHIẾU PHẠT -->
        <div id="pane-fines" class="<?= $active_tab === 'fines' ? '' : 'd-none' ?>">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="<?= base_url('overdue') ?>" id="fineFilterForm" novalidate>
                        <input type="hidden" name="tab" value="fines">
                        <div class="row g-2 align-items-center">
                            <div class="col-lg-3 col-md-6">
                                <div class="input-group">
                                    <input type="text" name="fn_keyword" id="fn_keyword" class="form-control"
                                           placeholder="Mã PP, mã PM, tên, SĐT..." value="<?= esc($fn_keyword) ?>" autocomplete="off">
                                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Tìm</button>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <select name="fn_trang_thai" id="fn_trang_thai" class="form-select">
                                    <option value="">-- Trạng thái --</option>
                                    <option value="Chưa thu" <?= $fn_trang_thai === 'Chưa thu' ? 'selected' : '' ?>>Chưa thu</option>
                                    <option value="Đã thu" <?= $fn_trang_thai === 'Đã thu' ? 'selected' : '' ?>>Đã thu</option>
                                    <option value="Miễn giảm" <?= $fn_trang_thai === 'Miễn giảm' ? 'selected' : '' ?>>Miễn giảm</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <select name="fn_loai_phat" id="fn_loai_phat" class="form-select">
                                    <option value="">-- Loại phạt --</option>
                                    <option value="Quá hạn" <?= $fn_loai_phat === 'Quá hạn' ? 'selected' : '' ?>>Quá hạn</option>
                                    <option value="Hư hỏng" <?= $fn_loai_phat === 'Hư hỏng' ? 'selected' : '' ?>>Hư hỏng</option>
                                    <option value="Mất sách" <?= $fn_loai_phat === 'Mất sách' ? 'selected' : '' ?>>Mất sách</option>
                                    <option value="Khác" <?= $fn_loai_phat === 'Khác' ? 'selected' : '' ?>>Khác</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <input type="date" name="fn_tu_ngay" id="fn_tu_ngay" class="form-control" value="<?= esc($fn_tu_ngay) ?>" title="Từ ngày lập">
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <input type="date" name="fn_den_ngay" id="fn_den_ngay" class="form-control" value="<?= esc($fn_den_ngay) ?>" title="Đến ngày lập">
                            </div>
                            <div class="col-lg-1 col-md-4">
                                <select name="fn_limit" id="fn_limit" class="form-select" title="Số dòng">
                                    <option value="10" <?= $fn_limit === 10 ? 'selected' : '' ?>>10</option>
                                    <option value="25" <?= $fn_limit === 25 ? 'selected' : '' ?>>25</option>
                                    <option value="50" <?= $fn_limit === 50 ? 'selected' : '' ?>>50</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top align-items-center">
                            <a href="<?= base_url('overdue/export-excel?' . $fnExportQs) ?>" class="btn btn-sm btn-success" id="btnExportFineExcel">
                                <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel phiếu phạt
                            </a>
                            <a href="<?= base_url('overdue?tab=fines') ?>" class="btn btn-sm btn-outline-danger <?= $fnHasFilter ? '' : 'd-none' ?>" id="btnResetFine">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none" id="fnSpinner" role="status"></span>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="90">Mã PP</th>
                                <th class="text-center" width="90">Mã PM</th>
                                <th>Người mượn</th>
                                <th class="text-center" width="100">Loại phạt</th>
                                <th class="text-end" width="120">Số tiền</th>
                                <th class="text-center" width="105">Trạng thái</th>
                                <th>Lý do / Ghi chú</th>
                                <th class="text-center" width="105">Ngày thu</th>
                                <th class="text-center" width="180">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="fineTableBody">
                            <?php if (empty($ds_phat)): ?>
                                <tr><td colspan="9" class="text-center py-4 text-muted">Chưa có phiếu phạt nào phù hợp.</td></tr>
                            <?php else: foreach ($ds_phat as $f):
                                $fId = (int) $f['id'];
                                $stBadge = match ($f['trang_thai']) {
                                    'Đã thu'    => 'bg-success',
                                    'Miễn giảm' => 'bg-info text-dark',
                                    default     => 'bg-warning text-dark',
                                };
                            ?>
                                <tr>
                                    <td class="text-center fw-semibold text-secondary"><?= esc($f['ma_pp']) ?></td>
                                    <td class="text-center fw-semibold text-primary"><?= esc($f['ma_pm_hien_thi']) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($f['ho_ten_nguoi_muon']) ?></div>
                                        <small class="text-muted"><?= esc($f['so_dien_thoai_nguoi_muon'] ?: '-') ?></small>
                                    </td>
                                    <td class="text-center"><span class="badge bg-secondary"><?= esc($f['loai_phat']) ?></span></td>
                                    <td class="text-end fw-semibold text-danger text-nowrap"><?= number_format((float) $f['so_tien_phat'], 0, ',', '.') ?>đ</td>
                                    <td class="text-center"><span class="badge <?= $stBadge ?>"><?= esc($f['trang_thai']) ?></span></td>
                                    <td class="small">
                                        <?= esc($f['ly_do'] ?: '-') ?>
                                        <?php if (!empty($f['ghi_chu'])): ?>
                                            <div class="text-muted fst-italic"><?= esc($f['ghi_chu']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap"><?= !empty($f['ngay_thu']) ? esc(date('d/m/Y', strtotime($f['ngay_thu']))) : '-' ?></td>
                                    <td class="text-center text-nowrap">
                                        <div class="d-flex justify-content-center gap-1">
                                            <?php if ($f['trang_thai'] === 'Chưa thu'): ?>
                                                <button type="button" class="btn btn-sm btn-success" title="Xác nhận đã thu" data-action="collect-fine" data-id="<?= $fId ?>"><i class="bi bi-check2-circle"></i></button>
                                                <?php if ($can_manage): ?>
                                                    <button type="button" class="btn btn-sm btn-info text-white" title="Miễn giảm phạt" data-action="waive-fine" data-id="<?= $fId ?>"><i class="bi bi-slash-circle"></i></button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <a href="<?= base_url('overdue/export-word?type=fine&fine_id=' . $fId) ?>" class="btn btn-sm btn-outline-primary" title="Xuất biên bản Word"><i class="bi bi-file-earmark-word"></i></a>
                                            <?php if ($can_manage): ?>
                                                <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm phiếu phạt" data-action="delete-fine" data-id="<?= $fId ?>"><i class="bi bi-trash"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted small" id="finePaginationInfo">
                        Hiển thị <b><?= count($ds_phat) ?></b> / <b><?= $fn_total ?></b> phiếu phạt (Trang <?= $fn_page ?>/<?= $fn_pages ?>)
                    </div>
                    <nav><ul class="pagination pagination-sm mb-0" id="finePaginationNav">
                        <li class="page-item <?= $fn_page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="#" data-fn-page="<?= max(1, $fn_page - 1) ?>"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        <?php for ($i = 1; $i <= $fn_pages; $i++): ?>
                            <li class="page-item <?= $i === $fn_page ? 'active' : '' ?>">
                                <a class="page-link" href="#" data-fn-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $fn_page >= $fn_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="#" data-fn-page="<?= min($fn_pages, $fn_page + 1) ?>"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul></nav>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL GIA HẠN -->
<div class="modal fade" id="renewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('overdue/handle') ?>" class="modal-content" id="renewForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="renew">
            <input type="hidden" name="active_tab" value="overdue">
            <input type="hidden" name="phieu_muon_id" id="renew_pm_id">

            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-calendar-plus me-1"></i> Gia hạn phiếu mượn</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded bg-body-tertiary p-2 small mb-3">
                    <div>Mã phiếu: <strong id="renew_code">-</strong> &bull; Đã gia hạn: <strong id="renew_count_text">-</strong></div>
                    <div>Người mượn: <strong id="renew_borrower">-</strong></div>
                    <div>Hạn trả hiện tại: <strong class="text-danger" id="renew_old_due">-</strong></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="renew_han_tra_moi">Hạn trả mới <span class="text-danger">*</span></label>
                    <input type="date" name="han_tra_moi" id="renew_han_tra_moi" class="form-control">
                    <div class="form-text" id="renew_days_preview">Tối đa <?= $max_renew_days ?> ngày kể từ hôm nay hoặc hạn cũ (ngày nào lớn hơn).</div>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="renew_ly_do">Lý do gia hạn</label>
                    <input type="text" name="ly_do" id="renew_ly_do" class="form-control" maxlength="255" placeholder="VD: Sinh viên xin gia hạn để ôn thi...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-warning"><i class="bi bi-check-lg me-1"></i> Xác nhận gia hạn</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL LẬP PHIẾU PHẠT -->
<div class="modal fade" id="createFineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('overdue/handle') ?>" class="modal-content" id="createFineForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="create_fine">
            <input type="hidden" name="active_tab" value="fines">
            <input type="hidden" name="phieu_muon_id" id="cf_pm_id_hidden">

            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-receipt-cutoff me-1"></i> Lập phiếu phạt</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2 small d-none" id="cf_inline_error"></div>
                <div class="mb-3 d-none" id="cf_pm_select_wrap">
                    <label class="form-label fw-semibold" for="cf_pm_select">Chọn phiếu mượn <span class="text-danger">*</span></label>
                    <select id="cf_pm_select" class="form-select">
                        <option value="">-- Chọn phiếu mượn --</option>
                        <?php foreach ($borrow_options as $b): ?>
                            <option value="<?= (int) $b['id'] ?>">
                                <?= esc($b['ma_pm_hien_thi'] . ' - ' . $b['ho_ten_nguoi_muon'] . ' (' . $b['trang_thai'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="border rounded bg-body-tertiary p-2 small mb-3" id="cf_borrow_info">
                    <div>Mã phiếu: <strong id="cf_code">-</strong> &bull; Quá hạn: <strong class="text-danger" id="cf_overdue_days">0 ngày</strong></div>
                    <div>Người mượn: <strong id="cf_borrower">-</strong></div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="cf_loai_phat">Loại phạt <span class="text-danger">*</span></label>
                    <select name="loai_phat" id="cf_loai_phat" class="form-select">
                        <option value="Quá hạn">Quá hạn (tự tính theo số ngày)</option>
                        <option value="Hư hỏng">Hư hỏng sách</option>
                        <option value="Mất sách">Mất sách</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>

                <div class="alert alert-warning small py-2 mb-3" id="cf_auto_amount_box">
                    Tiền phạt tự động: <strong id="cf_auto_amount_text">0đ</strong>
                    <span class="text-muted">(<?= number_format($fine_per_day, 0, ',', '.') ?>đ/ngày, server tự tính lại khi lưu)</span>
                </div>

                <div class="mb-3 d-none" id="cf_so_tien_wrap">
                    <label class="form-label fw-semibold" for="cf_so_tien_phat">Số tiền phạt (VNĐ) <span class="text-danger">*</span></label>
                    <input type="number" name="so_tien_phat" id="cf_so_tien_phat" class="form-control" min="1000" step="1000" placeholder="VD: 50000">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="cf_ly_do">Lý do phạt</label>
                    <input type="text" name="ly_do" id="cf_ly_do" class="form-control" maxlength="255" placeholder="Để trống nếu phạt quá hạn tự động...">
                </div>

                <div>
                    <label class="form-label fw-semibold" for="cf_ghi_chu">Ghi chú thêm</label>
                    <input type="text" name="ghi_chu" id="cf_ghi_chu" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-save me-1"></i> Lập phiếu phạt</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL THU PHẠT -->
<div class="modal fade" id="collectFineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('overdue/handle') ?>" class="modal-content" id="collectFineForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="collect_fine">
            <input type="hidden" name="active_tab" value="fines">
            <input type="hidden" name="fine_id" id="col_fine_id">

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-1"></i> Xác nhận đã thu tiền phạt</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded bg-body-tertiary p-2 small mb-3">
                    <div>Mã phiếu phạt: <strong id="col_ma_pp">-</strong> &bull; Mã PM: <strong id="col_ma_pm">-</strong></div>
                    <div>Người mượn: <strong id="col_borrower">-</strong></div>
                    <div>Số tiền cần thu: <strong class="text-danger fs-6" id="col_amount">-</strong></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="col_ngay_thu">Ngày thu <span class="text-danger">*</span></label>
                    <input type="date" name="ngay_thu" id="col_ngay_thu" class="form-control" value="<?= esc($today) ?>">
                </div>
                <div>
                    <label class="form-label fw-semibold" for="col_ghi_chu">Ghi chú</label>
                    <input type="text" name="ghi_chu" id="col_ghi_chu" class="form-control" maxlength="255" placeholder="VD: Đã thu tiền mặt tại quầy...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Xác nhận thu tiền</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL MIỄN GIẢM PHẠT (QTV / SUPER_ADMIN) -->
<div class="modal fade" id="waiveFineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('overdue/handle') ?>" class="modal-content" id="waiveFineForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="waive_fine">
            <input type="hidden" name="active_tab" value="fines">
            <input type="hidden" name="fine_id" id="waive_fine_id">

            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-slash-circle me-1"></i> Miễn giảm phiếu phạt</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded bg-body-tertiary p-2 small mb-3">
                    <div>Mã phiếu phạt: <strong id="waive_ma_pp">-</strong></div>
                    <div>Người mượn: <strong id="waive_borrower">-</strong> &bull; Số tiền: <strong id="waive_amount">-</strong></div>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="waive_ghi_chu">Lý do miễn giảm <span class="text-danger">*</span></label>
                    <input type="text" name="ghi_chu" id="waive_ghi_chu" class="form-control" maxlength="255" placeholder="VD: Sinh viên có xác nhận bệnh viện...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-info text-white">Xác nhận miễn giảm</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL XÓA MỀM PHẠT (QTV / SUPER_ADMIN) -->
<div class="modal fade" id="deleteFineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('overdue/handle') ?>" class="modal-content border-danger" id="deleteFineForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="delete_fine">
            <input type="hidden" name="active_tab" value="fines">
            <input type="hidden" name="fine_id" id="del_fine_id">

            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash me-1"></i> Xác nhận xóa mềm phiếu phạt</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Phiếu phạt này sẽ được chuyển sang trạng thái xóa mềm (<code>deleted_at = 1</code>):</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div>Mã phiếu phạt: <strong id="del_ma_pp">-</strong></div>
                    <div>Người mượn: <strong id="del_borrower">-</strong></div>
                    <div>Số tiền: <strong id="del_amount">-</strong> &bull; Trạng thái: <strong id="del_status">-</strong></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-danger">Đồng ý xóa</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CHI TIẾT & LỊCH SỬ -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn &amp; lịch sử xử lý</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-4" id="detail_loading"><span class="spinner-border text-primary"></span></div>
                <div class="alert alert-danger d-none" id="detail_error"></div>
                <div class="d-none" id="detail_content">
                    <div class="border rounded bg-body-tertiary p-2 small mb-3">
                        <div>Mã PM: <strong id="detail_ma_pm">-</strong> &bull; Trạng thái: <span class="badge bg-danger" id="detail_status">-</span></div>
                        <div>Người mượn: <strong id="detail_borrower">-</strong> &bull; SĐT: <strong id="detail_phone">-</strong></div>
                        <div>Thời gian mượn: <strong id="detail_dates">-</strong></div>
                    </div>

                    <h6 class="fw-semibold">Sách trong phiếu</h6>
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light"><tr><th>Mã sách</th><th>Tên sách</th><th class="text-center" width="80">SL</th></tr></thead>
                        <tbody id="detail_books_body"></tbody>
                    </table>

                    <h6 class="fw-semibold">Lịch sử gia hạn</h6>
                    <table class="table table-sm table-bordered mb-3">
                        <thead class="table-light"><tr><th>Mã GH</th><th>Hạn cũ → Mới</th><th>Số ngày</th><th>Lý do</th><th>Nhân viên</th></tr></thead>
                        <tbody id="detail_renew_body"></tbody>
                    </table>

                    <h6 class="fw-semibold">Lịch sử phiếu phạt</h6>
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>Mã PP</th><th>Loại</th><th class="text-end">Số tiền</th><th>Trạng thái</th><th>Lý do</th></tr></thead>
                        <tbody id="detail_fine_body"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" class="btn btn-outline-primary me-auto" id="detail_word_link">
                    <i class="bi bi-file-earmark-word me-1"></i> Xuất thông báo Word
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<?php if ($toast_msg): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="flashToast" class="toast align-items-center <?= $toast_class ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"><?= esc($toast_msg) ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$overdueConfig = [
    'activeTab'      => $active_tab,
    'pageUrl'        => base_url('overdue'),
    'filterUrl'      => base_url('overdue/filter'),
    'fineFilterUrl'  => base_url('overdue/fines/filter'),
    'detailUrlBase'  => base_url('overdue/detail/'),
    'exportExcelUrl' => base_url('overdue/export-excel'),
    'exportWordUrl'  => base_url('overdue/export-word'),
    'loginUrl'       => base_url('login'),
    'canManage'      => $can_manage,
    'today'          => $today,
    'finePerDay'     => $fine_per_day,
    'maxRenewDays'   => $max_renew_days,
    'overdueItems'   => (object) $overdueMap,
    'fineItems'      => (object) $finesMap,
];
?>
<script>window.OVERDUE_CONFIG = <?= json_encode($overdueConfig, $jsFlags) ?>;</script>
<script src="<?= base_url('assets/js/overdue.js') ?>"></script>
<?php $this->endSection() ?>