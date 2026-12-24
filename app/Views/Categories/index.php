<?php
/**
 * @var string $keyword
 * @var int    $limit
 * @var array  $ds_the_loai
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $next_code
 * @var int    $trashed_count
 */

$form_errors   = session()->getFlashdata('form_errors') ?? [];
$form_mode     = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id       = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old       = session()->getFlashdata('form_old');
$form_old      = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count = (int) ($trashed_count ?? 0);
$has_filters   = ($keyword !== '' || ($limit ?? 10) != 10);
$reopen_item   = null;
$items_map     = [];

$toast_success = session()->getFlashdata('success');
$toast_error   = session()->getFlashdata('error');
$toast_msg     = $toast_error ?: $toast_success;
$toast_class   = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>
<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>
<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Quản lý thể loại sách</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('categories/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Thêm thể loại mới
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
                    <?php if (session()->getFlashdata('show_trash_link')): ?>
                        <a href="<?= base_url('categories/trash') ?>" class="btn btn-sm btn-outline-danger">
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

        <!-- TÌM KIẾM (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('categories') ?>" id="categoryFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã TL hoặc tên thể loại sách..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <select name="limit" id="filter_limit" class="form-select filter-auto" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-center gap-2">
                            <a href="<?= base_url('categories') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD THÊM / XEM CHI TIẾT / SỬA / XÁC NHẬN XÓA MỀM -->
        <div class="card border-primary mb-4 d-none" id="itemActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin thể loại</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Thể loại này sẽ được chuyển vào mục
                    <a href="<?= base_url('categories/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và có thể khôi phục lại. Toàn bộ sách đang gắn sẽ <b>không bị xóa hay ảnh hưởng</b>!
                    <div class="mt-1 small" id="deleteBookImpact"></div>
                </div>

                <form method="POST" action="<?= base_url('categories/handle') ?>" id="categoryActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_id_display">Mã thể loại</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-6" id="col_ten_the_loai">
                            <label class="form-label fw-semibold" for="card_ten_the_loai">
                                Tên thể loại sách <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ten_the_loai" id="card_ten_the_loai" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ten_the_loai"></div>
                        </div>

                        <div class="col-md-3" id="col_so_dau_sach">
                            <label class="form-label fw-semibold" for="card_so_dau_sach">Số đầu sách hiện có</label>
                            <input type="text" class="form-control" id="card_so_dau_sach" disabled>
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
                    <tbody id="categoryTableBody">
                        <?php if (empty($ds_the_loai)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">Không có dữ liệu thể loại phù hợp.</td></tr>
                        <?php else: foreach ($ds_the_loai as $tl):
                            $tl_id       = (int) $tl['id'];
                            $so_dau_sach = (int) ($tl['so_dau_sach'] ?? 0);
                            $badge_class = ($so_dau_sach > 0) ? 'bg-info text-dark' : 'bg-secondary';
                            $ma_tl       = !empty($tl['ma_tl']) ? $tl['ma_tl'] : sprintf('TL%03d', $tl_id);

                            $items_map[$tl_id] = $tl;
                            if ($form_mode === 'edit' && $form_id > 0 && $tl_id === $form_id) {
                                $reopen_item = $tl;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($ma_tl) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($tl['ten_the_loai']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $badge_class ?>"><?= $so_dau_sach ?> đầu sách</span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $tl_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $tl_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $tl_id ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="categoryPaginationInfo">
                    Hiển thị <b><?= count($ds_the_loai) ?></b> / <b><?= $total_rows ?></b> thể loại (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="categoryPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword'] = $keyword;
                        if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('categories') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('categories') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('categories') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN XÓA MỀM -->
<div class="modal fade" id="confirmSoftDeleteModal" tabindex="-1" aria-labelledby="confirmSoftDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmSoftDeleteLabel">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Xác nhận thu hồi thể loại sách
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn chuyển thể loại sau sang mục <strong>Đã thu hồi</strong> không?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã TL:</span> <strong id="modal_del_ma_tl">-</strong></div>
                    <div><span class="text-muted">Tên thể loại:</span> <strong id="modal_del_ten_the_loai">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Số đầu sách hiện có:</span>
                        <span class="badge bg-secondary" id="modal_del_so_dau_sach">0 đầu sách</span>
                    </div>
                </div>
                <div class="form-text text-warning-emphasis mt-2 d-none" id="modal_del_book_note"></div>
                <div class="form-text mt-2">
                    Thể loại có thể khôi phục lại bất cứ lúc nào từ mục Đã thu hồi.
                </div>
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

<!-- MODAL XÁC NHẬN LƯU THAY ĐỔI -->
<div class="modal fade" id="confirmSaveEditModal" tabindex="-1" aria-labelledby="confirmSaveEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="confirmSaveEditLabel">
                    <i class="bi bi-save me-1"></i> Xác nhận lưu thay đổi
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn cập nhật thông tin cho thể loại sau?</p>
                <div class="border rounded bg-body-tertiary p-2 small mb-2">
                    <div><span class="text-muted">Mã TL:</span> <strong id="modal_save_ma_tl">-</strong></div>
                    <div><span class="text-muted">Tên thể loại:</span> <strong id="modal_save_ten_the_loai">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Số đầu sách hiện có:</span>
                        <span class="badge bg-secondary" id="modal_save_so_dau_sach">0 đầu sách</span>
                    </div>
                </div>
                <div class="small fw-semibold mb-1">Thay đổi ghi nhận:</div>
                <ul class="small mb-0 ps-3" id="modal_save_changes_list"></ul>
                <div class="small text-muted fst-italic d-none" id="modal_save_no_change">
                    Chưa phát hiện thay đổi nào so với dữ liệu hiện tại.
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

<!-- TOAST THÔNG BÁO -->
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
$categoriesConfig = [
    'nextCode'   => (string) $next_code,
    'filterUrl'  => base_url('categories/filter'),
    'pageUrl'    => base_url('categories'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'formOld'    => $form_old,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.CATEGORIES_CONFIG = <?= json_encode($categoriesConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/categories.js') ?>"></script>
<?= $this->endSection() ?>