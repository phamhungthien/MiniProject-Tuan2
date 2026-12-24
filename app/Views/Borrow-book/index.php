<?php
/**
 * @var string $keyword
 * @var string $trang_thai
 * @var int    $limit
 * @var array  $ds_phieu_muon
 * @var array  $ds_users
 * @var array  $ds_sach
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $next_code
 * @var string $today
 * @var string $default_due
 * @var int    $trashed_count
 */

$form_errors     = session()->getFlashdata('form_errors') ?? [];
$form_mode       = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id         = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old         = session()->getFlashdata('form_old');
$form_old        = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count   = (int) ($trashed_count ?? 0);
$has_filters     = ($keyword !== '' || $trang_thai !== '' || ($limit ?? 10) != 10);
$reopen_item     = null;
$items_map       = [];

$toast_success   = session()->getFlashdata('success');
$toast_error     = session()->getFlashdata('error');
$show_trash_link = (bool) session()->getFlashdata('show_trash_link');
$toast_msg       = $toast_error ?: $toast_success;
$toast_class     = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>

<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>
<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Quản lý phiếu mượn</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('borrows/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1" id="trashedCountBadge">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới
            </button>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <!-- THÔNG BÁO LỖI / THÀNH CÔNG -->
        <?php if ($toast_error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= esc($toast_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($toast_success): ?>
            <div class="alert alert-success fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc($toast_success) ?></div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($show_trash_link): ?>
                        <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <div class="alert alert-danger alert-dismissible fade show d-none" id="ajaxErrorAlert">
            <span id="ajaxErrorText"></span>
            <button type="button" class="btn-close" id="btnCloseAjaxError" aria-label="Đóng"></button>
        </div>

        <!-- TÌM KIẾM, LỌC TRẠNG THÁI & SỐ DÒNG / TRANG (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('borrows') ?>" id="borrowFilterForm">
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
                            <a href="<?= base_url('borrows') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none flex-shrink-0" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD THÊM / XEM CHI TIẾT / SỬA / XÁC NHẬN XÓA MỀM (MẶC ĐỊNH ẨN) -->
        <div class="card border-primary mb-4 d-none" id="itemActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu mượn</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-danger d-none mb-3" id="cardInlineError"></div>

                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Phiếu mượn sẽ được chuyển vào mục
                    <a href="<?= base_url('borrows/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và giữ nguyên chi tiết sách để có thể khôi phục lại.
                    <div class="mt-1 small" id="deleteBorrowImpact"></div>
                </div>

                <div class="alert alert-info d-none mb-3" id="returnedLockNotice">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Phiếu này đã trả sách (hoặc đã có phiếu trả liên kết), vì vậy chỉ cho phép chỉnh sửa thông tin người mượn / nhân viên / ngày mượn &amp; hạn trả — trạng thái và danh sách sách được giữ nguyên.
                </div>

                <form method="POST" action="<?= base_url('borrows/handle') ?>" id="borrowActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã phiếu</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_user_id">
                                Nhân viên lập phiếu <span class="text-danger">*</span>
                            </label>
                            <select name="user_id" id="card_user_id" class="form-select editable-field">
                                <option value="">-- Chọn nhân viên --</option>
                                <?php foreach ($ds_users as $u): ?>
                                    <option value="<?= esc($u['id']) ?>">
                                        <?= sprintf('NV%03d', (int) $u['id']) ?> - <?= esc($u['ho_ten']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-none" id="err_user_id"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_ngay_muon">
                                Ngày mượn <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngay_muon" id="card_ngay_muon"
                                   class="form-control editable-field"
                                   max="<?= esc($today) ?>">
                            <div class="invalid-feedback d-none" id="err_ngay_muon"></div>
                            <div class="form-text small" id="ngay_muon_hint">Tối đa là hôm nay (<?= date('d/m/Y', strtotime($today)) ?>)</div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_han_tra">
                                Hạn trả <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="han_tra" id="card_han_tra"
                                   class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_han_tra"></div>
                            <div class="form-text small" id="han_tra_hint">Tối đa 60 ngày kể từ ngày mượn</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_ho_ten_nguoi_muon">
                                Họ tên người mượn <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ho_ten_nguoi_muon" id="card_ho_ten_nguoi_muon" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ho_ten_nguoi_muon"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_sdt_nguoi_muon">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai_nguoi_muon" id="card_sdt_nguoi_muon"
                                   class="form-control editable-field" placeholder="09...">
                            <div class="invalid-feedback d-none" id="err_so_dien_thoai_nguoi_muon"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_email_nguoi_muon">Email người mượn</label>
                            <input type="email" name="email_nguoi_muon" id="card_email_nguoi_muon"
                                   class="form-control editable-field" placeholder="reader@gmail.com">
                            <div class="invalid-feedback d-none" id="err_email_nguoi_muon"></div>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                            <select name="trang_thai" id="card_trang_thai" class="form-select editable-field">
                                <option value="Đang mượn">Đang mượn</option>
                                <option value="Quá hạn">Quá hạn</option>
                                <option value="Đã trả" id="opt_trang_thai_da_tra">Đã trả</option>
                            </select>
                            <div class="invalid-feedback d-none" id="err_trang_thai"></div>
                        </div>

                        <div class="col-12 mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">
                                    <i class="bi bi-journal-bookmark me-1"></i> Danh sách sách mượn <span class="text-danger">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-success" id="btnAddBookRow">
                                    <i class="bi bi-plus-lg"></i> Thêm đầu sách
                                </button>
                            </div>

                            <div class="table-responsive border rounded" id="bookDetailTableWrap">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tên sách</th>
                                            <th class="text-center" width="150">Số lượng mượn</th>
                                            <th class="text-center" width="70">Xóa</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bookDetailBody"></tbody>
                                </table>
                            </div>
                            <div class="invalid-feedback d-none" id="err_chi_tiet"></div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="btnSaveCard">
                            <i class="bi bi-save"></i> Lưu thay đổi
                        </button>

                        <button type="submit" class="btn btn-danger d-none" id="btnDeleteCard">
                            <i class="bi bi-trash"></i> Xác nhận xóa mềm
                        </button>

                        <button type="button" class="btn btn-secondary" data-action="close">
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
                    <tbody id="borrowTableBody">
                        <?php if (empty($ds_phieu_muon)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu phiếu mượn phù hợp.</td></tr>
                        <?php else: foreach ($ds_phieu_muon as $pm):
                            $pm_id         = (int) $pm['id'];
                            $trang_thai_ht = (string) ($pm['trang_thai_hien_tai'] ?? 'Đang mượn');
                            $badge         = match ($trang_thai_ht) {
                                'Đã trả'  => 'bg-success',
                                'Quá hạn' => 'bg-danger',
                                default   => 'bg-warning text-dark',
                            };

                            $items_map[$pm_id] = $pm;
                            if ($form_mode === 'edit' && $form_id > 0 && $pm_id === $form_id) {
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
                                <td><?= esc($pm['ten_nhan_vien'] ?? 'Không rõ') ?></td>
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
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $pm_id ?>">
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
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="borrowPaginationInfo">
                    Hiển thị <b><?= count($ds_phieu_muon) ?></b> / <b><?= $total_rows ?></b> phiếu mượn (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="borrowPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword']    = $keyword;
                        if ($trang_thai !== '')   $query_params['trang_thai'] = $trang_thai;
                        if (($limit ?? 10) != 10) $query_params['limit']      = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN THÊM / CẬP NHẬT -->
<div class="modal fade" id="confirmSaveBorrowModal" tabindex="-1" aria-labelledby="confirmSaveBorrowLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" id="confirmSaveBorrowHeader">
                <h5 class="modal-title" id="confirmSaveBorrowLabel">
                    <i class="bi bi-save me-1"></i> Xác nhận lưu phiếu mượn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="confirmSaveBorrowIntro">Bạn có chắc chắn muốn lưu phiếu mượn này?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu:</span> <strong id="modal_save_ma_phieu">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_save_ho_ten">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_save_sdt">-</strong></div>
                    <div><span class="text-muted">Nhân viên lập:</span> <strong id="modal_save_nhan_vien">-</strong></div>
                    <div><span class="text-muted">Ngày mượn:</span> <strong id="modal_save_ngay_muon">-</strong></div>
                    <div><span class="text-muted">Hạn trả:</span> <strong id="modal_save_han_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_save_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-warning text-dark" id="modal_save_trang_thai">-</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btnConfirmFinalSave">
                    <i class="bi bi-check-lg me-1"></i> Đồng ý lưu
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN THU HỒI (XÓA MỀM) -->
<div class="modal fade" id="confirmDeleteBorrowModal" tabindex="-1" aria-labelledby="confirmDeleteBorrowLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmDeleteBorrowLabel">
                    <i class="bi bi-trash me-1"></i> Xác nhận thu hồi phiếu mượn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Phiếu mượn sau sẽ được chuyển sang mục <b>Đã thu hồi</b> và có thể khôi phục lại:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu:</span> <strong id="modal_del_ma_phieu">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_del_ho_ten">-</strong></div>
                    <div><span class="text-muted">Nhân viên lập:</span> <strong id="modal_del_nhan_vien">-</strong></div>
                    <div><span class="text-muted">Ngày mượn:</span> <strong id="modal_del_ngay_muon">-</strong></div>
                    <div><span class="text-muted">Hạn trả:</span> <strong id="modal_del_han_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_del_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-warning text-dark" id="modal_del_trang_thai">-</span>
                    </div>
                </div>
                <div class="form-text text-danger mt-2 fw-semibold" id="modal_del_impact"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="btnConfirmFinalDelete">
                    <i class="bi bi-trash me-1"></i> Đồng ý thu hồi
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
                <?php if (!$toast_error && $show_trash_link): ?>
                    <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-light mt-2">
                        <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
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
$borrowsConfig = [
    'filterUrl'     => base_url('borrows/filter'),
    'pageUrl'       => base_url('borrows'),
    'loginUrl'      => base_url('login'),
    'today'         => (string) $today,
    'defaultDue'    => (string) $default_due,
    'nextCode'      => (string) $next_code,
    'defaultUserId' => !empty($ds_users) ? (string) $ds_users[0]['id'] : '',
    'books'         => $ds_sach ?? [],
    'items'         => (object) $items_map,
    'formMode'      => $form_mode,
    'formId'        => $form_id,
    'formErrors'    => (object) $form_errors,
    'formOld'       => $form_old,
    'reopenItem'    => $reopen_item,
];
?>
<script>
    window.BORROWS_CONFIG = <?= json_encode($borrowsConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/borrows.js') ?>"></script>
<?= $this->endSection() ?>