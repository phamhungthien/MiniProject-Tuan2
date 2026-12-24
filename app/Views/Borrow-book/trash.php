<?php
/**
 * @var string $keyword
 * @var string $trang_thai
 * @var int    $limit
 * @var array  $ds_phieu_muon
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $today
 */

$form_errors          = session()->getFlashdata('form_errors') ?? [];
$form_mode            = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id              = (int) (session()->getFlashdata('form_id') ?? 0);
$has_filters          = ($keyword !== '' || $trang_thai !== '' || ($limit ?? 10) != 10);
$reopen_item          = null;
$items_map            = [];

$toast_success        = session()->getFlashdata('success');
$toast_error          = session()->getFlashdata('error');
$show_book_trash_link = (bool) session()->getFlashdata('show_book_trash_link');
$toast_msg            = $toast_error ?: $toast_success;
$toast_class          = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>
<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>

<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="mb-0">Phiếu mượn đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('borrows') ?>" class="btn btn-outline-secondary">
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
                    <?php if ($show_book_trash_link): ?>
                        <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-book me-1"></i> Mở Sách đã thu hồi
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

        <!-- TÌM KIẾM, LỌC TRẠNG THÁI & SỐ DÒNG / TRANG (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('borrows/trash') ?>" id="trashFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã (PM001), tên, SĐT hoặc email..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <select name="trang_thai" id="filter_trang_thai" class="form-select">
                                <option value="">-- Tất cả trạng thái --</option>
                                <option value="Đang mượn" <?= $trang_thai === 'Đang mượn' ? 'selected' : '' ?>>Đang mượn</option>
                                <option value="Quá hạn" <?= $trang_thai === 'Quá hạn' ? 'selected' : '' ?>>Quá hạn</option>
                                <option value="Đã trả" <?= $trang_thai === 'Đã trả' ? 'selected' : '' ?>>Đã trả</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="limit" id="filter_limit" class="form-select" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-center gap-2">
                            <a href="<?= base_url('borrows/trash') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu mượn đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Phiếu mượn sẽ quay lại danh sách <b>Quản lý phiếu mượn</b> đang hoạt động.
                    <div class="mt-1 small text-dark" id="restoreStockNote"></div>
                    <div class="mt-1 small text-dark d-none" id="restoreWarningNote"></div>
                </div>

                <div class="alert alert-warning d-none mb-3" id="restoreBlockedBox">
                    <div id="restoreBlockedText"></div>
                    <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-dark mt-2 d-none" id="btnGoBookTrash">
                        <i class="bi bi-book me-1"></i> Mở Sách đã thu hồi
                    </a>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Phiếu mượn và toàn bộ chi tiết sách mượn sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>! Tồn kho sách sẽ <b>không thay đổi</b> (do phiếu chưa trả đã hoàn kho khi thu hồi, hoặc phiếu đã trả trước đó).
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã phiếu</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_nhan_vien">Nhân viên lập phiếu</label>
                        <input type="text" class="form-control" id="card_nhan_vien" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_muon">Ngày mượn</label>
                        <input type="text" class="form-control" id="card_ngay_muon" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_han_tra">Hạn trả</label>
                        <input type="text" class="form-control" id="card_han_tra" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_ho_ten">Họ tên người mượn</label>
                        <input type="text" class="form-control" id="card_ho_ten" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_sdt">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_sdt" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_email">Email</label>
                        <input type="text" class="form-control" id="card_email" disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                        <input type="text" class="form-control" id="card_trang_thai" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_return_info">Phiếu trả liên kết</label>
                        <input type="text" class="form-control" id="card_return_info" disabled>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label fw-semibold mb-2">
                            <i class="bi bi-journal-bookmark me-1"></i> Danh sách sách mượn
                        </label>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tên sách</th>
                                        <th class="text-center" width="210">Tình trạng sách hiện tại</th>
                                        <th class="text-center" width="130">SL mượn</th>
                                    </tr>
                                </thead>
                                <tbody id="card_book_detail_body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('borrows/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" id="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_trang_thai" id="return_trang_thai" value="<?= esc($trang_thai) ?>">
                    <input type="hidden" name="return_limit" id="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" id="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn phiếu mượn này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH PHIẾU MƯỢN ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="95">Mã phiếu</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="115">SĐT</th>
                            <th>Nhân viên lập</th>
                            <th class="text-center" width="105">Ngày mượn</th>
                            <th class="text-center" width="105">Hạn trả</th>
                            <th class="text-center" width="95">Số sách</th>
                            <th class="text-center" width="110">Trạng thái</th>
                            <th class="text-center" width="155">Phiếu trả liên kết</th>
                            <th class="text-center" width="235">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="trashTableBody">
                        <?php if (empty($ds_phieu_muon)): ?>
                            <tr><td colspan="10" class="text-center py-4 text-muted">Không có phiếu mượn nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_phieu_muon as $pm):
                            $pm_id         = (int) $pm['id'];
                            $trang_thai_ht = (string) ($pm['trang_thai_hien_tai'] ?? 'Đang mượn');
                            $badge         = match ($trang_thai_ht) {
                                'Đã trả'  => 'bg-success',
                                'Quá hạn' => 'bg-danger',
                                default   => 'bg-warning text-dark',
                            };

                            $total_ret   = (int) ($pm['return_total'] ?? 0);
                            $active_ret  = (int) ($pm['return_active'] ?? 0);
                            $trash_ret   = (int) ($pm['return_trash'] ?? 0);
                            $can_delete  = ((int) ($pm['can_delete'] ?? 0) === 1);
                            $can_restore = ((int) ($pm['can_restore'] ?? 0) === 1);
                            $blockers    = $pm['restore_blockers'] ?? [];
                            $user_exists = ((int) ($pm['user_exists'] ?? 0) === 1);
                            $user_trash  = ((int) ($pm['user_trash'] ?? 0) === 1);

                            if ($total_ret === 0) {
                                $ret_badge_class = 'bg-secondary';
                                $ret_badge_text  = '0 phiếu trả';
                            } elseif ($active_ret > 0) {
                                $ret_badge_class = 'bg-danger';
                                $ret_badge_text  = $active_ret . ' hoạt động / ' . $total_ret . ' tổng';
                            } else {
                                $ret_badge_class = 'bg-warning text-dark';
                                $ret_badge_text  = $trash_ret . ' phiếu trả đã thu hồi';
                            }

                            $items_map[$pm_id] = $pm;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $pm_id === $form_id) {
                                $reopen_item = $pm;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($pm['ma_phieu'] ?? sprintf('PM%03d', $pm_id)) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($pm['ho_ten_nguoi_muon']) ?></td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['so_dien_thoai_nguoi_muon'])
                                        ? esc($pm['so_dien_thoai_nguoi_muon'])
                                        : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td>
                                    <?php if ($user_exists): ?>
                                        <?= esc($pm['ten_nhan_vien']) ?>
                                        <?php if ($user_trash): ?>
                                            <span class="text-muted small">(Đã thu hồi)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Không rõ</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['ngay_muon']) ? date('d/m/Y', strtotime($pm['ngay_muon'])) : '-' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['han_tra']) ? date('d/m/Y', strtotime($pm['han_tra'])) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= (int) $pm['tong_so_sach'] ?> quyển</span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $badge ?>"><?= esc($trang_thai_ht) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $ret_badge_class ?>"><?= esc($ret_badge_text) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_restore ? 'btn-success' : 'btn-outline-success' ?>"
                                                title="<?= esc($can_restore ? 'Khôi phục' : 'Không thể khôi phục: ' . implode('; ', $blockers)) ?>"
                                                data-action="restore" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_delete ? 'btn-danger' : 'btn-outline-danger' ?>"
                                                title="<?= esc($can_delete ? 'Xóa hẳn' : 'Không thể xóa hẳn vì còn ' . $total_ret . ' phiếu trả liên kết') ?>"
                                                data-action="force_delete" data-id="<?= $pm_id ?>">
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
                    Hiển thị <b><?= count($ds_phieu_muon) ?></b> / <b><?= $total_rows ?></b> phiếu mượn đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="trashPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword']    = $keyword;
                        if ($trang_thai !== '')   $query_params['trang_thai'] = $trang_thai;
                        if (($limit ?? 10) != 10) $query_params['limit']      = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
