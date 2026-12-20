<?php
/**
 * @var string $keyword
 * @var array  $ds_account
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var int    $limit
 * @var string $vai_tro
 * @var string $trang_thai
 */

$form_errors = session()->getFlashdata('form_errors') ?? [];
$form_mode   = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id     = (int) (session()->getFlashdata('form_id') ?? 0);
$reopen_item = null;
$items_map   = [];
?>
<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>

<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="mb-0">Tài khoản đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('accounts') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <!-- THÔNG BÁO LỖI / THÀNH CÔNG -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc(session()->getFlashdata('error')) ?></div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (session()->getFlashdata('show_employee_trash_link')): ?>
                        <a href="<?= base_url('employees/trash') ?>" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-people me-1"></i> Mở Nhân viên đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM, LỌC VAI TRÒ & TRẠNG THÁI -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('accounts/trash') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-4 col-md-6">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã TK, tên đăng nhập, mã/tên NV..." value="<?= esc($keyword) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="vai_tro" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Vai trò --</option>
                                <option value="super_admin" <?= $vai_tro === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="qtv" <?= $vai_tro === 'qtv' ? 'selected' : '' ?>>Quản trị viên</option>
                                <option value="nv" <?= $vai_tro === 'nv' ? 'selected' : '' ?>>Nhân viên</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="trang_thai" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Trạng thái TK --</option>
                                <option value="Hoạt động" <?= ($trang_thai ?? '') === 'Hoạt động' ? 'selected' : '' ?>>Hoạt động</option>
                                <option value="Khóa" <?= ($trang_thai ?? '') === 'Khóa' ? 'selected' : '' ?>>Khóa</option>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <select name="limit" class="form-select" onchange="this.form.submit()" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <?php if ($keyword !== '' || $vai_tro !== '' || ($trang_thai ?? '') !== '' || ($limit ?? 10) != 10): ?>
                            <div class="col-lg-2 col-md-3">
                                <a href="<?= base_url('accounts/trash') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
                                    <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD XEM CHI TIẾT / XÁC NHẬN KHÔI PHỤC / XÓA HẲN (MẶC ĐỊNH ẨN) -->
        <div class="card border-info mb-4 d-none" id="trashActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin tài khoản đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Tài khoản này sẽ quay lại danh sách <b>Quản lý tài khoản nhân viên</b> đang hoạt động (giữ nguyên mật khẩu cũ).
                </div>

                <div class="alert alert-warning d-none mb-3" id="restoreBlockedBox">
                    <div id="restoreBlockedText"></div>
                    <a href="<?= base_url('employees/trash') ?>" class="btn btn-sm btn-outline-dark mt-2 d-none" id="btnGoEmployeeTrash">
                        <i class="bi bi-people me-1"></i> Mở Nhân viên đã thu hồi
                    </a>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Tài khoản đăng nhập này sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>! Hồ sơ nhân viên vẫn được giữ nguyên.
                </div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã TK</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_username">Tên đăng nhập</label>
                        <input type="text" class="form-control" id="card_username" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_owner">Chủ tài khoản</label>
                        <input type="text" class="form-control" id="card_owner" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_vai_tro">Vai trò</label>
                        <input type="text" class="form-control" id="card_vai_tro" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái TK</label>
                        <input type="text" class="form-control" id="card_trang_thai" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_owner_status">Tình trạng nhân viên</label>
                        <input type="text" class="form-control" id="card_owner_status" disabled>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('accounts/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_vai_tro" value="<?= esc($vai_tro) ?>">
                    <input type="hidden" name="return_trang_thai" value="<?= esc($trang_thai) ?>">
                    <input type="hidden" name="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn tài khoản này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH TÀI KHOẢN ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="105">Mã TK</th>
                            <th>Tên đăng nhập</th>
                            <th>Chủ tài khoản</th>
                            <th class="text-center" width="140">Vai trò</th>
                            <th class="text-center" width="120">Trạng thái TK</th>
                            <th class="text-center" width="145">Tình trạng NV</th>
                            <th class="text-center" width="240">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_account)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Không có tài khoản nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_account as $acc):
                            $acc_id       = (int) $acc['id'];
                            $owner_exists = !empty($acc['owner_id']);
                            $owner_trash  = $owner_exists && ((int) ($acc['user_deleted'] ?? 0) === 1);
                            $can_restore  = ($owner_exists && !$owner_trash);

                            [$role_text, $role_badge] = match ($acc['vai_tro'] ?? '') {
                                'super_admin' => ['Super Admin', 'bg-danger'],
                                'qtv'         => ['Quản trị viên', 'bg-primary'],
                                'nv'          => ['Nhân viên', 'bg-info text-dark'],
                                default       => ['-', 'bg-secondary'],
                            };

                            $isActive    = ($acc['trang_thai'] ?? 'Hoạt động') === 'Hoạt động';
                            $statusBadge = $isActive ? 'bg-success' : 'bg-secondary';

                            if (!$owner_exists) {
                                $owner_badge_class = 'bg-danger';
                                $owner_badge_text  = 'Không tồn tại';
                                $restore_title     = 'Không thể khôi phục vì nhân viên sở hữu không còn tồn tại';
                            } elseif ($owner_trash) {
                                $owner_badge_class = 'bg-warning text-dark';
                                $owner_badge_text  = 'Đã thu hồi';
                                $restore_title     = 'Vui lòng khôi phục nhân viên trước khi khôi phục tài khoản này';
                            } else {
                                $owner_badge_class = 'bg-success';
                                $owner_badge_text  = 'Đang hoạt động';
                                $restore_title     = 'Khôi phục';
                            }

                            $acc['owner_exists'] = $owner_exists ? 1 : 0;
                            $acc['owner_trash']  = $owner_trash ? 1 : 0;

                            $items_map[$acc_id] = $acc;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $acc_id === $form_id) {
                                $reopen_item = $acc;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= sprintf('TK%03d', $acc_id) ?>
                                </td>

                                <td class="fw-semibold"><?= esc($acc['username']) ?></td>

                                <td>
                                    <?php if ($owner_exists && !empty($acc['ho_ten'])): ?>
                                        <span class="text-secondary small">
                                            <?= esc($acc['ma_nv'] ?? sprintf('NV%03d', (int) $acc['user_id'])) ?>
                                        </span> - <?= esc($acc['ho_ten']) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Không rõ (ID: <?= (int) $acc['user_id'] ?>)</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $role_badge ?>"><?= esc($role_text) ?></span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $statusBadge ?>"><?= esc($acc['trang_thai'] ?? 'Hoạt động') ?></span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $owner_badge_class ?>"><?= esc($owner_badge_text) ?></span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $acc_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_restore ? 'btn-success' : 'btn-outline-success' ?>"
                                                title="<?= esc($restore_title) ?>"
                                                data-action="restore" data-id="<?= $acc_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa hẳn"
                                                data-action="force_delete" data-id="<?= $acc_id ?>">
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
            <div class="card-footer d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Hiển thị <b><?= count($ds_account) ?></b> / <b><?= $total_rows ?></b> tài khoản đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <?php if ($total_page >= 1):
                    $query_params = [];
                    if ($keyword !== '')            $query_params['keyword']    = $keyword;
                    if ($vai_tro !== '')            $query_params['vai_tro']    = $vai_tro;
                    if (($trang_thai ?? '') !== '') $query_params['trang_thai'] = $trang_thai;
                    if (($limit ?? 10) != 10)       $query_params['limit']      = $limit;
                ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page - 1; ?>
                            <a class="page-link" href="<?= base_url('accounts/trash') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('accounts/trash') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('accounts/trash') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<script>
(() => {
    const byId               = (id) => document.getElementById(id);
    const ITEMS_MAP          = <?= json_encode((object) $items_map, $jsFlags) ?: '{}' ?>;
    const SERVER_FORM_MODE   = <?= json_encode($form_mode, $jsFlags) ?>;
    const SERVER_FORM_ID     = <?= (int) $form_id ?>;
    const SERVER_FORM_ERRORS = <?= json_encode((object) $form_errors, $jsFlags) ?: '{}' ?>;
    const SERVER_REOPEN_ITEM = <?= json_encode($reopen_item, $jsFlags) ?: 'null' ?>;
    const ROLE_LABELS        = {
        super_admin: 'Super Admin',
        qtv:         'Quản trị viên',
        nv:          'Nhân viên',
    };

    function clearForceError() {
        const cb  = byId('card_confirm_force');
        const err = byId('err_confirm_force');
        if (cb)  cb.classList.remove('is-invalid');
        if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
    }

    function setForceError(message) {
        if (!message) return;
        const cb  = byId('card_confirm_force');
        const err = byId('err_confirm_force');
        if (cb)  cb.classList.add('is-invalid');
        if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
    }

    function setTableDimmed(isDimmed) {
        const tableCard = byId('trashTableCard');
        if (!tableCard) return;

        if (isDimmed) {
            tableCard.style.setProperty('opacity', '0.25', 'important');
            tableCard.style.setProperty('filter', 'blur(2px)', 'important');
            tableCard.style.setProperty('pointer-events', 'none', 'important');
        } else {
            tableCard.style.removeProperty('opacity');
            tableCard.style.removeProperty('filter');
            tableCard.style.removeProperty('pointer-events');
        }
    }

    function openTrashCard(mode, item) {
        const card              = byId('trashActionCard');
        const header            = byId('cardHeader');
        const title             = byId('cardTitle');
        const actionType        = byId('card_action_type');
        const cardId            = byId('card_id');
        const restoreInfoBox    = byId('restoreInfoBox');
        const restoreBlockedBox = byId('restoreBlockedBox');
        const restoreBlockedTxt = byId('restoreBlockedText');
        const btnGoEmpTrash     = byId('btnGoEmployeeTrash');
        const forceWarningBox   = byId('forceWarningBox');
        const confirmWrap       = byId('confirmForceWrap');
        const confirmCb         = byId('card_confirm_force');
        const btnRestore        = byId('btnRestoreCard');
        const btnForceDelete    = byId('btnForceDeleteCard');

        if (!card || !header || !title || !actionType || !cardId || !item) return;

        const ownerExists = parseInt(item.owner_exists ?? 0, 10) === 1;
        const ownerTrash  = parseInt(item.owner_trash ?? 0, 10) === 1;
        const canRestore  = (ownerExists && !ownerTrash);

        clearForceError();
        if (confirmCb)         confirmCb.checked = false;
        if (restoreInfoBox)    restoreInfoBox.classList.add('d-none');
        if (restoreBlockedBox) restoreBlockedBox.classList.add('d-none');
        if (restoreBlockedTxt) restoreBlockedTxt.textContent = '';
        if (btnGoEmpTrash)     btnGoEmpTrash.classList.add('d-none');
        if (forceWarningBox)   forceWarningBox.classList.add('d-none');
        if (confirmWrap)       confirmWrap.classList.add('d-none');
        if (btnRestore)        btnRestore.classList.add('d-none');
        if (btnForceDelete)    btnForceDelete.classList.add('d-none');

        const ownerLabel = (ownerExists && item.ho_ten)
            ? ((item.ma_nv || ('NV' + String(item.user_id).padStart(3, '0'))) + ' - ' + item.ho_ten)
            : ('Không rõ (ID: ' + String(item.user_id ?? '') + ')');

        const ownerStatusLabel = !ownerExists
            ? 'Không tồn tại'
            : (ownerTrash ? 'Đã thu hồi' : 'Đang hoạt động');

        cardId.value                   = String(item.id);
        byId('card_id_display').value  = 'TK' + String(item.id).padStart(3, '0');
        byId('card_username').value    = item.username || '';
        byId('card_owner').value       = ownerLabel;
        byId('card_vai_tro').value     = ROLE_LABELS[item.vai_tro] || '-';
        byId('card_trang_thai').value  = item.trang_thai || 'Hoạt động';
        byId('card_owner_status').value = ownerStatusLabel;

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết tài khoản đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục tài khoản';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (canRestore) {
                if (restoreInfoBox) restoreInfoBox.classList.remove('d-none');
                if (btnRestore)     btnRestore.classList.remove('d-none');
            } else if (restoreBlockedBox && restoreBlockedTxt) {
                if (!ownerExists) {
                    restoreBlockedTxt.textContent = 'Không thể khôi phục tài khoản này vì nhân viên sở hữu không còn tồn tại trong hệ thống.';
                } else {
                    restoreBlockedTxt.textContent =
                        'Không thể khôi phục tài khoản này vì nhân viên sở hữu (' + ownerLabel + ') đang ở trạng thái đã thu hồi. ' +
                        'Vui lòng khôi phục nhân viên trước (có thể tích chọn khôi phục kèm tài khoản ngay tại trang đó).';
                    if (btnGoEmpTrash) btnGoEmpTrash.classList.remove('d-none');
                }
                restoreBlockedBox.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn tài khoản';
            card.className   = 'card border-danger mb-4 shadow';
            header.className = 'card-header bg-danger text-white d-flex align-items-center';

            if (forceWarningBox) forceWarningBox.classList.remove('d-none');
            if (confirmWrap)     confirmWrap.classList.remove('d-none');
            if (btnForceDelete)  btnForceDelete.classList.remove('d-none');
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeTrashCard() {
        clearForceError();
        const card = byId('trashActionCard');
        if (card) card.classList.add('d-none');
        setTableDimmed(false);
    }

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;
        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'close') {
            closeTrashCard();
        } else if (action === 'view' || action === 'restore' || action === 'force_delete') {
            const id   = trigger.dataset.id || '';
            const item = ITEMS_MAP[id];
            if (!item) return;
            openTrashCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form      = byId('trashActionForm');
        const confirmCb = byId('card_confirm_force');

        if (confirmCb) {
            confirmCb.addEventListener('change', clearForceError);
        }

        if (form) {
            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';
                if (action === 'view') {
                    e.preventDefault();
                    return;
                }
                if (action === 'force_delete' && confirmCb && !confirmCb.checked) {
                    e.preventDefault();
                    setForceError('Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.');
                    confirmCb.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    confirmCb.focus({ preventScroll: true });
                }
            });
        }

        if (SERVER_FORM_MODE === 'force_delete' && SERVER_FORM_ID > 0 && SERVER_REOPEN_ITEM) {
            openTrashCard('force_delete', SERVER_REOPEN_ITEM);
            if (SERVER_FORM_ERRORS.confirm_force) {
                setForceError(SERVER_FORM_ERRORS.confirm_force);
            }
        }
    });
})();
</script>
<?= $this->endSection() ?>