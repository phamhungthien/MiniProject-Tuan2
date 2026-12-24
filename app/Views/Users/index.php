<?php
/**
 * @var string $keyword
 * @var array  $ds_users
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var int    $limit
 * @var string $next_code
 * @var string $next_sa_code
 * @var string $vai_tro
 * @var int    $trashed_count
 */

$form_errors   = session()->getFlashdata('form_errors') ?? [];
$form_mode     = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id       = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old       = session()->getFlashdata('form_old');
$form_old      = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count = (int) ($trashed_count ?? 0);
$has_filters   = ($keyword !== '' || $vai_tro !== '' || ($limit ?? 10) != 10);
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
        <div>
            <h3 class="mb-0">Quản lý thông tin nhân viên</h3>
            <small class="text-muted">Danh sách nhân sự, quản trị viên và Super Admin đang hoạt động</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('employees/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Thêm nhân viên mới
            </button>
        </div>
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
            <div class="alert alert-success fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc($toast_success) ?></div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (session()->getFlashdata('show_trash_link')): ?>
                        <a href="<?= base_url('employees/trash') ?>" class="btn btn-sm btn-outline-danger">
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

        <!-- TÌM KIẾM & LỌC VAI TRÒ (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('employees') ?>" id="employeeFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã NV, họ tên, SĐT hoặc email..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <select name="vai_tro" id="filter_vai_tro" class="form-select filter-auto">
                                <option value="">-- Tất cả vai trò --</option>
                                <option value="super_admin" <?= $vai_tro === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="qtv" <?= $vai_tro === 'qtv' ? 'selected' : '' ?>>Quản trị viên</option>
                                <option value="nv" <?= $vai_tro === 'nv' ? 'selected' : '' ?>>Nhân viên</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="limit" id="filter_limit" class="form-select filter-auto" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-center gap-2">
                            <a href="<?= base_url('employees') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin nhân viên</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Hồ sơ nhân viên (và tài khoản liên kết nếu có) sẽ được chuyển vào mục
                    <a href="<?= base_url('employees/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và có thể khôi phục lại khi cần!
                </div>

                <form method="POST" action="<?= base_url('employees/handle') ?>" id="employeeActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã NV</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_ho_ten">
                                Họ và tên <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ho_ten" id="card_ho_ten" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ho_ten"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_email">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input type="email" name="email" id="card_email" class="form-control editable-field" placeholder="example@library.vn">
                            <div class="invalid-feedback d-none" id="err_email"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_so_dien_thoai">
                                Số điện thoại <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="so_dien_thoai" id="card_so_dien_thoai" class="form-control editable-field" placeholder="09...">
                            <div class="invalid-feedback d-none" id="err_so_dien_thoai"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_vai_tro">
                                Vai trò <span class="text-danger">*</span>
                            </label>
                            <select name="vai_tro" id="card_vai_tro" class="form-select editable-field">
                                <option value="nv">Nhân viên</option>
                                <option value="qtv">Quản trị viên</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                            <div class="invalid-feedback d-none" id="err_vai_tro"></div>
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

        <!-- BẢNG DANH SÁCH NHÂN VIÊN -->
        <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="110">Mã NV</th>
                            <th>Họ và tên</th>
                            <th>Email</th>
                            <th class="text-center" width="140">Số điện thoại</th>
                            <th class="text-center" width="160">Vai trò</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="employeeTableBody">
                        <?php if (empty($ds_users)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu nhân viên phù hợp.</td></tr>
                        <?php else: foreach ($ds_users as $nv):
                            $isSuperAdmin = ($nv['vai_tro'] ?? '') === 'super_admin';
                            $nv_id = (int) $nv['id'];
                            [$role_text, $role_badge] = match ($nv['vai_tro']) {
                                'super_admin' => ['Super Admin', 'bg-danger'],
                                'qtv'         => ['Quản trị viên', 'bg-primary'],
                                default       => ['Nhân viên', 'bg-info text-dark'],
                            };

                            $items_map[$nv_id] = $nv;
                            if ($form_mode === 'edit' && $form_id > 0 && $nv_id === $form_id) {
                                $reopen_item = $nv;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($nv['ma_nv']) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($nv['ho_ten']) ?></td>
                                <td>
                                    <?= !empty($nv['email'])
                                        ? esc($nv['email'])
                                        : '<span class="text-muted fst-italic">Chưa cập nhật</span>' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($nv['so_dien_thoai'])
                                        ? esc($nv['so_dien_thoai'])
                                        : '<span class="text-muted fst-italic">-</span>' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $role_badge ?>"><?= $role_text ?></span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $nv_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $nv_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <?php if (!$isSuperAdmin): ?>
                                            <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                    data-action="delete" data-id="<?= $nv_id ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="employeePaginationInfo">
                    Hiển thị <b><?= count($ds_users) ?></b> / <b><?= $total_rows ?></b> nhân viên (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="employeePaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword'] = $keyword;
                        if ($vai_tro !== '')      $query_params['vai_tro'] = $vai_tro;
                        if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('employees') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('employees') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('employees') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Xác nhận thu hồi nhân viên
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn chuyển hồ sơ nhân viên sau sang mục <strong>Đã thu hồi</strong> không?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NV:</span> <strong id="modal_del_ma_nv">-</strong></div>
                    <div><span class="text-muted">Họ và tên:</span> <strong id="modal_del_ho_ten">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_del_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_del_so_dien_thoai">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Vai trò:</span>
                        <span class="badge bg-info text-dark" id="modal_del_vai_tro">-</span>
                    </div>
                </div>
                <div class="form-text mt-2">
                    Tài khoản đăng nhập liên kết (nếu có) cũng sẽ được thu hồi đồng thời và có thể khôi phục lại.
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
                <p class="mb-2">Bạn có chắc chắn muốn cập nhật hồ sơ cho nhân viên sau?</p>
                <div class="border rounded bg-body-tertiary p-2 small mb-2">
                    <div><span class="text-muted">Mã NV:</span> <strong id="modal_save_ma_nv">-</strong></div>
                    <div><span class="text-muted">Họ và tên:</span> <strong id="modal_save_ho_ten">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Vai trò sau lưu:</span>
                        <span class="badge bg-info text-dark" id="modal_save_vai_tro">-</span>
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
$employeesConfig = [
    'nextCode'   => (string) $next_code,
    'nextSaCode' => (string) $next_sa_code,
    'filterUrl'  => base_url('employees/filter'),
    'pageUrl'    => base_url('employees'),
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
    window.EMPLOYEES_CONFIG = <?= json_encode($employeesConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/users.js') ?>"></script>
<?= $this->endSection() ?>