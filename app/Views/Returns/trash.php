<?php
/**
 * @var string $keyword
 * @var string $ngay_loc
 * @var int    $limit
 * @var array  $ds_phieu_tra
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $today
 */

$form_errors            = session()->getFlashdata('form_errors') ?? [];
$form_mode              = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id                = (int) (session()->getFlashdata('form_id') ?? 0);
$has_filters            = ($keyword !== '' || $ngay_loc !== '' || ($limit ?? 10) != 10);
$reopen_item            = null;
$items_map              = [];

$toast_success          = session()->getFlashdata('success');
$toast_error            = session()->getFlashdata('error');
$show_borrow_trash_link = (bool) session()->getFlashdata('show_borrow_trash_link');
$toast_msg              = $toast_error ?: $toast_success;
$toast_class            = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>
<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>

<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="mb-0">Phiếu trả đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('returns') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <!-- THÔNG BÁO LỖI / THÀNH CÔNG -->
        <?php if ($toast_error): ?>
            <div class="alert alert-danger fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc($toast_error) ?></div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($show_borrow_trash_link): ?>
                        <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-journal-arrow-up me-1"></i> Mở Phiếu mượn đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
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

        <!-- TÌM KIẾM, LỌC NGÀY TRẢ & SỐ DÒNG / TRANG (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('returns/trash') ?>" id="trashFilterForm" novalidate>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã (PT001, PM001), tên hoặc SĐT..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <input type="date" name="ngay_tra" id="filter_ngay_tra" class="form-control"
                                   value="<?= esc($ngay_loc) ?>" title="Lọc theo ngày trả">
                        </div>

                        <div class="col-md-2">
                            <select name="limit" id="filter_limit" class="form-select" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-center gap-2">
                            <a href="<?= base_url('returns/trash') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none flex-shrink-0" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD XEM CHI TIẾT / XÁC NHẬN KHÔI PHỤC / XÓA HẲN (MẶC ĐỊNH ẨN) -->
        <div class="card border-info mb-4 d-none" id="trashActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu trả đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Phiếu trả sẽ quay lại danh sách <b>Quản lý phiếu trả</b> đang hoạt động.
                    <div class="mt-1 small text-dark" id="restoreStockNote"></div>
                    <div class="mt-1 small text-dark d-none" id="restoreWarningNote"></div>
                </div>

                <div class="alert alert-warning d-none mb-3" id="restoreBlockedBox">
                    <div id="restoreBlockedText"></div>
                    <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-dark mt-2 d-none" id="btnGoBorrowTrash">
                        <i class="bi bi-journal-arrow-up me-1"></i> Mở Phiếu mượn đã thu hồi
                    </a>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Phiếu trả và toàn bộ chi tiết sách trả sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>! Tồn kho sách và trạng thái phiếu mượn sẽ <b>không thay đổi</b> (do đã được hoàn tác khi thu hồi).
                </div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã phiếu trả</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_pm_display">Phiếu mượn liên kết</label>
                        <input type="text" class="form-control" id="card_pm_display" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_ho_ten">Người mượn</label>
                        <input type="text" class="form-control" id="card_ho_ten" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_sdt">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_sdt" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_muon">Ngày mượn / Hạn trả</label>
                        <input type="text" class="form-control" id="card_ngay_muon" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_tra">Ngày trả sách</label>
                        <input type="text" class="form-control" id="card_ngay_tra" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_tinh_trang_han">Tình trạng hạn</label>
                        <input type="text" class="form-control" id="card_tinh_trang_han" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_pm_status">Trạng thái PM liên kết</label>
                        <input type="text" class="form-control" id="card_pm_status" disabled>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label fw-semibold mb-2">
                            <i class="bi bi-journal-check me-1"></i> Danh sách sách trả
                        </label>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="110">Mã sách</th>
                                        <th>Tên sách</th>
                                        <th class="text-center" width="190">Tình trạng kho hiện tại</th>
                                        <th class="text-center" width="110">SL trả</th>
                                        <th class="text-center" width="190">Tình trạng khi trả</th>
                                    </tr>
                                </thead>
                                <tbody id="card_book_detail_body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('returns/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" id="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_ngay_tra" id="return_ngay_tra" value="<?= esc($ngay_loc) ?>">
                    <input type="hidden" name="return_limit" id="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" id="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn phiếu trả này và hiểu thao tác không thể hoàn tác.
                            </label>
                            <div class="invalid-feedback d-none" id="err_confirm_force"></div>
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-success d-none" id="btnRestoreCard">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục
                        </button>

                        <button type="submit" class="btn btn-danger d-none" id="btnForceDeleteCard">
                            <i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn
                        </button>

                        <button type="button" class="btn btn-secondary" data-action="close">
                            Hủy / Đóng
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BẢNG DANH SÁCH PHIẾU TRẢ ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="105">Mã phiếu trả</th>
                            <th class="text-center" width="120">Mã phiếu mượn</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="115">SĐT</th>
                            <th class="text-center" width="110">Ngày trả</th>
                            <th class="text-center" width="100">Số sách trả</th>
                            <th class="text-center" width="120">Tình trạng hạn</th>
                            <th class="text-center" width="150">Tình trạng PM</th>
                            <th class="text-center" width="235">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="trashTableBody">
                        <?php if (empty($ds_phieu_tra)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có phiếu trả nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_phieu_tra as $pt):
                            $pt_id          = (int) $pt['id'];
                            $pm_exists      = ((int) ($pt['pm_exists'] ?? 0) === 1);
                            $has_han_tra    = ((int) ($pt['has_han_tra'] ?? 0) === 1);
                            $is_late        = ((int) ($pt['is_late'] ?? 0) === 1);
                            $can_restore    = ((int) ($pt['can_restore'] ?? 0) === 1);
                            $blockers       = $pt['restore_blockers'] ?? [];
                            $pm_badge_class = (string) ($pt['pm_badge_class'] ?? 'bg-secondary');
                            $pm_badge_text  = (string) ($pt['pm_status_label'] ?? '-');

                            $items_map[$pt_id] = $pt;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $pt_id === $form_id) {
                                $reopen_item = $pt;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($pt['ma_phieu_tra'] ?? sprintf('PT%03d', $pt_id)) ?>
                                </td>

                                <td class="text-center text-nowrap fw-semibold text-primary">
                                    <?= esc($pt['ma_phieu_muon'] ?? sprintf('PM%03d', (int) $pt['phieu_muon_id'])) ?>
                                </td>

                                <td class="fw-semibold">
                                    <?php if ($pm_exists && !empty($pt['ho_ten_nguoi_muon'])): ?>
                                        <?= esc($pt['ho_ten_nguoi_muon']) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Không rõ</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center text-nowrap">
                                    <?= !empty($pt['so_dien_thoai_nguoi_muon'])
                                        ? esc($pt['so_dien_thoai_nguoi_muon'])
                                        : '<span class="text-muted">-</span>' ?>
                                </td>

                                <td class="text-center text-nowrap">
                                    <?= !empty($pt['ngay_tra']) ? date('d/m/Y', strtotime($pt['ngay_tra'])) : '-' ?>
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= (int) $pt['tong_sach_tra'] ?> quyển</span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <?php if (!$has_han_tra): ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php elseif ($is_late): ?>
                                        <span class="badge bg-danger">Trả trễ hạn</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Đúng hạn</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <span class="badge <?= esc($pm_badge_class) ?>"><?= esc($pm_badge_text) ?></span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_restore ? 'btn-success' : 'btn-outline-success' ?>"
                                                title="<?= esc($can_restore ? 'Khôi phục' : 'Không thể khôi phục: ' . implode('; ', $blockers)) ?>"
                                                data-action="restore" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa hẳn"
                                                data-action="force_delete" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-trash-fill me-1"></i> Xóa hẳn
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- THANH PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="trashPaginationInfo">
                    Hiển thị <b><?= count($ds_phieu_tra) ?></b> / <b><?= $total_rows ?></b> phiếu trả đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="trashPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword']  = $keyword;
                        if ($ngay_loc !== '')     $query_params['ngay_tra'] = $ngay_loc;
                        if (($limit ?? 10) != 10) $query_params['limit']    = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN KHÔI PHỤC -->
<div class="modal fade" id="confirmRestoreReturnModal" tabindex="-1" aria-labelledby="confirmRestoreReturnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="confirmRestoreReturnLabel">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu trả
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn khôi phục phiếu trả sau về danh sách đang hoạt động?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu trả:</span> <strong id="modal_restore_ma_phieu_tra">-</strong></div>
                    <div><span class="text-muted">Phiếu mượn liên kết:</span> <strong id="modal_restore_phieu_muon">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_restore_ho_ten">-</strong></div>
                    <div><span class="text-muted">Ngày trả sách:</span> <strong id="modal_restore_ngay_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_restore_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Tình trạng hạn:</span>
                        <span class="badge bg-secondary" id="modal_restore_tinh_trang_han">-</span>
                    </div>
                </div>
                <div class="form-text text-dark mt-2" id="modal_restore_stock_note"></div>
                <div class="form-text text-warning-emphasis mt-1 d-none" id="modal_restore_warning_note"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-success" id="btnConfirmFinalRestore">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN XÓA HẲN -->
<div class="modal fade" id="confirmForceDeleteReturnModal" tabindex="-1" aria-labelledby="confirmForceDeleteReturnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmForceDeleteReturnLabel">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i> Xác nhận xóa vĩnh viễn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 text-danger fw-semibold">Thao tác này không thể hoàn tác! Phiếu trả và toàn bộ chi tiết sách trả sẽ bị xóa vĩnh viễn:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu trả:</span> <strong id="modal_force_ma_phieu_tra">-</strong></div>
                    <div><span class="text-muted">Phiếu mượn liên kết:</span> <strong id="modal_force_phieu_muon">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_force_ho_ten">-</strong></div>
                    <div><span class="text-muted">Ngày trả sách:</span> <strong id="modal_force_ngay_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_force_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Tình trạng hạn:</span>
                        <span class="badge bg-secondary" id="modal_force_tinh_trang_han">-</span>
                    </div>
                    <div class="mt-1">
                        <span class="text-muted">Tình trạng PM:</span>
                        <span class="badge bg-secondary" id="modal_force_pm_status">-</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="btnConfirmFinalForce">
                    <i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn
                </button>
            </div>
        </div>
    </div>
</div>

<!-- TOAST THÔNG BÁO -->
<?php if ($toast_msg): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="flashToast" class="toast align-items-center <?= $toast_class ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <div><?= esc($toast_msg) ?></div>
                <?php if ($toast_error && $show_borrow_trash_link): ?>
                    <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-light mt-2">
                        <i class="bi bi-journal-arrow-up me-1"></i> Mở Phiếu mượn đã thu hồi
                    </a>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$trashConfig = [
    'filterUrl'  => base_url('returns/trash/filter'),
    'pageUrl'    => base_url('returns/trash'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.RETURNS_TRASH_CONFIG = <?= json_encode($trashConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/returns-trash.js') ?>"></script>
<?= $this->endSection() ?>