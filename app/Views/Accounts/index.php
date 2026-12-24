<?php
/**
 * @var string $keyword
 * @var array  $ds_account
 * @var array  $ds_users
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var int    $limit
 * @var string $next_code
 * @var string $vai_tro
 * @var string $trang_thai
 * @var int    $trashed_count
 */

$form_errors   = session()->getFlashdata('form_errors') ?? [];
$form_mode     = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id       = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old       = session()->getFlashdata('form_old');
$form_old      = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count = (int) ($trashed_count ?? 0);
$has_filters   = ($keyword !== '' || $vai_tro !== '' || ($trang_thai ?? '') !== '' || ($limit ?? 10) != 10);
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
        <h3 class="mb-0">Quản lý tài khoản nhân viên</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('accounts/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Cấp tài khoản mới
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
                        <a href="<?= base_url('accounts/trash') ?>" class="btn btn-sm btn-outline-danger">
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

        <!-- TÌM KIẾM, LỌC VAI TRÒ & TRẠNG THÁI (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('accounts') ?>" id="accountFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-4 col-md-6">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã TK, tên đăng nhập, mã/tên NV..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="vai_tro" id="filter_vai_tro" class="form-select filter-auto">
                                <option value="">-- Vai trò --</option>
                                <option value="super_admin" <?= $vai_tro === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="qtv" <?= $vai_tro === 'qtv' ? 'selected' : '' ?>>Quản trị viên</option>
                                <option value="nv" <?= $vai_tro === 'nv' ? 'selected' : '' ?>>Nhân viên</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="trang_thai" id="filter_trang_thai" class="form-select filter-auto">
                                <option value="">-- Trạng thái TK --</option>
                                <option value="Hoạt động" <?= ($trang_thai ?? '') === 'Hoạt động' ? 'selected' : '' ?>>Hoạt động</option>
                                <option value="Khóa" <?= ($trang_thai ?? '') === 'Khóa' ? 'selected' : '' ?>>Khóa</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="limit" id="filter_limit" class="form-select filter-auto" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-3 d-flex align-items-center gap-2">
                            <a href="<?= base_url('accounts') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD THÊM / XEM / SỬA / XÓA MỀM -->
        <div class="card border-primary mb-4 d-none" id="itemActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin tài khoản</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Tài khoản này sẽ được chuyển vào mục
                    <a href="<?= base_url('accounts/trash') ?>" class="alert-link">Đã thu hồi</a>
                    (hồ sơ nhân viên vẫn giữ nguyên) và có thể khôi phục lại!
                </div>

                <form method="POST" action="<?= base_url('accounts/handle') ?>" id="accountActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã TK</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_user_id">
                                Nhân viên sở hữu <span class="text-danger">*</span>
                            </label>
                            <select name="user_id" id="card_user_id" class="form-select editable-field">
                                <option value="">-- Chọn nhân viên --</option>
                                <?php foreach ($ds_users as $u): ?>
                                    <option value="<?= esc($u['id']) ?>"
                                            data-has-acc="<?= !empty($u['account_id']) ? '1' : '0' ?>"
                                            data-role="<?= esc($u['vai_tro'] ?? '') ?>">
                                        <?= esc($u['ma_nv']) ?> - <?= esc($u['ho_ten']) ?>
                                        <?= !empty($u['account_id']) ? ' (Đã có TK)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-none" id="err_user_id"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_username">
                                Tên đăng nhập <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="username" id="card_username" class="form-control editable-field" placeholder="VD: nguyenvana">
                            <div class="invalid-feedback d-none" id="err_username"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" id="lbl_password" for="card_password">Mật khẩu</label>
                            <div class="input-group">
                                <input type="password" name="password" id="card_password" class="form-control editable-field" autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" id="btnTogglePass" title="Hiện / Ẩn mật khẩu">
                                    <i class="bi bi-eye" id="iconTogglePass"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback d-none" id="err_password"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái tài khoản</label>
                            <select name="trang_thai" id="card_trang_thai" class="form-select editable-field">
                                <option value="Hoạt động">Hoạt động</option>
                                <option value="Khóa">Khóa</option>
                            </select>
                            <div class="form-text text-muted d-none" id="hint_trang_thai">
                                Tài khoản Super Admin luôn ở trạng thái Hoạt động và không thể khóa.
                            </div>
                            <div class="invalid-feedback d-none" id="err_trang_thai"></div>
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

        <!-- BẢNG DANH SÁCH TÀI KHOẢN -->
        <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="105">Mã TK</th>
                            <th>Tên đăng nhập</th>
                            <th>Chủ tài khoản</th>
                            <th class="text-center" width="150">Vai trò</th>
                            <th class="text-center" width="130">Trạng thái</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="accountTableBody">
                        <?php if (empty($ds_account)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu tài khoản phù hợp.</td></tr>
                        <?php else: foreach ($ds_account as $acc):
                            $acc_id = (int) $acc['id'];
                            [$role_text, $role_badge] = match ($acc['vai_tro'] ?? '') {
                                'super_admin' => ['Super Admin', 'bg-danger'],
                                'qtv'         => ['Quản trị viên', 'bg-primary'],
                                default       => ['Nhân viên', 'bg-info text-dark'],
                            };
                            $isActive     = ($acc['trang_thai'] ?? 'Hoạt động') === 'Hoạt động';
                            $statusBadge  = $isActive ? 'bg-success' : 'bg-secondary';
                            $isSuperAdmin = ($acc['vai_tro'] ?? '') === 'super_admin';

                            $items_map[$acc_id] = $acc;
                            if ($form_mode === 'edit' && $form_id > 0 && $acc_id === $form_id) {
                                $reopen_item = $acc;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= sprintf('TK%03d', $acc_id) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($acc['username']) ?></td>
                                <td>
                                    <?php if (!empty($acc['ho_ten'])): ?>
                                        <span class="text-secondary small">
                                            <?= esc($acc['ma_nv'] ?? sprintf('NV%03d', (int) $acc['user_id'])) ?>
                                        </span> - <?= esc($acc['ho_ten']) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Chưa gán nhân viên</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $role_badge ?>"><?= $role_text ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $statusBadge ?>"><?= esc($acc['trang_thai'] ?? 'Hoạt động') ?></span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $acc_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $acc_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <?php if (!$isSuperAdmin): ?>
                                            <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                    data-action="delete" data-id="<?= $acc_id ?>">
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
                <div class="text-muted small" id="accountPaginationInfo">
                    Hiển thị <b><?= count($ds_account) ?></b> / <b><?= $total_rows ?></b> tài khoản (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="accountPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')            $query_params['keyword']    = $keyword;
                        if ($vai_tro !== '')            $query_params['vai_tro']    = $vai_tro;
                        if (($trang_thai ?? '') !== '') $query_params['trang_thai'] = $trang_thai;
                        if (($limit ?? 10) != 10)       $query_params['limit']      = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Xác nhận thu hồi tài khoản
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn chuyển tài khoản sau sang mục <strong>Đã thu hồi</strong> không?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã TK:</span> <strong id="modal_del_ma_tk">-</strong></div>
                    <div><span class="text-muted">Tên đăng nhập:</span> <strong id="modal_del_username">-</strong></div>
                    <div><span class="text-muted">Chủ tài khoản:</span> <strong id="modal_del_owner">-</strong></div>
                    <div class="mt-1 d-flex gap-2 flex-wrap">
                        <span><span class="text-muted">Vai trò:</span> <span class="badge bg-info text-dark" id="modal_del_vai_tro">-</span></span>
                        <span><span class="text-muted">Trạng thái:</span> <span class="badge bg-success" id="modal_del_trang_thai">-</span></span>
                    </div>
                </div>
                <div class="form-text mt-2">
                    Hồ sơ nhân viên vẫn giữ nguyên và tài khoản có thể khôi phục lại từ mục Đã thu hồi.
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
                <p class="mb-2">Bạn có chắc chắn muốn cập nhật thông tin cho tài khoản sau?</p>
                <div class="border rounded bg-body-tertiary p-2 small mb-2">
                    <div><span class="text-muted">Mã TK:</span> <strong id="modal_save_ma_tk">-</strong></div>
                    <div><span class="text-muted">Tên đăng nhập:</span> <strong id="modal_save_username">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái sau lưu:</span>
                        <span class="badge bg-success" id="modal_save_trang_thai">-</span>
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
$accountsConfig = [
    'nextCode'   => (string) $next_code,
    'filterUrl'  => base_url('accounts/filter'),
    'pageUrl'    => base_url('accounts'),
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
    window.ACCOUNTS_CONFIG = <?= json_encode($accountsConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/account.js') ?>"></script>
<?= $this->endSection() ?>