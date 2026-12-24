<?php
/**
 * @var string $keyword
 * @var int    $limit
 * @var array  $ds_nxb
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 */

$form_errors = session()->getFlashdata('form_errors') ?? [];
$form_mode   = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id     = (int) (session()->getFlashdata('form_id') ?? 0);
$has_filters = ($keyword !== '' || ($limit ?? 10) != 10);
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
            <h3 class="mb-0">Nhà xuất bản đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('publishers') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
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
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc($toast_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="alert alert-danger alert-dismissible fade show d-none" id="ajaxErrorAlert">
            <span id="ajaxErrorText"></span>
            <button type="button" class="btn-close" id="btnCloseAjaxError" aria-label="Đóng"></button>
        </div>

        <!-- TÌM KIẾM (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('publishers/trash') ?>" id="trashFilterForm">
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
                            <a href="<?= base_url('publishers/trash') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin nhà xuất bản đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Nhà xuất bản này sẽ quay lại danh sách <b>Quản lý nhà xuất bản</b> đang hoạt động.
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Bản ghi sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>!
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_id_display">Mã NXB</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="card_ten_nxb">Tên nhà xuất bản</label>
                        <input type="text" class="form-control" id="card_ten_nxb" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_so_dau_sach">Số đầu sách liên kết</label>
                        <input type="text" class="form-control" id="card_so_dau_sach" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_email">Email</label>
                        <input type="text" class="form-control" id="card_email" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_so_dien_thoai">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_so_dien_thoai" disabled>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="card_dia_chi">Địa chỉ</label>
                        <input type="text" class="form-control" id="card_dia_chi" disabled>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('publishers/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" id="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_limit" id="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" id="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn nhà xuất bản này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH NXB ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="110">Mã NXB</th>
                            <th>Tên nhà xuất bản</th>
                            <th>Email</th>
                            <th class="text-center" width="140">Số điện thoại</th>
                            <th class="text-center" width="170">Số đầu sách</th>
                            <th class="text-center" width="240">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="trashTableBody">
                        <?php if (empty($ds_nxb)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Không có nhà xuất bản nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_nxb as $item):
                            $nxb_id       = (int) $item['id'];
                            $active_books = (int) ($item['so_dau_sach_active'] ?? 0);
                            $total_books  = (int) ($item['so_dau_sach_tong'] ?? 0);
                            $can_delete   = ($total_books === 0);
                            $ma_nxb       = !empty($item['ma_nxb']) ? $item['ma_nxb'] : sprintf('NXB%03d', $nxb_id);

                            if ($total_books === 0) {
                                $badge_class = 'bg-secondary';
                                $badge_text  = '0 đầu sách';
                            } elseif ($total_books === $active_books) {
                                $badge_class = 'bg-info text-dark';
                                $badge_text  = $active_books . ' đầu sách';
                            } else {
                                $badge_class = 'bg-warning text-dark';
                                $badge_text  = $active_books . ' hoạt động / ' . $total_books . ' tổng';
                            }

                            $items_map[$nxb_id] = $item;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $nxb_id === $form_id) {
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
                                    <span class="badge <?= $badge_class ?>"><?= esc($badge_text) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $nxb_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success" title="Khôi phục"
                                                data-action="restore" data-id="<?= $nxb_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm <?= $can_delete ? 'btn-danger' : 'btn-outline-danger' ?>"
                                                title="<?= $can_delete ? 'Xóa hẳn' : 'Không thể xóa hẳn vì còn ' . $total_books . ' đầu sách liên kết' ?>"
                                                data-action="force_delete" data-id="<?= $nxb_id ?>">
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
                    Hiển thị <b><?= count($ds_nxb) ?></b> / <b><?= $total_rows ?></b> nhà xuất bản đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="trashPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword'] = $keyword;
                        if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('publishers/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('publishers/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('publishers/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục nhà xuất bản
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn khôi phục nhà xuất bản sau về danh sách đang hoạt động?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NXB:</span> <strong id="modal_restore_ma_nxb">-</strong></div>
                    <div><span class="text-muted">Tên NXB:</span> <strong id="modal_restore_ten_nxb">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_restore_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_restore_so_dien_thoai">-</strong></div>
                    <div><span class="text-muted">Địa chỉ:</span> <strong id="modal_restore_dia_chi">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Số đầu sách liên kết:</span>
                        <span class="badge bg-secondary" id="modal_restore_so_dau_sach">0 đầu sách</span>
                    </div>
                </div>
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
                <p class="mb-2 text-danger fw-semibold">Thao tác này không thể hoàn tác! Bạn chắc chắn muốn xóa hẳn nhà xuất bản:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã NXB:</span> <strong id="modal_force_ma_nxb">-</strong></div>
                    <div><span class="text-muted">Tên NXB:</span> <strong id="modal_force_ten_nxb">-</strong></div>
                    <div><span class="text-muted">Email:</span> <strong id="modal_force_email">-</strong></div>
                    <div><span class="text-muted">Số điện thoại:</span> <strong id="modal_force_so_dien_thoai">-</strong></div>
                    <div><span class="text-muted">Địa chỉ:</span> <strong id="modal_force_dia_chi">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Số đầu sách liên kết:</span>
                        <span class="badge bg-secondary" id="modal_force_so_dau_sach">0 đầu sách</span>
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
            <div class="toast-body"><?= esc($toast_msg) ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$trashConfig = [
    'filterUrl'  => base_url('publishers/trash/filter'),
    'pageUrl'    => base_url('publishers/trash'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.PUBLISHERS_TRASH_CONFIG = <?= json_encode($trashConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/publishers-trash.js') ?>"></script>
<?= $this->endSection() ?>