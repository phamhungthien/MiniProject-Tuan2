<?php
/**
 * @var string $keyword
 * @var int    $limit
 * @var array  $ds_nxb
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
        <h3 class="mb-0">Quản lý nhà xuất bản</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('publishers/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Thêm nhà xuất bản mới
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
                        <a href="<?= base_url('publishers/trash') ?>" class="btn btn-sm btn-outline-danger">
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
                <form method="GET" action="<?= base_url('publishers') ?>" id="publisherFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-7">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã NXB, tên, email hoặc SĐT..." value="<?= esc($keyword) ?>"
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

                        <div class="col-md-3 d-flex align-items-center gap-2">
                            <a href="<?= base_url('publishers') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin nhà xuất bản</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Nhà xuất bản này sẽ được chuyển vào mục
                    <a href="<?= base_url('publishers/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và có thể khôi phục lại. Toàn bộ sách thuộc NXB này sẽ <b>không bị xóa hay ảnh hưởng</b>!
                    <div class="mt-1 small" id="deleteBookImpact"></div>
                </div>

                <form method="POST" action="<?= base_url('publishers/handle') ?>" id="publisherActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_id_display">Mã NXB</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-6" id="col_ten_nxb">
                            <label class="form-label fw-semibold" for="card_ten_nxb">
                                Tên nhà xuất bản <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ten_nxb" id="card_ten_nxb" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ten_nxb"></div>
                        </div>

                        <div class="col-md-3" id="col_so_dau_sach">
                            <label class="form-label fw-semibold" for="card_so_dau_sach">Số đầu sách hiện có</label>
                            <input type="text" class="form-control" id="card_so_dau_sach" disabled>
                        </div>

                        <!-- Hàng 2: Email - Số điện thoại - Địa chỉ -->
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_email">Email</label>
                            <input type="email" name="email" id="card_email" class="form-control editable-field" placeholder="example@nxb.com.vn">
                            <div class="invalid-feedback d-none" id="err_email"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_so_dien_thoai">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai" id="card_so_dien_thoai" class="form-control editable-field" placeholder="024...">
                            <div class="invalid-feedback d-none" id="err_so_dien_thoai"></div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-semibold" for="card_dia_chi">Địa chỉ</label>
                            <input type="text" name="dia_chi" id="card_dia_chi" class="form-control editable-field" placeholder="Nhập địa chỉ nhà xuất bản...">
                            <div class="invalid-feedback d-none" id="err_dia_chi"></div>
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
                    <tbody id="publisherTableBody">
                        <?php if (empty($ds_nxb)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu nhà xuất bản phù hợp.</td></tr>
                        <?php else: foreach ($ds_nxb as $item):
                            $nxb_id      = (int) $item['id'];
                            $so_dau_sach = (int) ($item['so_dau_sach'] ?? 0);
                            $badge_class = ($so_dau_sach > 0) ? 'bg-info text-dark' : 'bg-secondary';
                            $ma_nxb      = !empty($item['ma_nxb']) ? $item['ma_nxb'] : sprintf('NXB%03d', $nxb_id);

                            $items_map[$nxb_id] = $item;
                            if ($form_mode === 'edit' && $form_id > 0 && $nxb_id === $form_id) {
                                $reopen_item = $item;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($ma_nxb) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($item['ten_nxb']) ?></td>
                                <td>
                                    <?= !empty($item['email'])
                                        ? esc($item['email'])
                                        : '<span class="text-muted fst-italic">Chưa cập nhật</span>' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($item['so_dien_thoai'])
                                        ? esc($item['so_dien_thoai'])
                                        : '<span class="text-muted fst-italic">-</span>' ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badge_class ?>"><?= $so_dau_sach ?> đầu sách</span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $nxb_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $nxb_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $nxb_id ?>">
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
                <div class="text-muted small" id="publisherPaginationInfo">
                    Hiển thị <b><?= count($ds_nxb) ?></b> / <b><?= $total_rows ?></b> nhà xuất bản (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="publisherPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword'] = $keyword;
                        if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Xác nhận thu hồi nhà xuất bản
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn chuyển nhà xuất bản sau sang mục <strong>Đã thu hồi</strong> không?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NXB:</span> <strong id="modal_del_ma_nxb">-</strong></div>
                    <div><span class="text-muted">Tên NXB:</span> <strong id="modal_del_ten_nxb">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_del_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_del_so_dien_thoai">-</strong></div>
                    <div><span class="text-muted">Địa chỉ:</span> <strong id="modal_del_dia_chi">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Số đầu sách hiện có:</span>
                        <span class="badge bg-secondary" id="modal_del_so_dau_sach">0 đầu sách</span>
                    </div>
                </div>
                <div class="form-text text-warning-emphasis mt-2 d-none" id="modal_del_book_note"></div>
                <div class="form-text mt-2">
                    Nhà xuất bản có thể khôi phục lại bất cứ lúc nào từ mục Đã thu hồi.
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
                <p class="mb-2">Bạn có chắc chắn muốn cập nhật thông tin cho nhà xuất bản sau?</p>
                <div class="border rounded bg-body-tertiary p-2 small mb-2">
                    <div><span class="text-muted">Mã NXB:</span> <strong id="modal_save_ma_nxb">-</strong></div>
                    <div><span class="text-muted">Tên NXB:</span> <strong id="modal_save_ten_nxb">-</strong></div>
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
$publishersConfig = [
    'nextCode'   => (string) $next_code,
    'filterUrl'  => base_url('publishers/filter'),
    'pageUrl'    => base_url('publishers'),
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
    window.PUBLISHERS_CONFIG = <?= json_encode($publishersConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/publishers.js') ?>"></script>
<?= $this->endSection() ?>