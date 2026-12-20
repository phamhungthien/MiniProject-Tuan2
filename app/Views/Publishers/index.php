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
$reopen_item   = null;
$items_map     = [];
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
                        <a href="<?= base_url('publishers/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('publishers') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-7">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã NXB, tên, email hoặc SĐT..." value="<?= esc($keyword) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <select name="limit" class="form-select" onchange="this.form.submit()" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <?php if ($keyword !== '' || ($limit ?? 10) != 10): ?>
                            <div class="col-md-3">
                                <a href="<?= base_url('publishers') ?>"
                                   class="btn btn-outline-danger w-100" title="Đặt lại">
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
                    <tbody>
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

            <!-- THANH PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Hiển thị <b><?= count($ds_nxb) ?></b> / <b><?= $total_rows ?></b> nhà xuất bản (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <?php if ($total_page >= 1):
                    $query_params = [];
                    if ($keyword !== '')      $query_params['keyword'] = $keyword;
                    if (($limit ?? 10) != 10) $query_params['limit']   = $limit;
                ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page - 1; ?>
                            <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('publishers') . '?' . http_build_query($query_params) ?>">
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
    const SERVER_FORM_MODE   = <?= json_encode($form_mode, $jsFlags) ?>;
    const SERVER_FORM_ID     = <?= (int) $form_id ?>;
    const SERVER_FORM_ERRORS = <?= json_encode((object) $form_errors, $jsFlags) ?: '{}' ?>;
    const SERVER_FORM_OLD    = <?= json_encode($form_old, $jsFlags) ?: 'null' ?>;
    const SERVER_REOPEN_ITEM = <?= json_encode($reopen_item, $jsFlags) ?: 'null' ?>;

    const FIELD_MAP = {
        ten_nxb:       { input: 'card_ten_nxb',       err: 'err_ten_nxb' },
        email:         { input: 'card_email',         err: 'err_email' },
        so_dien_thoai: { input: 'card_so_dien_thoai', err: 'err_so_dien_thoai' },
        dia_chi:       { input: 'card_dia_chi',       err: 'err_dia_chi' },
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

        const order = ['ten_nxb', 'email', 'so_dien_thoai', 'dia_chi'];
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

    function validateTenNxbField() {
        const val = byId('card_ten_nxb')?.value.trim() || '';
        return val !== '' ? '' : 'Tên nhà xuất bản không được để trống.';
    }

    function validateEmailField() {
        const val = byId('card_email')?.value.trim() || '';
        if (val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            return 'Định dạng email không hợp lệ.';
        }
        return '';
    }

    function validatePhoneField() {
        const val = byId('card_so_dien_thoai')?.value.trim() || '';
        if (val !== '' && !/^[0-9]{9,15}$/.test(val)) {
            return 'Số điện thoại chỉ gồm chữ số (từ 9 đến 15 số).';
        }
        return '';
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

    function openItemCard(mode, item = null, oldData = null) {
        const card         = byId('itemActionCard');
        const header       = byId('cardHeader');
        const title        = byId('cardTitle');
        const btnSave      = byId('btnSaveCard');
        const btnDelete    = byId('btnDeleteCard');
        const warnBox      = byId('deleteWarningBox');
        const impactEl     = byId('deleteBookImpact');
        const actionType   = byId('card_action_type');
        const colTenNxb    = byId('col_ten_nxb');
        const colSoDauSach = byId('col_so_dau_sach');
        const fields       = document.querySelectorAll('#itemActionCard .editable-field');

        if (!card || !header || !title || !actionType || !colTenNxb || !colSoDauSach) return;

        clearAllErrors();
        currentMode = mode;

        if (warnBox)   warnBox.classList.add('d-none');
        if (btnSave)   btnSave.classList.add('d-none');
        if (btnDelete) btnDelete.classList.add('d-none');
        if (impactEl)  impactEl.textContent = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);

        if (mode === 'add') {
            colSoDauSach.classList.add('d-none');
            colTenNxb.className = 'col-md-9';

            actionType.value                  = 'add';
            byId('card_id').value             = '';
            byId('card_id_display').value     = NEXT_CODE_STR;
            byId('card_ten_nxb').value        = hasOldKey('ten_nxb') ? String(oldData.ten_nxb ?? '') : '';
            byId('card_so_dau_sach').value    = '0 đầu sách';
            byId('card_email').value          = hasOldKey('email') ? String(oldData.email ?? '') : '';
            byId('card_so_dien_thoai').value  = hasOldKey('so_dien_thoai') ? String(oldData.so_dien_thoai ?? '') : '';
            byId('card_dia_chi').value        = hasOldKey('dia_chi') ? String(oldData.dia_chi ?? '') : '';

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Thêm nhà xuất bản mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            fields.forEach(el => el.disabled = false);

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm NXB';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            const bookCount = parseInt(item.so_dau_sach ?? 0, 10);

            colSoDauSach.classList.remove('d-none');
            colTenNxb.className = 'col-md-6';

            byId('card_id').value            = item.id;
            byId('card_id_display').value    = item.ma_nxb || ('NXB' + String(item.id).padStart(3, '0'));
            byId('card_ten_nxb').value       = hasOldKey('ten_nxb') ? String(oldData.ten_nxb ?? '') : (item.ten_nxb || '');
            byId('card_so_dau_sach').value   = bookCount + ' đầu sách';
            byId('card_email').value         = hasOldKey('email') ? String(oldData.email ?? '') : (item.email || '');
            byId('card_so_dien_thoai').value = hasOldKey('so_dien_thoai') ? String(oldData.so_dien_thoai ?? '') : (item.so_dien_thoai || '');
            byId('card_dia_chi').value       = hasOldKey('dia_chi') ? String(oldData.dia_chi ?? '') : (item.dia_chi || '');

            if (mode === 'view') {
                actionType.value = 'view';
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết nhà xuất bản';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                actionType.value = 'edit';
                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa nhà xuất bản';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                fields.forEach(el => el.disabled = false);

                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                actionType.value = 'delete';
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm nhà xuất bản';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);

                if (bookCount > 0 && impactEl) {
                    impactEl.textContent = 'Hiện có ' + bookCount + ' đầu sách thuộc NXB này. Liên kết vẫn được giữ để khôi phục, và trên bảng sách sẽ hiển thị nhãn (Đã xóa).';
                }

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
                console.error('Không tìm thấy dữ liệu NXB id =', id, ITEMS_MAP);
                return;
            }
            openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form       = byId('publisherActionForm');
        const inputName  = byId('card_ten_nxb');
        const inputEmail = byId('card_email');
        const inputPhone = byId('card_so_dien_thoai');
        const inputAddr  = byId('card_dia_chi');

        if (inputName) {
            inputName.addEventListener('input', () => clearFieldError('ten_nxb'));
        }

        if (inputEmail) {
            inputEmail.addEventListener('input', () => clearFieldError('email'));
            inputEmail.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateEmailField();
                if (msg) setFieldError('email', msg);
                else clearFieldError('email');
            });
        }

        if (inputPhone) {
            inputPhone.addEventListener('input', () => clearFieldError('so_dien_thoai'));
            inputPhone.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validatePhoneField();
                if (msg) setFieldError('so_dien_thoai', msg);
                else clearFieldError('so_dien_thoai');
            });
        }

        if (inputAddr) {
            inputAddr.addEventListener('input', () => clearFieldError('dia_chi'));
        }

        if (form) {
            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';
                if (action === 'delete') return;
                if (action === 'view') {
                    e.preventDefault();
                    return;
                }

                const errors   = {};
                const errName  = validateTenNxbField();
                const errEmail = validateEmailField();
                const errPhone = validatePhoneField();

                if (errName)  errors.ten_nxb       = errName;
                if (errEmail) errors.email         = errEmail;
                if (errPhone) errors.so_dien_thoai = errPhone;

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
                ma_nxb: 'NXB' + String(SERVER_FORM_ID).padStart(3, '0'),
                ten_nxb: SERVER_FORM_OLD?.ten_nxb ?? '',
                email: SERVER_FORM_OLD?.email ?? '',
                so_dien_thoai: SERVER_FORM_OLD?.so_dien_thoai ?? '',
                dia_chi: SERVER_FORM_OLD?.dia_chi ?? '',
                so_dau_sach: 0,
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();
</script>
<?= $this->endSection() ?>