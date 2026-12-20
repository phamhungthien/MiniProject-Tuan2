<?php
/**
 * @var string $keyword
 * @var string $trang_thai
 * @var int    $limit
 * @var array  $ds_phieu_muon
 * @var array  $map_chi_tiet
 * @var array  $map_phieu_tra
 * @var array  $map_min_ngay_tra
 * @var array  $ds_users
 * @var array  $ds_sach
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $next_code
 * @var string $today
 * @var string $default_due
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
        <h3 class="mb-0">Quản lý phiếu mượn</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('borrows/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới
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
                        <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM, LỌC TRẠNG THÁI & SỐ DÒNG / TRANG -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('borrows') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã (PM001), tên, SĐT hoặc email..." value="<?= esc($keyword) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <select name="trang_thai" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Tất cả trạng thái --</option>
                                <option value="Đang mượn" <?= $trang_thai === 'Đang mượn' ? 'selected' : '' ?>>Đang mượn</option>
                                <option value="Quá hạn" <?= $trang_thai === 'Quá hạn' ? 'selected' : '' ?>>Quá hạn</option>
                                <option value="Đã trả" <?= $trang_thai === 'Đã trả' ? 'selected' : '' ?>>Đã trả</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="limit" class="form-select" onchange="this.form.submit()" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <?php if ($keyword !== '' || $trang_thai !== '' || ($limit ?? 10) != 10): ?>
                            <div class="col-md-2">
                                <a href="<?= base_url('borrows') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu mượn</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-danger d-none mb-3" id="cardInlineError"></div>

                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Phiếu mượn sẽ được chuyển vào mục
                    <a href="<?= base_url('borrows/trash') ?>" class="alert-link">Đã thu hồi</a>
                    và giữ nguyên chi tiết sách để có thể khôi phục lại.
                    <div class="mt-1 small" id="deleteBorrowImpact"></div>
                </div>

                <div class="alert alert-info d-none mb-3" id="returnedLockNotice">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Phiếu này đã trả sách (hoặc đã có phiếu trả liên kết), vì vậy chỉ cho phép chỉnh sửa thông tin người mượn / nhân viên / ngày mượn &amp; hạn trả — trạng thái và danh sách sách được giữ nguyên.
                </div>

                <form method="POST" action="<?= base_url('borrows/handle') ?>" id="borrowActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <!-- Hàng 1: Mã phiếu - Nhân viên lập - Ngày mượn - Hạn trả -->
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã phiếu</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_user_id">
                                Nhân viên lập phiếu <span class="text-danger">*</span>
                            </label>
                            <select name="user_id" id="card_user_id" class="form-select editable-field">
                                <option value="">-- Chọn nhân viên --</option>
                                <?php foreach ($ds_users as $u): ?>
                                    <option value="<?= esc($u['id']) ?>">
                                        <?= sprintf('NV%03d', (int) $u['id']) ?> - <?= esc($u['ho_ten']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-none" id="err_user_id"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_ngay_muon">
                                Ngày mượn <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="ngay_muon" id="card_ngay_muon"
                                   class="form-control editable-field"
                                   max="<?= esc($today) ?>">
                            <div class="invalid-feedback d-none" id="err_ngay_muon"></div>
                            <div class="form-text small" id="ngay_muon_hint">Tối đa là hôm nay (<?= date('d/m/Y', strtotime($today)) ?>)</div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_han_tra">
                                Hạn trả <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="han_tra" id="card_han_tra"
                                   class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_han_tra"></div>
                            <div class="form-text small" id="han_tra_hint">Tối đa 60 ngày kể từ ngày mượn</div>
                        </div>

                        <!-- Hàng 2: Thông tin người mượn & Trạng thái -->
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_ho_ten_nguoi_muon">
                                Họ tên người mượn <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ho_ten_nguoi_muon" id="card_ho_ten_nguoi_muon" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ho_ten_nguoi_muon"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_sdt_nguoi_muon">Số điện thoại</label>
                            <input type="text" name="so_dien_thoai_nguoi_muon" id="card_sdt_nguoi_muon"
                                   class="form-control editable-field" placeholder="09...">
                            <div class="invalid-feedback d-none" id="err_so_dien_thoai_nguoi_muon"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_email_nguoi_muon">Email người mượn</label>
                            <input type="email" name="email_nguoi_muon" id="card_email_nguoi_muon"
                                   class="form-control editable-field" placeholder="reader@gmail.com">
                            <div class="invalid-feedback d-none" id="err_email_nguoi_muon"></div>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                            <select name="trang_thai" id="card_trang_thai" class="form-select editable-field">
                                <option value="Đang mượn">Đang mượn</option>
                                <option value="Quá hạn">Quá hạn</option>
                                <option value="Đã trả" id="opt_trang_thai_da_tra">Đã trả</option>
                            </select>
                            <div class="invalid-feedback d-none" id="err_trang_thai"></div>
                        </div>

                        <!-- Hàng 3: Danh sách sách mượn -->
                        <div class="col-12 mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">
                                    <i class="bi bi-journal-bookmark me-1"></i> Danh sách sách mượn <span class="text-danger">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-success" id="btnAddBookRow">
                                    <i class="bi bi-plus-lg"></i> Thêm đầu sách
                                </button>
                            </div>

                            <div class="table-responsive border rounded" id="bookDetailTableWrap">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tên sách</th>
                                            <th class="text-center" width="150">Số lượng mượn</th>
                                            <th class="text-center" width="70">Xóa</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bookDetailBody">
                                        <!-- Các dòng sách được render tự động bằng JS -->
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

        <!-- BẢNG DANH SÁCH PHIẾU MƯỢN -->
        <div class="card shadow-sm" id="itemTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="100">Mã phiếu</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="125">SĐT</th>
                            <th>Nhân viên lập</th>
                            <th class="text-center" width="115">Ngày mượn</th>
                            <th class="text-center" width="115">Hạn trả</th>
                            <th class="text-center" width="100">Số sách</th>
                            <th class="text-center" width="125">Trạng thái</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_phieu_muon)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu phiếu mượn phù hợp.</td></tr>
                        <?php else: foreach ($ds_phieu_muon as $pm):
                            $pm_id         = (int) $pm['id'];
                            $han_tra_ymd   = !empty($pm['han_tra']) ? substr((string) $pm['han_tra'], 0, 10) : '';
                            $trang_thai_ht = ($pm['trang_thai'] === 'Đang mượn' && $han_tra_ymd !== '' && $han_tra_ymd < $today)
                                ? 'Quá hạn'
                                : $pm['trang_thai'];

                            $badge = match ($trang_thai_ht) {
                                'Đã trả'  => 'bg-success',
                                'Quá hạn' => 'bg-danger',
                                default   => 'bg-warning text-dark',
                            };

                            $pm['trang_thai_hien_tai'] = $trang_thai_ht;
                            $pm['chi_tiet']            = $map_chi_tiet[$pm_id] ?? [];
                            $pm['so_phieu_tra']        = (int) ($map_phieu_tra[$pm_id] ?? 0);
                            $pm['min_ngay_tra']        = (string) ($map_min_ngay_tra[$pm_id] ?? '');

                            $items_map[$pm_id] = $pm;

                            if ($form_mode === 'edit' && $form_id > 0 && $pm_id === $form_id) {
                                $reopen_item = $pm;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= sprintf('PM%03d', $pm_id) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($pm['ho_ten_nguoi_muon']) ?></td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['so_dien_thoai_nguoi_muon'])
                                        ? esc($pm['so_dien_thoai_nguoi_muon'])
                                        : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td><?= esc($pm['ten_nhan_vien'] ?? 'Không rõ') ?></td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['ngay_muon']) ? date('d/m/Y', strtotime($pm['ngay_muon'])) : '-' ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <?= !empty($pm['han_tra']) ? date('d/m/Y', strtotime($pm['han_tra'])) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= (int) $pm['tong_so_sach'] ?> quyển</span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge <?= $badge ?>"><?= esc($trang_thai_ht) ?></span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $pm_id ?>">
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
                    Hiển thị <b><?= count($ds_phieu_muon) ?></b> / <b><?= $total_rows ?></b> phiếu mượn (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <?php if ($total_page >= 1):
                    $query_params = [];
                    if ($keyword !== '')      $query_params['keyword']    = $keyword;
                    if ($trang_thai !== '')   $query_params['trang_thai'] = $trang_thai;
                    if (($limit ?? 10) != 10) $query_params['limit']      = $limit;
                ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page - 1; ?>
                            <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('borrows') . '?' . http_build_query($query_params) ?>">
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
    const byId            = (id) => document.getElementById(id);
    const TODAY_STR       = <?= json_encode((string) $today, $jsFlags) ?>;
    const DEFAULT_DUE_STR = <?= json_encode((string) $default_due, $jsFlags) ?>;
    const NEXT_CODE_STR   = <?= json_encode((string) $next_code, $jsFlags) ?>;
    const DEFAULT_USER_ID = <?= json_encode(!empty($ds_users) ? (string) $ds_users[0]['id'] : '', $jsFlags) ?>;
    const ITEMS_MAP       = <?= json_encode((object) $items_map, $jsFlags) ?: '{}' ?>;
    const DS_SACH         = <?= json_encode($ds_sach ?? [], $jsFlags) ?: '[]' ?>;
    const BOOK_MAP        = {};
    DS_SACH.forEach(s => { BOOK_MAP[String(s.id)] = s; });

    const VALID_STATUSES     = ['Đang mượn', 'Quá hạn', 'Đã trả'];
    const SERVER_FORM_MODE   = <?= json_encode($form_mode, $jsFlags) ?>;
    const SERVER_FORM_ID     = <?= (int) $form_id ?>;
    const SERVER_FORM_ERRORS = <?= json_encode((object) $form_errors, $jsFlags) ?: '{}' ?>;
    const SERVER_FORM_OLD    = <?= json_encode($form_old, $jsFlags) ?: 'null' ?>;
    const SERVER_REOPEN_ITEM = <?= json_encode($reopen_item, $jsFlags) ?: 'null' ?>;

    const FIELD_MAP = {
        user_id:                  { input: 'card_user_id',             err: 'err_user_id' },
        ngay_muon:                { input: 'card_ngay_muon',           err: 'err_ngay_muon' },
        han_tra:                  { input: 'card_han_tra',             err: 'err_han_tra' },
        ho_ten_nguoi_muon:        { input: 'card_ho_ten_nguoi_muon',   err: 'err_ho_ten_nguoi_muon' },
        so_dien_thoai_nguoi_muon: { input: 'card_sdt_nguoi_muon',      err: 'err_so_dien_thoai_nguoi_muon' },
        email_nguoi_muon:         { input: 'card_email_nguoi_muon',    err: 'err_email_nguoi_muon' },
        trang_thai:               { input: 'card_trang_thai',          err: 'err_trang_thai' },
    };

    let currentMode           = '';
    let currentIsReturned     = false;
    let currentMinNgayTra     = '';
    let currentOriginalQtyMap = {};
    let currentOriginalTitles = {};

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

    function addDaysToDateStr(dateStr, days) {
        if (!isValidDateStr(dateStr)) return '';
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt        = new Date(y, m - 1, d);
        dt.setDate(dt.getDate() + days);
        return [
            dt.getFullYear(),
            String(dt.getMonth() + 1).padStart(2, '0'),
            String(dt.getDate()).padStart(2, '0'),
        ].join('-');
    }

    function clearFieldError(fieldKey) {
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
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
        Object.keys(FIELD_MAP).forEach(clearFieldError);
        clearFieldError('chi_tiet');
        clearFieldError('general');
        document.querySelectorAll('#bookDetailBody .is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function setFieldError(fieldKey, message) {
        if (!message) return;
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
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

        const order = [
            'user_id',
            'ngay_muon',
            'han_tra',
            'ho_ten_nguoi_muon',
            'so_dien_thoai_nguoi_muon',
            'email_nguoi_muon',
            'trang_thai',
            'chi_tiet',
        ];
        for (const k of order) {
            if (errors[k]) {
                const target = (k === 'chi_tiet')
                    ? byId('bookDetailTableWrap')
                    : (FIELD_MAP[k] ? byId(FIELD_MAP[k].input) : null);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof target.focus === 'function') target.focus({ preventScroll: true });
                }
                break;
            }
        }
    }

    function updateHanTraBounds(keepCurrentIfValid = true, clampValue = true) {
        const inputMuon = byId('card_ngay_muon');
        const inputTra  = byId('card_han_tra');
        const hintMuon  = byId('ngay_muon_hint');
        const hintTra   = byId('han_tra_hint');
        if (!inputMuon || !inputTra) return;

        if (hintMuon) {
            hintMuon.textContent = currentMinNgayTra
                ? `Tối đa ${formatDateVN(currentMinNgayTra < TODAY_STR ? currentMinNgayTra : TODAY_STR)}`
                : `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
        }

        if (clampValue) {
            inputMuon.max = (currentMinNgayTra && currentMinNgayTra < TODAY_STR)
                ? currentMinNgayTra
                : TODAY_STR;
        } else {
            inputMuon.removeAttribute('max');
        }

        const ngayMuon = inputMuon.value.trim();
        if (!isValidDateStr(ngayMuon)) {
            inputTra.removeAttribute('min');
            inputTra.removeAttribute('max');
            if (hintTra) hintTra.textContent = 'Tối đa 60 ngày kể từ ngày mượn';
            return;
        }

        const minTra = ngayMuon;
        const maxTra = addDaysToDateStr(ngayMuon, 60);

        if (clampValue) {
            inputTra.min = minTra;
            inputTra.max = maxTra;
        } else {
            inputTra.removeAttribute('min');
            inputTra.removeAttribute('max');
        }

        if (hintTra) {
            hintTra.textContent = `Từ ${formatDateVN(minTra)} đến tối đa ${formatDateVN(maxTra)}`;
        }

        if (clampValue && !keepCurrentIfValid) {
            const suggested = addDaysToDateStr(ngayMuon, 14);
            inputTra.value  = (suggested && suggested <= maxTra) ? suggested : maxTra;
        }
    }

    function validateUserField() {
        const el = byId('card_user_id');
        if (!el) return '';
        return el.value.trim() ? '' : 'Vui lòng chọn nhân viên lập phiếu.';
    }

    function validateHoTenField() {
        const el = byId('card_ho_ten_nguoi_muon');
        if (!el) return '';
        return el.value.trim() ? '' : 'Vui lòng nhập họ tên người mượn.';
    }

    function validateSdtField() {
        const el = byId('card_sdt_nguoi_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (val !== '' && !/^[0-9]{9,10}$/.test(val)) {
            return 'Số điện thoại người mượn chỉ gồm chữ số (từ 9 đến 10 số).';
        }
        return '';
    }

    function validateEmailField() {
        const el = byId('card_email_nguoi_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            return 'Định dạng email người mượn không hợp lệ.';
        }
        return '';
    }

    function validateNgayMuonField() {
        const el = byId('card_ngay_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (!val) return 'Vui lòng chọn ngày mượn.';
        if (!isValidDateStr(val)) return 'Ngày mượn không đúng định dạng.';
        if (TODAY_STR && val > TODAY_STR) {
            return `Ngày mượn không được lớn hơn ngày hôm nay (${formatDateVN(TODAY_STR)}).`;
        }
        if (currentMinNgayTra && val > currentMinNgayTra) {
            return `Ngày mượn không được lớn hơn ngày trả trên phiếu trả liên kết (${formatDateVN(currentMinNgayTra)}).`;
        }
        return '';
    }

    function validateHanTraField() {
        const inputTra  = byId('card_han_tra');
        const inputMuon = byId('card_ngay_muon');
        if (!inputTra) return '';
        const val      = inputTra.value.trim();
        const ngayMuon = inputMuon ? inputMuon.value.trim() : '';

        if (!val) return 'Vui lòng chọn hạn trả.';
        if (!isValidDateStr(val)) return 'Hạn trả không đúng định dạng.';

        if (isValidDateStr(ngayMuon)) {
            if (val < ngayMuon) {
                return `Hạn trả không được nhỏ hơn ngày mượn (${formatDateVN(ngayMuon)}).`;
            }
            const maxTra = addDaysToDateStr(ngayMuon, 60);
            if (maxTra && val > maxTra) {
                return `Thời hạn mượn tối đa là 60 ngày kể từ ngày mượn (đến ${formatDateVN(maxTra)}).`;
            }
        }
        return '';
    }

    function validateTrangThaiField() {
        const el = byId('card_trang_thai');
        if (!el || el.disabled) return '';
        const val = el.value;
        if (!VALID_STATUSES.includes(val)) return 'Trạng thái phiếu mượn không hợp lệ.';
        if (currentMode === 'add' && val === 'Đã trả') {
            return 'Không thể chọn trạng thái Đã trả khi tạo phiếu mượn mới.';
        }
        return '';
    }

    function validateChiTietField() {
        if (currentMode === 'edit' && currentIsReturned) return '';

        const rows = document.querySelectorAll('#bookDetailBody tr');
        if (rows.length === 0) {
            return 'Vui lòng chọn ít nhất 1 đầu sách.';
        }

        const qtyByBook = {};
        let firstError  = '';

        rows.forEach((tr, idx) => {
            const sel      = tr.querySelector('select[name="sach_id[]"]');
            const qtyInput = tr.querySelector('input[name="so_luong[]"]');
            const rowNum   = idx + 1;

            if (!sel || !qtyInput) return;
            sel.classList.remove('is-invalid');
            qtyInput.classList.remove('is-invalid');

            const bookVal = sel.value.trim();
            const rawQty  = qtyInput.value.trim();

            if (!bookVal || !/^[1-9]\d*$/.test(bookVal)) {
                sel.classList.add('is-invalid');
                if (!firstError) firstError = `Dòng ${rowNum}: Vui lòng chọn đầu sách hợp lệ.`;
                return;
            }

            if (!/^[1-9]\d*$/.test(rawQty)) {
                qtyInput.classList.add('is-invalid');
                if (!firstError) firstError = `Dòng ${rowNum}: Số lượng mượn phải là số nguyên lớn hơn 0.`;
                return;
            }

            const qtyVal = parseInt(rawQty, 10);
            qtyByBook[bookVal] = (qtyByBook[bookVal] || 0) + qtyVal;
        });

        if (firstError) return firstError;

        const statusVal = byId('card_trang_thai')?.value || 'Đang mượn';
        if (statusVal !== 'Đã trả') {
            for (const [sId, slMuon] of Object.entries(qtyByBook)) {
                const oldHeld = currentOriginalQtyMap[sId] || 0;
                const book    = BOOK_MAP[sId];

                if (!book) {
                    if (oldHeld === 0) {
                        return 'Có đầu sách đã bị xóa hoặc không tồn tại trong hệ thống.';
                    }
                    if (slMuon > oldHeld) {
                        const title = currentOriginalTitles[sId] || (`Sách #${sId}`);
                        return `Sách "${title}" đã bị xóa mềm, không thể mượn thêm.`;
                    }
                    continue;
                }

                if (book.trang_thai === 'Sách hỏng' && slMuon > oldHeld) {
                    return `Sách "${book.ten_sach}" hiện đang báo hỏng, không thể cho mượn thêm.`;
                }

                const khaDung = parseInt(book.so_luong ?? 0, 10) + oldHeld;
                if (slMuon > khaDung) {
                    return `Sách "${book.ten_sach}" chỉ còn ${khaDung} quyển khả dụng.`;
                }
            }
        }

        return '';
    }

    function ensureUserOption(selectEl, userId, fallbackName) {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-user-opt').forEach(opt => opt.remove());

        const idStr = String(userId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some(opt => opt.value === idStr);
        if (!exists) {
            const opt       = document.createElement('option');
            opt.value       = idStr;
            opt.className   = 'temp-user-opt';
            opt.textContent = `NV${idStr.padStart(3, '0')} - ${fallbackName || 'Nhân viên không rõ'} (Đã xóa)`;
            selectEl.appendChild(opt);
        }
    }

    function addBookRow(sachId = '', soLuong = 1, isDisabled = false, fallbackTitle = '', isDeleted = false) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        const tr    = document.createElement('tr');

        // Cột 1: Chọn sách
        const tdBook     = document.createElement('td');
        const select     = document.createElement('select');
        select.name      = 'sach_id[]';
        select.className = 'form-select form-select-sm editable-field';
        select.disabled  = isDisabled;

        const defaultOpt       = document.createElement('option');
        defaultOpt.value       = '';
        defaultOpt.textContent = '-- Chọn sách --';
        select.appendChild(defaultOpt);

        let foundSelected = false;
        const sIdStr      = String(sachId ?? '').trim();

        DS_SACH.forEach(s => {
            const opt = document.createElement('option');
            const st  = s.trang_thai || '';
            const qty = parseInt(s.so_luong ?? 0, 10);
            let label = `${s.ten_sach} (Kho: ${qty})`;

            opt.value = String(s.id);
            if (st === 'Sách hỏng') {
                label += ' [Hỏng]';
                if (String(s.id) !== sIdStr) {
                    opt.disabled = true;
                }
            } else if (qty <= 0 && String(s.id) !== sIdStr) {
                label += ' [Tạm hết]';
            }

            opt.textContent = label;
            if (String(s.id) === sIdStr) {
                foundSelected = true;
            }
            select.appendChild(opt);
        });

        if (sIdStr !== '' && !foundSelected) {
            const deletedOpt       = document.createElement('option');
            deletedOpt.value       = sIdStr;
            const titleText        = fallbackTitle || currentOriginalTitles[sIdStr] || (`Sách #${sIdStr}`);
            deletedOpt.textContent = titleText + (isDeleted ? ' (Đã xóa)' : ' (Không còn trong danh sách)');
            select.appendChild(deletedOpt);
        }

        if (sIdStr !== '') {
            select.value = sIdStr;
        }
        select.addEventListener('change', () => {
            select.classList.remove('is-invalid');
            clearFieldError('chi_tiet');
        });
        tdBook.appendChild(select);

        // Cột 2: Số lượng mượn
        const tdQty        = document.createElement('td');
        const inputQty     = document.createElement('input');
        inputQty.type      = 'number';
        inputQty.name      = 'so_luong[]';
        inputQty.className = 'form-control form-control-sm text-center editable-field';
        inputQty.min       = '1';
        inputQty.step      = '1';
        inputQty.value     = (soLuong === '' || soLuong === null || soLuong === undefined) ? '' : String(soLuong);
        inputQty.disabled  = isDisabled;
        inputQty.addEventListener('input', () => {
            inputQty.classList.remove('is-invalid');
            clearFieldError('chi_tiet');
        });
        tdQty.appendChild(inputQty);

        // Cột 3: Nút xóa dòng
        const tdDel      = document.createElement('td');
        tdDel.className  = 'text-center';
        const btnDel     = document.createElement('button');
        btnDel.type      = 'button';
        btnDel.className = 'btn btn-sm btn-outline-danger btn-remove-book';
        btnDel.disabled  = isDisabled;
        btnDel.title     = 'Xóa dòng sách';
        btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
        btnDel.addEventListener('click', () => removeBookRow(btnDel));
        tdDel.appendChild(btnDel);

        tr.appendChild(tdBook);
        tr.appendChild(tdQty);
        tr.appendChild(tdDel);
        tbody.appendChild(tr);
    }

    function removeBookRow(btn) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        if (tbody.rows.length > 1) {
            btn.closest('tr')?.remove();
            clearFieldError('chi_tiet');
        } else {
            setFieldError('chi_tiet', 'Phiếu mượn phải có ít nhất 1 đầu sách.');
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
        const btnAddBook = byId('btnAddBookRow');
        const warnBox    = byId('deleteWarningBox');
        const impactEl   = byId('deleteBorrowImpact');
        const lockNotice = byId('returnedLockNotice');
        const optDaTra   = byId('opt_trang_thai_da_tra');
        const actionType = byId('card_action_type');
        const tbody      = byId('bookDetailBody');
        const selectUser = byId('card_user_id');

        if (!card || !header || !title || !actionType || !tbody || !selectUser) return;

        clearAllErrors();
        currentMode           = mode;
        currentIsReturned     = false;
        currentMinNgayTra     = '';
        currentOriginalQtyMap = {};
        currentOriginalTitles = {};

        if (warnBox)    warnBox.classList.add('d-none');
        if (lockNotice) lockNotice.classList.add('d-none');
        if (btnSave)    btnSave.classList.add('d-none');
        if (btnDelete)  btnDelete.classList.add('d-none');
        if (impactEl)   impactEl.textContent = '';
        tbody.innerHTML = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);
        const topFields = document.querySelectorAll('#itemActionCard .editable-field');

        if (mode === 'add') {
            ensureUserOption(selectUser, '', '');

            if (byId('card_id'))                byId('card_id').value                = '';
            if (byId('card_id_display'))        byId('card_id_display').value        = NEXT_CODE_STR;
            selectUser.value = hasOldKey('user_id') ? String(oldData.user_id ?? '') : DEFAULT_USER_ID;

            byId('card_ngay_muon').value         = hasOldKey('ngay_muon') ? String(oldData.ngay_muon ?? '') : TODAY_STR;
            byId('card_han_tra').value           = hasOldKey('han_tra') ? String(oldData.han_tra ?? '') : DEFAULT_DUE_STR;
            byId('card_ho_ten_nguoi_muon').value = hasOldKey('ho_ten_nguoi_muon') ? String(oldData.ho_ten_nguoi_muon ?? '') : '';
            byId('card_sdt_nguoi_muon').value    = hasOldKey('so_dien_thoai_nguoi_muon') ? String(oldData.so_dien_thoai_nguoi_muon ?? '') : '';
            byId('card_email_nguoi_muon').value  = hasOldKey('email_nguoi_muon') ? String(oldData.email_nguoi_muon ?? '') : '';
            byId('card_trang_thai').value        = hasOldKey('trang_thai') ? String(oldData.trang_thai ?? 'Đang mượn') : 'Đang mượn';

            if (optDaTra) {
                optDaTra.disabled = true;
                optDaTra.hidden   = true;
            }
            topFields.forEach(el => el.disabled = false);
            if (btnAddBook) btnAddBook.disabled = false;

            updateHanTraBounds(Boolean(oldData), true);

            if (oldData && Array.isArray(oldData.sach_id) && oldData.sach_id.length > 0) {
                const qtys = Array.isArray(oldData.so_luong) ? oldData.so_luong : [];
                oldData.sach_id.forEach((sId, idx) => {
                    addBookRow(sId ?? '', qtys[idx] ?? '', false);
                });
            } else {
                addBookRow('', 1, false);
            }

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value = 'add';

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Lưu phiếu mượn';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            const statusText  = String(item.trang_thai_hien_tai || item.trang_thai || 'Đang mượn').trim();
            const returnCount = parseInt(item.so_phieu_tra ?? 0, 10);
            const isReturned  = (statusText === 'Đã trả' || returnCount > 0);
            const isLocked    = (mode === 'view' || mode === 'delete' || (mode === 'edit' && isReturned));
            const details     = Array.isArray(item.chi_tiet) ? item.chi_tiet : [];

            currentIsReturned = isReturned;
            currentMinNgayTra = (returnCount > 0 && item.min_ngay_tra) ? String(item.min_ngay_tra).slice(0, 10) : '';

            details.forEach(ct => {
                const key = String(ct.sach_id ?? '');
                if (key) {
                    currentOriginalQtyMap[key] = (currentOriginalQtyMap[key] || 0) + parseInt(ct.so_luong ?? 0, 10);
                    currentOriginalTitles[key] = ct.ten_sach || (`Sách #${key}`);
                }
            });

            const userVal = hasOldKey('user_id') ? String(oldData.user_id ?? '') : String(item.user_id ?? '');
            ensureUserOption(selectUser, item.user_id, item.ten_nhan_vien);

            if (byId('card_id'))         byId('card_id').value         = item.id;
            if (byId('card_id_display')) byId('card_id_display').value = 'PM' + String(item.id).padStart(3, '0');
            selectUser.value                     = userVal;
            byId('card_ngay_muon').value         = hasOldKey('ngay_muon') ? String(oldData.ngay_muon ?? '') : String(item.ngay_muon || TODAY_STR).slice(0, 10);
            byId('card_han_tra').value           = hasOldKey('han_tra') ? String(oldData.han_tra ?? '') : String(item.han_tra || '').slice(0, 10);
            byId('card_ho_ten_nguoi_muon').value = hasOldKey('ho_ten_nguoi_muon') ? String(oldData.ho_ten_nguoi_muon ?? '') : (item.ho_ten_nguoi_muon || '');
            byId('card_sdt_nguoi_muon').value    = hasOldKey('so_dien_thoai_nguoi_muon') ? String(oldData.so_dien_thoai_nguoi_muon ?? '') : (item.so_dien_thoai_nguoi_muon || '');
            byId('card_email_nguoi_muon').value  = hasOldKey('email_nguoi_muon') ? String(oldData.email_nguoi_muon ?? '') : (item.email_nguoi_muon || '');
            byId('card_trang_thai').value        = (!isReturned && hasOldKey('trang_thai')) ? String(oldData.trang_thai ?? statusText) : statusText;

            if (optDaTra) {
                optDaTra.disabled = false;
                optDaTra.hidden   = false;
            }

            if (mode === 'view') {
                topFields.forEach(el => el.disabled = true);
                if (btnAddBook) btnAddBook.disabled = true;
                actionType.value = 'view';
                updateHanTraBounds(true, false);

                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
            } else if (mode === 'edit') {
                topFields.forEach(el => el.disabled = false);
                byId('card_trang_thai').disabled = isReturned;
                if (btnAddBook) btnAddBook.disabled = isReturned;
                actionType.value = 'edit';
                updateHanTraBounds(true, true);

                if (isReturned && lockNotice) {
                    lockNotice.classList.remove('d-none');
                }

                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu mượn';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                topFields.forEach(el => el.disabled = true);
                if (btnAddBook) btnAddBook.disabled = true;
                actionType.value = 'delete';
                updateHanTraBounds(true, false);

                const bookQty = parseInt(item.tong_so_sach ?? 0, 10);
                if (impactEl) {
                    if (!isReturned) {
                        impactEl.textContent = `Phiếu này chưa trả sách: khi xóa mềm, hệ thống sẽ hoàn lại ${bookQty} quyển sách về kho.`;
                    } else if (returnCount > 0) {
                        impactEl.textContent = `Phiếu này đã có ${returnCount} phiếu trả liên kết: phiếu trả vẫn giữ nguyên và không cộng trùng tồn kho.`;
                    } else {
                        impactEl.textContent = 'Phiếu này đã ở trạng thái Đã trả nên không thay đổi tồn kho.';
                    }
                }

                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm phiếu mượn';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';

                if (warnBox)   warnBox.classList.remove('d-none');
                if (btnDelete) btnDelete.classList.remove('d-none');
            }

            if (mode === 'edit' && !isReturned && oldData && Array.isArray(oldData.sach_id) && oldData.sach_id.length > 0) {
                const qtys = Array.isArray(oldData.so_luong) ? oldData.so_luong : [];
                oldData.sach_id.forEach((sId, idx) => {
                    const key = String(sId ?? '');
                    addBookRow(sId ?? '', qtys[idx] ?? '', false, currentOriginalTitles[key] || '');
                });
            } else if (details.length > 0) {
                details.forEach(ct => {
                    addBookRow(
                        ct.sach_id,
                        ct.so_luong,
                        isLocked,
                        ct.ten_sach || '',
                        parseInt(ct.sach_deleted_at ?? 0, 10) === 1
                    );
                });
            } else {
                addBookRow('', 1, isLocked);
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
                console.error('Không tìm thấy dữ liệu phiếu mượn id =', id, ITEMS_MAP);
                return;
            }
            openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form       = byId('borrowActionForm');
        const btnAddBook = byId('btnAddBookRow');
        const inputMuon  = byId('card_ngay_muon');
        const inputTra   = byId('card_han_tra');
        const selectUser = byId('card_user_id');
        const inputName  = byId('card_ho_ten_nguoi_muon');
        const inputSdt   = byId('card_sdt_nguoi_muon');
        const inputEmail = byId('card_email_nguoi_muon');
        const selectSt   = byId('card_trang_thai');

        if (btnAddBook) {
            btnAddBook.addEventListener('click', () => {
                clearFieldError('chi_tiet');
                addBookRow('', 1, false);
            });
        }

        if (selectUser) {
            selectUser.addEventListener('change', () => clearFieldError('user_id'));
        }

        if (inputName) {
            inputName.addEventListener('input', () => clearFieldError('ho_ten_nguoi_muon'));
        }

        if (inputSdt) {
            inputSdt.addEventListener('input', () => clearFieldError('so_dien_thoai_nguoi_muon'));
            inputSdt.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateSdtField();
                if (msg) setFieldError('so_dien_thoai_nguoi_muon', msg);
                else clearFieldError('so_dien_thoai_nguoi_muon');
            });
        }

        if (inputEmail) {
            inputEmail.addEventListener('input', () => clearFieldError('email_nguoi_muon'));
            inputEmail.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateEmailField();
                if (msg) setFieldError('email_nguoi_muon', msg);
                else clearFieldError('email_nguoi_muon');
            });
        }

        if (selectSt) {
            selectSt.addEventListener('change', () => {
                clearFieldError('trang_thai');
                clearFieldError('chi_tiet');
            });
        }

        if (inputMuon) {
            inputMuon.addEventListener('input', () => clearFieldError('ngay_muon'));
            inputMuon.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                updateHanTraBounds(true, true);
                const errMuon = validateNgayMuonField();
                if (errMuon) setFieldError('ngay_muon', errMuon);
                else clearFieldError('ngay_muon');

                if (inputTra && inputTra.value) {
                    const errTra = validateHanTraField();
                    if (errTra) setFieldError('han_tra', errTra);
                    else clearFieldError('han_tra');
                }
            });
        }

        if (inputTra) {
            inputTra.addEventListener('input', () => clearFieldError('han_tra'));
            inputTra.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateHanTraField();
                if (msg) setFieldError('han_tra', msg);
                else clearFieldError('han_tra');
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
                const errUser   = validateUserField();
                const errMuon   = validateNgayMuonField();
                const errTra    = validateHanTraField();
                const errName   = validateHoTenField();
                const errSdt    = validateSdtField();
                const errEmail  = validateEmailField();
                const errStatus = validateTrangThaiField();
                const errDetail = validateChiTietField();

                if (errUser)   errors.user_id                  = errUser;
                if (errMuon)   errors.ngay_muon                = errMuon;
                if (errTra)    errors.han_tra                  = errTra;
                if (errName)   errors.ho_ten_nguoi_muon        = errName;
                if (errSdt)    errors.so_dien_thoai_nguoi_muon = errSdt;
                if (errEmail)  errors.email_nguoi_muon         = errEmail;
                if (errStatus) errors.trang_thai               = errStatus;
                if (errDetail) errors.chi_tiet                 = errDetail;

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
                ngay_muon: SERVER_FORM_OLD?.ngay_muon ?? '',
                han_tra: SERVER_FORM_OLD?.han_tra ?? '',
                ho_ten_nguoi_muon: SERVER_FORM_OLD?.ho_ten_nguoi_muon ?? '',
                so_dien_thoai_nguoi_muon: SERVER_FORM_OLD?.so_dien_thoai_nguoi_muon ?? '',
                email_nguoi_muon: SERVER_FORM_OLD?.email_nguoi_muon ?? '',
                trang_thai: SERVER_FORM_OLD?.trang_thai ?? 'Đang mượn',
                chi_tiet: [],
                so_phieu_tra: 0,
                min_ngay_tra: '',
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();
</script>
<?= $this->endSection() ?>