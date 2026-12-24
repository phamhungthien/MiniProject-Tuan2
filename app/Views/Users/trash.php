<?php
/**
 * @var string $keyword
 * @var array  $ds_users
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var int    $limit
 * @var string $vai_tro
 */

$form_errors = session()->getFlashdata('form_errors') ?? [];
$form_mode   = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id     = (int) (session()->getFlashdata('form_id') ?? 0);
$has_filters = ($keyword !== '' || $vai_tro !== '' || ($limit ?? 10) != 10);
$reopen_item = null;
$items_map   = [];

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
            <h3 class="mb-0">Nhân viên đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('employees') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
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

        <!-- TÌM KIẾM & LỌC VAI TRÒ (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('employees/trash') ?>" id="trashFilterForm">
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
                            <a href="<?= base_url('employees/trash') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD XEM CHI TIẾT / XÁC NHẬN KHÔI PHỤC / XÓA HẲN -->
        <div class="card border-info mb-4 d-none" id="trashActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin nhân viên đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Hồ sơ nhân viên này sẽ quay lại danh sách <b>Quản lý thông tin nhân viên</b> đang hoạt động.
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Hồ sơ nhân viên sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>!
                    <div class="mt-1 small d-none" id="forceAccountNote"></div>
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã NV</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_ho_ten">Họ và tên</label>
                        <input type="text" class="form-control" id="card_ho_ten" disabled>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_email">Email</label>
                        <input type="text" class="form-control" id="card_email" disabled>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_so_dien_thoai">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_so_dien_thoai" disabled>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_vai_tro">Vai trò</label>
                        <input type="text" class="form-control" id="card_vai_tro" disabled>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_account_info">Tài khoản liên kết</label>
                        <input type="text" class="form-control" id="card_account_info" disabled>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('employees/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" id="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_vai_tro" id="return_vai_tro" value="<?= esc($vai_tro) ?>">
                    <input type="hidden" name="return_limit" id="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" id="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="restoreAccountsWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="restore_accounts" value="1" id="card_restore_accounts" checked>
                            <label class="form-check-label fw-semibold text-success" for="card_restore_accounts" id="lbl_restore_accounts">
                                Khôi phục đồng thời tài khoản đăng nhập liên kết đang bị thu hồi.
                            </label>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn hồ sơ nhân viên này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH NHÂN VIÊN ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="110">Mã NV</th>
                            <th>Họ và tên</th>
                            <th>Email</th>
                            <th class="text-center" width="140">Số điện thoại</th>
                            <th class="text-center" width="150">Vai trò</th>
                            <th class="text-center" width="190">Tài khoản liên kết</th>
                            <th class="text-center" width="240">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="trashTableBody">
                        <?php if (empty($ds_users)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Không có hồ sơ nhân viên nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_users as $nv):
                            $nv_id           = (int) $nv['id'];
                            $total_accounts  = (int) ($nv['so_tai_khoan_tong'] ?? 0);
                            $active_accounts = (int) ($nv['so_tai_khoan_active'] ?? 0);
                            $trash_accounts  = (int) ($nv['so_tai_khoan_trash'] ?? 0);
                            $is_super_admin  = ($nv['vai_tro'] ?? '') === 'super_admin';
                            $can_delete      = (!$is_super_admin && $active_accounts === 0);

                            [$role_text, $role_badge] = match ($nv['vai_tro']) {
                                'super_admin' => ['Super Admin', 'bg-danger'],
                                'qtv'         => ['Quản trị viên', 'bg-primary'],
                                default       => ['Nhân viên', 'bg-info text-dark'],
                            };

                            if ($total_accounts === 0) {
                                $acc_badge_class = 'bg-secondary';
                                $acc_badge_text  = '0 tài khoản';
                            } elseif ($active_accounts > 0) {
                                $acc_badge_class = 'bg-danger';
                                $acc_badge_text  = $active_accounts . ' hoạt động / ' . $total_accounts . ' tổng';
                            } else {
                                $acc_badge_class = 'bg-warning text-dark';
                                $acc_badge_text  = $trash_accounts . ' tài khoản đã thu hồi';
                            }

                            if ($is_super_admin) {
                                $delete_title = 'Hồ sơ Super Admin không thể xóa hẳn';
                            } elseif ($active_accounts > 0) {
                                $delete_title = 'Không thể xóa hẳn vì còn ' . $active_accounts . ' tài khoản đang hoạt động';
                            } else {
                                $delete_title = 'Xóa hẳn';
                            }

                            $items_map[$nv_id] = $nv;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $nv_id === $form_id) {
                                $reopen_item = $nv;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($nv['ma_nv'] ?? sprintf('NV%03d', $nv_id)) ?>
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
                                <td class="text-center">
                                    <span class="badge <?= $acc_badge_class ?>"><?= esc($acc_badge_text) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $nv_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success" title="Khôi phục"
                                                data-action="restore" data-id="<?= $nv_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm <?= $can_delete ? 'btn-danger' : 'btn-outline-danger' ?>"
                                                title="<?= esc($delete_title) ?>"
                                                data-action="force_delete" data-id="<?= $nv_id ?>">
                                            <i class="bi bi-trash-fill me-1"></i> Xóa hẳn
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
                <div class="text-muted small" id="trashPaginationInfo">
                    Hiển thị <b><?= count($ds_users) ?></b> / <b><?= $total_rows ?></b> nhân viên đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="trashPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword'] = $keyword;
                        if ($vai_tro !== '')      $query_params['vai_tro'] = $vai_tro;
                        if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('employees/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('employees/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('employees/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
<div class="modal fade" id="confirmRestoreModal" tabindex="-1" aria-labelledby="confirmRestoreLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="confirmRestoreLabel">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục nhân viên
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn khôi phục hồ sơ nhân viên sau về danh sách đang hoạt động?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NV:</span> <strong id="modal_restore_ma_nv">-</strong></div>
                    <div><span class="text-muted">Họ và tên:</span> <strong id="modal_restore_ho_ten">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_restore_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_restore_so_dien_thoai">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Vai trò:</span>
                        <span class="badge bg-info text-dark" id="modal_restore_vai_tro">-</span>
                    </div>
                </div>
                <div class="small text-success fw-semibold mt-2 d-none" id="modal_restore_accounts_note"></div>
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
<div class="modal fade" id="confirmForceDeleteModal" tabindex="-1" aria-labelledby="confirmForceDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmForceDeleteLabel">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i> Xác nhận xóa vĩnh viễn
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 text-danger fw-semibold">Thao tác này không thể hoàn tác! Bạn chắc chắn muốn xóa hẳn nhân viên:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NV:</span> <strong id="modal_force_ma_nv">-</strong></div>
                    <div><span class="text-muted">Họ và tên:</span> <strong id="modal_force_ho_ten">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_force_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_force_so_dien_thoai">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Vai trò:</span>
                        <span class="badge bg-info text-dark" id="modal_force_vai_tro">-</span>
                    </div>
                </div>
                <div class="small text-danger mt-2 d-none" id="modal_force_accounts_note"></div>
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
            <div class="toast-body"><?= esc($toast_msg) ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$trashConfig = [
    'filterUrl'  => base_url('employees/trash/filter'),
    'pageUrl'    => base_url('employees/trash'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.EMPLOYEES_TRASH_CONFIG = <?= json_encode($trashConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/users-trash.js') ?>"></script>
<?= $this->endSection() ?>