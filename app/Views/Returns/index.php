<?php
/**
 * @var string $keyword
 * @var string $ngay_loc
 * @var int    $limit
 * @var array  $ds_phieu_tra
 * @var array  $map_chi_tiet_tra
 * @var array  $ds_phieu_muon_all
 * @var array  $map_pm_books
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $next_code
 * @var string $today
 * @var int    $trashed_count
 */

$form_errors   = session()->getFlashdata('form_errors') ?? [];
$form_mode     = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id       = (int) (session()->getFlashdata('form_id') ?? 0);
$form_old      = session()->getFlashdata('form_old') ?? null;
$trashed_count = (int) ($trashed_count ?? 0);
$reopen_item   = null;
$items_map     = [];
?>

<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>
<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Quản lý phiếu trả</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('returns/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Tạo phiếu trả mới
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
                        <a href="<?= base_url('returns/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM, LỌC NGÀY TRẢ & SỐ DÒNG / TRANG -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('returns') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã, tên hoặc SĐT..." value="<?= esc($keyword) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <input type="date" name="ngay_tra" class="form-control"
                                   value="<?= esc($ngay_loc) ?>"
                                   onchange="this.form.submit()" title="Lọc theo ngày trả">
                        </div>

                        <div class="col-md-2">
                            <select name="limit" class="form-select" onchange="this.form.submit()" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <?php if ($keyword !== '' || $ngay_loc !== '' || ($limit ?? 10) != 10): ?>
                            <div class="col-md-2">
                                <a href="<?= base_url('returns') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu trả</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-danger d-none mb-3" id="cardInlineError"></div>

                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Phiếu trả sẽ được chuyển vào mục
                    <a href="<?= base_url('returns/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và giữ nguyên chi tiết sách trả để có thể khôi phục lại.
                    <div class="mt-1 small" id="deleteReturnImpact"></div>
                </div>

                <form method="POST" action="<?= base_url('returns/handle') ?>" id="returnActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <!-- Hàng 1: Mã phiếu trả - Phiếu mượn - Ngày trả -->
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Mã phiếu trả</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="card_phieu_muon_id">
                                Phiếu mượn liên kết <span class="text-danger">*</span>
                            </label>
                            <select name="phieu_muon_id" id="card_phieu_muon_id" class="form-select editable-field">
                                <option value="">-- Chọn phiếu mượn cần trả --</option>
                                <?php foreach ($ds_phieu_muon_all as $pm):
                                    $pmNgayMuon = !empty($pm['ngay_muon']) ? substr((string) $pm['ngay_muon'], 0, 10) : '';
                                    $pmHanTra   = !empty($pm['han_tra']) ? substr((string) $pm['han_tra'], 0, 10) : '';
                                    $pmDeleted  = (int) ($pm['deleted_at'] ?? 0);
                                    $pmHasRet   = (int) ($pm['has_return'] ?? 0);
                                ?>
                                    <option value="<?= esc($pm['id']) ?>"
                                            data-ngay-muon="<?= esc($pmNgayMuon) ?>"
                                            data-han-tra="<?= esc($pmHanTra) ?>"
                                            data-trang-thai="<?= esc($pm['trang_thai']) ?>"
                                            data-deleted="<?= $pmDeleted ?>"
                                            data-has-return="<?= $pmHasRet ?>">
                                        <?= sprintf('PM%03d', (int) $pm['id']) ?> - <?= esc($pm['ho_ten_nguoi_muon']) ?>
                                        (Mượn: <?= $pmNgayMuon !== '' ? date('d/m/Y', strtotime($pmNgayMuon)) : '-' ?> | <?= esc($pm['trang_thai']) ?><?= $pmDeleted === 1 ? ' - Đã xóa' : '' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-none" id="err_phieu_muon_id"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_ngay_tra">
                                Ngày trả sách <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngay_tra" id="card_ngay_tra"
                                   class="form-control editable-field"
                                   max="<?= esc($today) ?>">
                            <div class="invalid-feedback d-none" id="err_ngay_tra"></div>
                            <div class="form-text small" id="ngay_tra_hint">Tối đa là hôm nay (<?= date('d/m/Y', strtotime($today)) ?>)</div>
                        </div>

                        <!-- Hàng 2: Toàn bộ sách của phiếu mượn -->
                        <div class="col-12 mt-4">
                            <label class="form-label fw-semibold mb-2">
                                <i class="bi bi-journal-check me-1"></i> Toàn bộ sách trả theo phiếu mượn
                            </label>

                            <div class="table-responsive border rounded" id="bookDetailTableWrap">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" width="110">Mã sách</th>
                                            <th>Tên sách</th>
                                            <th class="text-center" width="130">Số lượng trả</th>
                                            <th class="text-center" width="220">Tình trạng sách khi trả</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bookDetailBody">
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">
                                                Vui lòng chọn phiếu mượn ở trên để hiển thị danh sách sách cần trả.
                                            </td>
                                        </tr>
                                    </tbody>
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

        <!-- BẢNG DANH SÁCH PHIẾU TRẢ -->
        <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="105">Mã phiếu trả</th>
                            <th class="text-center" width="130">Mã phiếu mượn</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="130">SĐT</th>
                            <th class="text-center" width="120">Ngày trả</th>
                            <th class="text-center" width="115">Số sách trả</th>
                            <th class="text-center" width="130">Tình trạng hạn</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_phieu_tra)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu phiếu trả phù hợp.</td></tr>
                        <?php else: foreach ($ds_phieu_tra as $pt):
                            $pt_id          = (int) $pt['id'];
                            $pm_id          = (int) $pt['phieu_muon_id'];
                            $han_tra_ymd    = !empty($pt['han_tra']) ? substr((string) $pt['han_tra'], 0, 10) : '';
                            $ngay_tra_ymd   = !empty($pt['ngay_tra']) ? substr((string) $pt['ngay_tra'], 0, 10) : '';
                            $is_late        = ($han_tra_ymd !== '' && $ngay_tra_ymd !== '' && $ngay_tra_ymd > $han_tra_ymd);
                            $pm_deleted     = (int) ($pt['pm_deleted_at'] ?? 0) === 1;
                            $pt['chi_tiet'] = $map_chi_tiet_tra[$pt_id] ?? [];

                            $items_map[$pt_id] = $pt;

                            if ($form_mode === 'edit' && $form_id > 0 && $pt_id === $form_id) {
                                $reopen_item = $pt;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= sprintf('PT%03d', $pt_id) ?>
                                </td>
                                <td class="text-center text-nowrap fw-semibold text-primary">
                                    <?= sprintf('PM%03d', $pm_id) ?>
                                    <?php if ($pm_deleted): ?>
                                        <span class="badge bg-secondary-subtle text-secondary ms-1">Đã xóa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold"><?= esc($pt['ho_ten_nguoi_muon'] ?? 'Không rõ') ?></td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pt['so_dien_thoai_nguoi_muon'])
                                        ? esc($pt['so_dien_thoai_nguoi_muon'])
                                        : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pt['ngay_tra']) ? date('d/m/Y', strtotime($pt['ngay_tra'])) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= (int) $pt['tong_sach_tra'] ?> quyển</span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?php if ($is_late): ?>
                                        <span class="badge bg-danger">Trả trễ hạn</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Đúng hạn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $pt_id ?>">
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
                    Hiển thị <b><?= count($ds_phieu_tra) ?></b> / <b><?= $total_rows ?></b> phiếu trả (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <?php if ($total_page >= 1):
                    $query_params = [];
                    if ($keyword !== '')      $query_params['keyword']  = $keyword;
                    if ($ngay_loc !== '')     $query_params['ngay_tra'] = $ngay_loc;
                    if (($limit ?? 10) != 10) $query_params['limit']    = $limit;
                ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page - 1; ?>
                            <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>">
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
    const byId             = (id) => document.getElementById(id);
    const TODAY_STR        = <?= json_encode((string) $today, $jsFlags) ?>;
    const NEXT_CODE_STR    = <?= json_encode((string) $next_code, $jsFlags) ?>;
    const ITEMS_MAP        = <?= json_encode((object) $items_map, $jsFlags) ?: '{}' ?>;
    const PM_BOOKS_MAP     = <?= json_encode((object) ($map_pm_books ?? []), $jsFlags) ?: '{}' ?>;
    const VALID_CONDITIONS = ['Bình thường', 'Hư hỏng nhẹ', 'Mất / Hư hỏng nặng'];

    const SERVER_FORM_MODE   = <?= json_encode($form_mode, $jsFlags) ?>;
    const SERVER_FORM_ID     = <?= (int) $form_id ?>;
    const SERVER_FORM_ERRORS = <?= json_encode((object) $form_errors, $jsFlags) ?: '{}' ?>;
    const SERVER_FORM_OLD    = <?= json_encode($form_old, $jsFlags) ?: 'null' ?>;
    const SERVER_REOPEN_ITEM = <?= json_encode($reopen_item, $jsFlags) ?: 'null' ?>;

    let currentMode         = '';
    let currentOriginalPmId = '';
    let currentOriginalList = [];

    function formatDateVN(dateStr) {
        if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return dateStr || '';
        const [y, m, d] = dateStr.split('-');
        return `${d}/${m}/${y}`;
    }

    function isValidDateStr(dateStr) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return false;
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt        = new Date(y, m - 1, d);
        return dt.getFullYear() === y && dt.getMonth() === (m - 1) && dt.getDate() === d;
    }

    function buildTinhTrangMapFromOld(oldData) {
        const map = {};
        if (!oldData || !Array.isArray(oldData.sach_id)) return map;
        const tts = Array.isArray(oldData.tinh_trang) ? oldData.tinh_trang : [];
        oldData.sach_id.forEach((sId, idx) => {
            if (sId) map[String(sId)] = String(tts[idx] ?? 'Bình thường');
        });
        return map;
    }

    function clearFieldError(fieldKey) {
        if (fieldKey === 'phieu_muon_id') {
            const el  = byId('card_phieu_muon_id');
            const err = byId('err_phieu_muon_id');
            if (el)  el.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'ngay_tra') {
            const el  = byId('card_ngay_tra');
            const err = byId('err_ngay_tra');
            if (el)  el.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            if (wrap) wrap.classList.remove('border-danger');
            if (err)  { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = ''; box.classList.add('d-none'); }
        }
    }

    function clearAllErrors() {
        ['phieu_muon_id', 'ngay_tra', 'chi_tiet', 'general'].forEach(clearFieldError);
        document.querySelectorAll('#bookDetailBody select.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function setFieldError(fieldKey, message) {
        if (!message) return;
        if (fieldKey === 'phieu_muon_id') {
            const el  = byId('card_phieu_muon_id');
            const err = byId('err_phieu_muon_id');
            if (el)  el.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'ngay_tra') {
            const el  = byId('card_ngay_tra');
            const err = byId('err_ngay_tra');
            if (el)  el.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            if (wrap) wrap.classList.add('border-danger');
            if (err)  { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = message; box.classList.remove('d-none'); }
        }
    }

    function applyFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach(key => setFieldError(key, errors[key]));

        const order = ['phieu_muon_id', 'ngay_tra', 'chi_tiet'];
        for (const k of order) {
            if (errors[k]) {
                const target = (k === 'phieu_muon_id') ? byId('card_phieu_muon_id')
                    : (k === 'ngay_tra') ? byId('card_ngay_tra')
                    : byId('bookDetailTableWrap');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof target.focus === 'function') target.focus({ preventScroll: true });
                }
                break;
            }
        }
    }

    function validatePhieuMuonField() {
        const selectPm = byId('card_phieu_muon_id');
        if (!selectPm) return '';
        const val = selectPm.value.trim();

        if (!val) return 'Vui lòng chọn phiếu mượn cần trả.';

        const opt = selectPm.options[selectPm.selectedIndex];
        if (!opt) return 'Phiếu mượn không hợp lệ.';

        const isChangingPm = (currentMode === 'add') || (val !== currentOriginalPmId);
        if (isChangingPm) {
            if (opt.dataset.deleted === '1') {
                return 'Phiếu mượn này đã bị xóa mềm, không thể lập hoặc chuyển sang phiếu này.';
            }
            if (opt.dataset.hasReturn === '1') {
                return 'Phiếu mượn này đã được lập phiếu trả trước đó.';
            }
            if (opt.dataset.trangThai === 'Đã trả') {
                return 'Phiếu mượn này đã ở trạng thái Đã trả, không thể lập thêm phiếu trả.';
            }
        }
        return '';
    }

    function validateNgayTraField() {
        const inputTra = byId('card_ngay_tra');
        const selectPm = byId('card_phieu_muon_id');
        if (!inputTra) return '';
        const val = inputTra.value.trim();

        if (!val) return 'Vui lòng chọn ngày trả sách.';
        if (!isValidDateStr(val)) return 'Ngày trả không đúng định dạng.';
        if (TODAY_STR && val > TODAY_STR) {
            return `Ngày trả không được lớn hơn ngày hôm nay (${formatDateVN(TODAY_STR)}).`;
        }

        if (selectPm && selectPm.value) {
            const opt      = selectPm.options[selectPm.selectedIndex];
            const ngayMuon = (opt && opt.dataset.ngayMuon) ? opt.dataset.ngayMuon : '';
            if (ngayMuon && val < ngayMuon) {
                return `Ngày trả không được nhỏ hơn ngày mượn (${formatDateVN(ngayMuon)}).`;
            }
        }
        return '';
    }

    function validateChiTietField() {
        const selectPm = byId('card_phieu_muon_id');
        if (!selectPm || !selectPm.value) return '';

        const hiddenIds = document.querySelectorAll('#bookDetailBody input[name="sach_id[]"]');
        if (hiddenIds.length === 0) {
            return 'Phiếu mượn này không có dữ liệu chi tiết sách để trả.';
        }

        const selects = document.querySelectorAll('#bookDetailBody select[name="tinh_trang[]"]');
        let hasInvalid = false;
        selects.forEach(sel => {
            if (!VALID_CONDITIONS.includes(sel.value)) {
                sel.classList.add('is-invalid');
                hasInvalid = true;
            } else {
                sel.classList.remove('is-invalid');
            }
        });
        return hasInvalid ? 'Tình trạng sách khi trả không hợp lệ.' : '';
    }

    function renderReturnBooks(bookList, isDisabled = false, overrideTinhTrang = null) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!Array.isArray(bookList) || bookList.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan     = 4;
            td.className   = 'text-center text-muted py-3';
            td.textContent = (byId('card_phieu_muon_id')?.value)
                ? 'Phiếu mượn này chưa có dữ liệu sách.'
                : 'Vui lòng chọn phiếu mượn ở trên để hiển thị danh sách sách cần trả.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        bookList.forEach(item => {
            const sachId    = parseInt(item.sach_id ?? 0, 10);
            const soLuong   = parseInt(item.so_luong ?? 0, 10);
            const isDeleted = parseInt(item.sach_deleted_at ?? 0, 10) === 1;
            const tt        = (overrideTinhTrang && overrideTinhTrang[String(sachId)] !== undefined)
                ? overrideTinhTrang[String(sachId)]
                : (item.tinh_trang || 'Bình thường');

            const tr = document.createElement('tr');

            const tdCode       = document.createElement('td');
            tdCode.className   = 'text-center text-secondary fw-semibold';
            tdCode.textContent = 'Sách' + String(sachId).padStart(3, '0');
            const hidden       = document.createElement('input');
            hidden.type        = 'hidden';
            hidden.name        = 'sach_id[]';
            hidden.value       = String(sachId);
            tdCode.appendChild(hidden);

            const tdName       = document.createElement('td');
            tdName.className   = 'fw-semibold';
            tdName.textContent = item.ten_sach || ('Sách #' + sachId);
            if (isDeleted) {
                const badge       = document.createElement('span');
                badge.className   = 'badge bg-secondary-subtle text-secondary ms-1';
                badge.textContent = 'Đã xóa';
                tdName.appendChild(badge);
            }

            const tdQty          = document.createElement('td');
            tdQty.className      = 'text-center';
            const badgeQty       = document.createElement('span');
            badgeQty.className   = 'badge bg-primary';
            badgeQty.textContent = `${soLuong} quyển`;
            tdQty.appendChild(badgeQty);

            const tdStatus = document.createElement('td');
            const sel      = document.createElement('select');
            sel.name       = 'tinh_trang[]';
            sel.className  = 'form-select form-select-sm editable-field';
            sel.disabled   = isDisabled;
            VALID_CONDITIONS.forEach(cond => {
                const opt       = document.createElement('option');
                opt.value       = cond;
                opt.textContent = cond;
                if (cond === tt) opt.selected = true;
                sel.appendChild(opt);
            });
            sel.addEventListener('change', () => {
                sel.classList.remove('is-invalid');
                clearFieldError('chi_tiet');
            });
            tdStatus.appendChild(sel);

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdQty);
            tr.appendChild(tdStatus);
            tbody.appendChild(tr);
        });
    }

    function onSelectPhieuMuon(autoFillBooks = false, clampValue = true, overrideTinhTrang = null) {
        const selectPm = byId('card_phieu_muon_id');
        const inputTra = byId('card_ngay_tra');
        const hint     = byId('ngay_tra_hint');
        if (!selectPm || !inputTra) return;

        const opt = selectPm.options[selectPm.selectedIndex];

        if (opt && opt.value) {
            const ngayMuon = opt.dataset.ngayMuon || '';
            if (ngayMuon) {
                if (clampValue) inputTra.min = ngayMuon;
                else inputTra.removeAttribute('min');
                if (hint) hint.textContent = `Từ ${formatDateVN(ngayMuon)} đến tối đa ${formatDateVN(TODAY_STR)}`;
            } else {
                inputTra.removeAttribute('min');
                if (hint) hint.textContent = `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
            }

            if (autoFillBooks) {
                const books = (currentMode === 'edit' && opt.value === currentOriginalPmId && currentOriginalList.length > 0)
                    ? currentOriginalList
                    : (PM_BOOKS_MAP[opt.value] || []);
                renderReturnBooks(books, false, overrideTinhTrang);
            }
        } else {
            inputTra.removeAttribute('min');
            if (hint) hint.textContent = `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
            if (autoFillBooks) renderReturnBooks([], false);
        }

        if (currentMode === 'add' || currentMode === 'edit') {
            clearFieldError('phieu_muon_id');
            clearFieldError('chi_tiet');
            if (inputTra.value) {
                const errDate = validateNgayTraField();
                if (errDate) setFieldError('ngay_tra', errDate);
                else clearFieldError('ngay_tra');
            }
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

    function openItemCard(mode, item = null, oldData = null) {
        const card       = byId('itemActionCard');
        const header     = byId('cardHeader');
        const title      = byId('cardTitle');
        const btnSave    = byId('btnSaveCard');
        const btnDelete  = byId('btnDeleteCard');
        const warnBox    = byId('deleteWarningBox');
        const impactEl   = byId('deleteReturnImpact');
        const actionType = byId('card_action_type');
        const selectPm   = byId('card_phieu_muon_id');
        const inputTra   = byId('card_ngay_tra');
        const fields     = document.querySelectorAll('#itemActionCard .editable-field');

        if (!card || !header || !title || !actionType || !selectPm || !inputTra) return;

        clearAllErrors();
        currentMode = mode;

        if (warnBox)   warnBox.classList.add('d-none');
        if (btnSave)   btnSave.classList.add('d-none');
        if (btnDelete) btnDelete.classList.add('d-none');
        if (impactEl)  impactEl.textContent = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);
        const oldTtMap  = buildTinhTrangMapFromOld(oldData);

        if (mode === 'add') {
            currentOriginalPmId = '';
            currentOriginalList = [];

            if (byId('card_id'))         byId('card_id').value         = '';
            if (byId('card_id_display')) byId('card_id_display').value = NEXT_CODE_STR;

            selectPm.value = hasOldKey('phieu_muon_id') ? String(oldData.phieu_muon_id ?? '') : '';
            inputTra.value = hasOldKey('ngay_tra') ? String(oldData.ngay_tra ?? '') : TODAY_STR;

            Array.from(selectPm.options).forEach(opt => {
                if (opt.value) {
                    const unavailable = (opt.dataset.trangThai === 'Đã trả')
                        || (opt.dataset.hasReturn === '1')
                        || (opt.dataset.deleted === '1');
                    opt.hidden   = unavailable;
                    opt.disabled = unavailable;
                }
            });

            onSelectPhieuMuon(true, true, oldTtMap);

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu trả mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value = 'add';
            fields.forEach(el => el.disabled = false);

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Xác nhận trả sách';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            currentOriginalPmId = String(item.phieu_muon_id ?? '');
            currentOriginalList = Array.isArray(item.chi_tiet) ? item.chi_tiet : [];

            const pmIdVal = hasOldKey('phieu_muon_id') ? String(oldData.phieu_muon_id ?? '') : currentOriginalPmId;
            const ngayVal = hasOldKey('ngay_tra')
                ? String(oldData.ngay_tra ?? '')
                : String(item.ngay_tra || TODAY_STR).slice(0, 10);

            Array.from(selectPm.options).forEach(opt => {
                if (!opt.value) return;
                if (mode === 'edit') {
                    const isCurrent   = (opt.value === currentOriginalPmId);
                    const unavailable = !isCurrent && (
                        opt.dataset.trangThai === 'Đã trả'
                        || opt.dataset.hasReturn === '1'
                        || opt.dataset.deleted === '1'
                    );
                    opt.hidden   = unavailable;
                    opt.disabled = unavailable;
                } else {
                    opt.hidden   = false;
                    opt.disabled = false;
                }
            });

            if (byId('card_id'))         byId('card_id').value         = item.id;
            if (byId('card_id_display')) byId('card_id_display').value = 'PT' + String(item.id).padStart(3, '0');
            selectPm.value = pmIdVal;
            inputTra.value = ngayVal;

            const isLocked = (mode === 'view' || mode === 'delete');
            onSelectPhieuMuon(false, mode === 'edit');

            let details = [];
            if (pmIdVal) {
                details = (pmIdVal === currentOriginalPmId && currentOriginalList.length > 0)
                    ? currentOriginalList
                    : (PM_BOOKS_MAP[pmIdVal] || []);
            }
            renderReturnBooks(details, isLocked, oldData ? oldTtMap : null);

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu trả';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                actionType.value = 'view';
                document.querySelectorAll('#itemActionCard .editable-field').forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu trả';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value = 'edit';
                document.querySelectorAll('#itemActionCard .editable-field').forEach(el => el.disabled = false);

                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm phiếu trả';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                actionType.value = 'delete';
                document.querySelectorAll('#itemActionCard .editable-field').forEach(el => el.disabled = true);

                if (impactEl) {
                    let deductCount = 0;
                    details.forEach(ct => {
                        if ((ct.tinh_trang || 'Bình thường') !== 'Mất / Hư hỏng nặng') {
                            deductCount += parseInt(ct.so_luong ?? 0, 10);
                        }
                    });
                    const pmCode = 'PM' + String(item.phieu_muon_id || '').padStart(3, '0');
                    impactEl.textContent = `Khi xóa mềm, hệ thống sẽ trừ lại ${deductCount} quyển sách khỏi kho (không tính sách mất/hư hỏng nặng) và hoàn tác trạng thái phiếu mượn ${pmCode}.`;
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
        const card = byId('itemActionCard');
        clearAllErrors();
        currentMode = '';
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
                console.error('Không tìm thấy dữ liệu phiếu trả id =', id, ITEMS_MAP);
                return;
            }
            openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form     = byId('returnActionForm');
        const selectPm = byId('card_phieu_muon_id');
        const inputTra = byId('card_ngay_tra');

        if (selectPm) {
            selectPm.addEventListener('change', () => onSelectPhieuMuon(true, true));
        }

        if (inputTra) {
            inputTra.addEventListener('input', () => clearFieldError('ngay_tra'));
            inputTra.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateNgayTraField();
                if (msg) setFieldError('ngay_tra', msg);
                else clearFieldError('ngay_tra');
            });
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
                const errPm     = validatePhieuMuonField();
                const errDate   = validateNgayTraField();
                const errDetail = validateChiTietField();

                if (errPm)     errors.phieu_muon_id = errPm;
                if (errDate)   errors.ngay_tra      = errDate;
                if (errDetail) errors.chi_tiet      = errDetail;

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
                phieu_muon_id: SERVER_FORM_OLD?.phieu_muon_id ?? '',
                ngay_tra: SERVER_FORM_OLD?.ngay_tra ?? '',
                chi_tiet: [],
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();
</script>
<?= $this->endSection() ?>