<div class="modal fade" id="confirmRestoreBorrowModal" tabindex="-1" aria-labelledby="confirmRestoreBorrowLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="confirmRestoreBorrowLabel">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu mượn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn khôi phục phiếu mượn sau về danh sách đang hoạt động?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu:</span> <strong id="modal_restore_ma_phieu">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_restore_ho_ten">-</strong></div>
                    <div><span class="text-muted">Nhân viên lập:</span> <strong id="modal_restore_nhan_vien">-</strong></div>
                    <div><span class="text-muted">Ngày mượn:</span> <strong id="modal_restore_ngay_muon">-</strong></div>
                    <div><span class="text-muted">Hạn trả:</span> <strong id="modal_restore_han_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_restore_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-warning text-dark" id="modal_restore_trang_thai">-</span>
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
<div class="modal fade" id="confirmForceDeleteBorrowModal" tabindex="-1" aria-labelledby="confirmForceDeleteBorrowLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmForceDeleteBorrowLabel">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i> Xác nhận xóa vĩnh viễn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 text-danger fw-semibold">Thao tác này không thể hoàn tác! Phiếu mượn và toàn bộ chi tiết sách mượn sẽ bị xóa vĩnh viễn:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu:</span> <strong id="modal_force_ma_phieu">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_force_ho_ten">-</strong></div>
                    <div><span class="text-muted">Nhân viên lập:</span> <strong id="modal_force_nhan_vien">-</strong></div>
                    <div><span class="text-muted">Ngày mượn:</span> <strong id="modal_force_ngay_muon">-</strong></div>
                    <div><span class="text-muted">Hạn trả:</span> <strong id="modal_force_han_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_force_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-warning text-dark" id="modal_force_trang_thai">-</span>
                    </div>
                    <div class="mt-1">
                        <span class="text-muted">Phiếu trả liên kết:</span>
                        <span class="badge bg-secondary" id="modal_force_return_info">0 phiếu trả</span>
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
                <?php if ($toast_error && $show_book_trash_link): ?>
                    <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-light mt-2">
                        <i class="bi bi-book me-1"></i> Mở Sách đã thu hồi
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
    'filterUrl'  => base_url('borrows/trash/filter'),
    'pageUrl'    => base_url('borrows/trash'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.BORROWS_TRASH_CONFIG = <?= json_encode($trashConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/borrows-trash.js') ?>"></script>
<?= $this->endSection() ?>