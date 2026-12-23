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
$reopen_item   = null;
$items_map     = [];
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
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc(session()->getFlashdata('success')) ?></div>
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

        <!-- TÌM KIẾM, LỌC VAI TRÒ & TRẠNG THÁI -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('accounts') ?>">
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
                                <a href="<?= base_url('accounts') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
                                    <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD THÊM / XEM CHI TIẾT / SỬA / XÁC NHẬN XÓA MỀM (MẶC ĐỊNH ẨN) -->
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
                                    <option value="<?= esc($u['id']) ?>" data-has-acc="<?= !empty($u['account_id']) ? '1' : '0' ?>">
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
                    <tbody>
                        <?php if (empty($ds_account)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu tài khoản phù hợp.</td></tr>
                        <?php else: foreach ($ds_account as $acc):
                            $acc_id = (int) $acc['id'];
                            [$role_text, $role_badge] = match ($acc['vai_tro'] ?? '') {
                                'super_admin' => ['Super Admin', 'bg-danger'],
                                'qtv'         => ['Quản trị viên', 'bg-primary'],
                                default       => ['Nhân viên', 'bg-info text-dark'],
                            };
                            $isActive    = ($acc['trang_thai'] ?? 'Hoạt động') === 'Hoạt động';
                            $statusBadge = $isActive ? 'bg-success' : 'bg-secondary';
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

            <!-- THANH PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Hiển thị <b><?= count($ds_account) ?></b> / <b><?= $total_rows ?></b> tài khoản (Trang <?= $page ?>/<?= $total_page ?>)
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
                            <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('accounts') . '?' . http_build_query($query_params) ?>">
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
    const NEXT_CODE_STR      = <?= json_encode((string) $next_code, $jsFlags) ?>;
    const ITEMS_MAP          = <?= json_encode((object) $items_map, $jsFlags) ?: '{}' ?>;
    const VALID_STATUSES     = ['Hoạt động', 'Khóa'];
    const SERVER_FORM_MODE   = <?= json_encode($form_mode, $jsFlags) ?>;
    const SERVER_FORM_ID     = <?= (int) $form_id ?>;
    const SERVER_FORM_ERRORS = <?= json_encode((object) $form_errors, $jsFlags) ?: '{}' ?>;
    const SERVER_FORM_OLD    = <?= json_encode($form_old, $jsFlags) ?: 'null' ?>;
    const SERVER_REOPEN_ITEM = <?= json_encode($reopen_item, $jsFlags) ?: 'null' ?>;

    const FIELD_MAP = {
        user_id:    { input: 'card_user_id',    err: 'err_user_id' },
        username:   { input: 'card_username',   err: 'err_username' },
        password:   { input: 'card_password',   err: 'err_password' },
        trang_thai: { input: 'card_trang_thai', err: 'err_trang_thai' },
    };

    let currentMode = '';

    function clearFieldError(fieldKey) {
        const cfg = FIELD_MAP[fieldKey];
        if (!cfg) return;
        const el  = byId(cfg.input);
        const err = byId(cfg.err);
        if (el)  el.classList.remove('is-invalid');
        if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
    }

    function clearAllErrors() {
        Object.keys(FIELD_MAP).forEach(clearFieldError);
    }

    function setFieldError(fieldKey, message) {
        const cfg = FIELD_MAP[fieldKey];
        if (!cfg || !message) return;
        const el  = byId(cfg.input);
        const err = byId(cfg.err);
        if (el)  el.classList.add('is-invalid');
        if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
    }

    function applyFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach(key => setFieldError(key, errors[key]));

        const order = ['user_id', 'username', 'password', 'trang_thai'];
        for (const k of order) {
            if (errors[k] && FIELD_MAP[k]) {
                const target = byId(FIELD_MAP[k].input);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof target.focus === 'function') target.focus({ preventScroll: true });
                }
                break;
            }
        }
    }

    function validateUserField() {
        const val = byId('card_user_id')?.value.trim() || '';
        return (/^[1-9]\d*$/.test(val)) ? '' : 'Vui lòng chọn nhân viên để lập tài khoản.';
    }

    function validateUsernameField() {
        const val = byId('card_username')?.value.trim() || '';
        if (val === '') return 'Tên đăng nhập không được để trống.';
        if (!/^[a-zA-Z]{3,50}$/.test(val)) {
            return 'Tên đăng nhập phải dài từ 3 đến 50 ký tự và chỉ gồm chữ cái (a-z, A-Z).';
        }
        return '';
    }

    function validatePasswordField() {
        const val = byId('card_password')?.value.trim() || '';
        if (currentMode === 'add') {
            if (val === '') return 'Mật khẩu không được để trống.';
            if (val.length < 6) return 'Mật khẩu phải có ít nhất 6 ký tự.';
        } else if (val !== '' && val.length < 6) {
            return 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        }
        return '';
    }

    function validateStatusField() {
        const val = byId('card_trang_thai')?.value || '';
        return VALID_STATUSES.includes(val) ? '' : 'Trạng thái tài khoản không hợp lệ.';
    }

    function ensureUserOption(selectEl, userId, code, name) {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-user-opt').forEach(opt => opt.remove());

        const idStr = String(userId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some(opt => opt.value === idStr);
        if (!exists) {
            const opt          = document.createElement('option');
            opt.value          = idStr;
            opt.className      = 'temp-user-opt';
            opt.dataset.hasAcc = '0';
            opt.textContent    = `${code || ('NV' + idStr.padStart(3, '0'))} - ${name || 'Nhân viên không rõ'}`;
            selectEl.appendChild(opt);
        }
    }

    function setTableDimmed(isDimmed) {
        const tableCard = byId('itemTableCard');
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

    function togglePassword() {
        const passInput = byId('card_password');
        const icon      = byId('iconTogglePass');
        if (!passInput || !icon || passInput.disabled) return;

        if (passInput.getAttribute('type') === 'password') {
            passInput.setAttribute('type', 'text');
            icon.className = 'bi bi-eye-slash';
        } else {
            passInput.setAttribute('type', 'password');
            icon.className = 'bi bi-eye';
        }
        passInput.focus();
    }

    function openItemCard(mode, item = null, oldData = null) {
        const card       = byId('itemActionCard');
        const header     = byId('cardHeader');
        const title      = byId('cardTitle');
        const btnSave    = byId('btnSaveCard');
        const btnDelete  = byId('btnDeleteCard');
        const warnBox    = byId('deleteWarningBox');
        const actionType = byId('card_action_type');
        const lblPass    = byId('lbl_password');
        const passInput  = byId('card_password');
        const btnToggle  = byId('btnTogglePass');
        const iconToggle = byId('iconTogglePass');
        const userSelect = byId('card_user_id');
        const statusSel  = byId('card_trang_thai');
        const fields     = document.querySelectorAll('#itemActionCard .editable-field');

        if (!card || !header || !title || !actionType || !userSelect || !passInput || !statusSel) return;

        clearAllErrors();
        currentMode = mode;

        if (warnBox)    warnBox.classList.add('d-none');
        if (btnSave)    btnSave.classList.add('d-none');
        if (btnDelete)  btnDelete.classList.add('d-none');
        if (btnToggle)  btnToggle.classList.remove('d-none');
        if (iconToggle) iconToggle.className = 'bi bi-eye';
        passInput.setAttribute('type', 'password');
        passInput.value = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);

        if (mode === 'add') {
            ensureUserOption(userSelect, '', '', '');
            actionType.value             = 'add';
            byId('card_id').value        = '';
            byId('card_id_display').value = NEXT_CODE_STR;
            userSelect.value             = hasOldKey('user_id') ? String(oldData.user_id ?? '') : '';
            byId('card_username').value  = hasOldKey('username') ? String(oldData.username ?? '') : '';
            statusSel.value              = hasOldKey('trang_thai') ? String(oldData.trang_thai ?? 'Hoạt động') : 'Hoạt động';
            passInput.placeholder        = 'Nhập mật khẩu (ít nhất 6 ký tự)...';
            if (lblPass) lblPass.innerHTML = 'Mật khẩu <span class="text-danger">*</span>';

            // Khóa các nhân viên đã có tài khoản khi thêm mới
            Array.from(userSelect.options).forEach(opt => {
                opt.disabled = (opt.value !== '' && opt.dataset.hasAcc === '1');
            });

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Cấp tài khoản mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            fields.forEach(el => el.disabled = false);

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Cấp tài khoản';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            if (mode === 'delete' && item.vai_tro === 'super_admin') {
                return;
            }
            ensureUserOption(userSelect, item.user_id, item.ma_nv, item.ho_ten);
            byId('card_id').value         = item.id;
            byId('card_id_display').value = 'TK' + String(item.id).padStart(3, '0');
            userSelect.value              = hasOldKey('user_id') ? String(oldData.user_id ?? '') : String(item.user_id ?? '');
            byId('card_username').value   = hasOldKey('username') ? String(oldData.username ?? '') : (item.username || '');
            statusSel.value               = hasOldKey('trang_thai') ? String(oldData.trang_thai ?? 'Hoạt động') : (item.trang_thai || 'Hoạt động');

            // Cho phép chọn chính nhân viên hiện tại, khóa các nhân viên đã có TK khác
            Array.from(userSelect.options).forEach(opt => {
                opt.disabled = (opt.value !== '' && opt.dataset.hasAcc === '1' && opt.value !== String(item.user_id));
            });

            if (mode === 'view') {
                actionType.value      = 'view';
                if (lblPass) lblPass.innerHTML = 'Mật khẩu';
                passInput.placeholder = '••••••••';
                if (btnToggle) btnToggle.classList.add('d-none');

                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết tài khoản';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                actionType.value      = 'edit';
                if (lblPass) lblPass.innerHTML = 'Mật khẩu mới';
                passInput.placeholder = 'Để trống nếu giữ nguyên...';

                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa tài khoản';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                fields.forEach(el => el.disabled = false);

                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                actionType.value      = 'delete';
                if (lblPass) lblPass.innerHTML = 'Mật khẩu';
                passInput.placeholder = '••••••••';
                if (btnToggle) btnToggle.classList.add('d-none');

                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm tài khoản';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);

                if (warnBox)   warnBox.classList.remove('d-none');
                if (btnDelete) btnDelete.classList.remove('d-none');
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeItemCard() {
        clearAllErrors();
        currentMode = '';
        const card = byId('itemActionCard');
        if (card) card.classList.add('d-none');
        setTableDimmed(false);
    }

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;
        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'add') {
            openItemCard('add');
        } else if (action === 'close') {
            closeItemCard();
        } else if (action === 'view' || action === 'edit' || action === 'delete') {
            const id   = trigger.dataset.id || '';
            const item = ITEMS_MAP[id];
            if (!item) {
                console.error('Không tìm thấy dữ liệu tài khoản id =', id, ITEMS_MAP);
                return;
            }
            openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form       = byId('accountActionForm');
        const userSelect = byId('card_user_id');
        const inputUser  = byId('card_username');
        const inputPass  = byId('card_password');
        const selectSt   = byId('card_trang_thai');
        const btnToggle  = byId('btnTogglePass');

        if (btnToggle) {
            btnToggle.addEventListener('click', togglePassword);
        }

        if (userSelect) {
            userSelect.addEventListener('change', () => clearFieldError('user_id'));
        }

        if (inputUser) {
            inputUser.addEventListener('input', () => clearFieldError('username'));
            inputUser.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateUsernameField();
                if (msg) setFieldError('username', msg);
                else clearFieldError('username');
            });
        }

        if (inputPass) {
            inputPass.addEventListener('input', () => clearFieldError('password'));
            inputPass.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validatePasswordField();
                if (msg) setFieldError('password', msg);
                else clearFieldError('password');
            });
        }

        if (selectSt) {
            selectSt.addEventListener('change', () => clearFieldError('trang_thai'));
        }

        if (form) {
            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';
                if (action === 'delete') return;
                if (action === 'view') {
                    e.preventDefault();
                    return;
                }

                const errors    = {};
                const errUser   = validateUserField();
                const errName   = validateUsernameField();
                const errPass   = validatePasswordField();
                const errStatus = validateStatusField();

                if (errUser)   errors.user_id    = errUser;
                if (errName)   errors.username   = errName;
                if (errPass)   errors.password   = errPass;
                if (errStatus) errors.trang_thai = errStatus;

                if (Object.keys(errors).length > 0) {
                    e.preventDefault();
                    applyFieldErrors(errors);
                }
            });
        }

        if (SERVER_FORM_MODE === 'add') {
            openItemCard('add', null, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        } else if (SERVER_FORM_MODE === 'edit' && SERVER_FORM_ID > 0) {
            const fallbackItem = SERVER_REOPEN_ITEM || {
                id: SERVER_FORM_ID,
                user_id: SERVER_FORM_OLD?.user_id ?? '',
                username: SERVER_FORM_OLD?.username ?? '',
                trang_thai: SERVER_FORM_OLD?.trang_thai ?? 'Hoạt động',
                ma_nv: '',
                ho_ten: '',
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();
</script>
<?= $this->endSection() ?>