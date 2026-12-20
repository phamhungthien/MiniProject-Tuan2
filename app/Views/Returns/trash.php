<?php
/**
 * @var string $keyword
 * @var string $ngay_loc
 * @var int    $limit
 * @var array  $ds_phieu_tra
 * @var array  $map_chi_tiet_tra
 * @var array  $map_active_return_pm
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $today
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
            <h3 class="mb-0">Phiếu trả đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('returns') ?>" class="btn btn-outline-secondary">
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
                    <?php if (session()->getFlashdata('show_borrow_trash_link')): ?>
                        <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-journal-arrow-up me-1"></i> Mở Phiếu mượn đã thu hồi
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

        <!-- TÌM KIẾM, LỌC NGÀY TRẢ & SỐ DÒNG / TRANG -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('returns/trash') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã (PT001, PM001), tên hoặc SĐT..." value="<?= esc($keyword) ?>">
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
                                <a href="<?= base_url('returns/trash') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu trả đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Phiếu trả sẽ quay lại danh sách <b>Quản lý phiếu trả</b> đang hoạt động.
                    <div class="mt-1 small text-dark" id="restoreStockNote"></div>
                    <div class="mt-1 small text-dark d-none" id="restoreWarningNote"></div>
                </div>

                <div class="alert alert-warning d-none mb-3" id="restoreBlockedBox">
                    <div id="restoreBlockedText"></div>
                    <a href="<?= base_url('borrows/trash') ?>" class="btn btn-sm btn-outline-dark mt-2 d-none" id="btnGoBorrowTrash">
                        <i class="bi bi-journal-arrow-up me-1"></i> Mở Phiếu mượn đã thu hồi
                    </a>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Phiếu trả và toàn bộ chi tiết sách trả sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>! Tồn kho sách và trạng thái phiếu mượn sẽ <b>không thay đổi</b> (do đã được hoàn tác khi thu hồi).
                </div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã phiếu trả</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_pm_display">Phiếu mượn liên kết</label>
                        <input type="text" class="form-control" id="card_pm_display" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_ho_ten">Người mượn</label>
                        <input type="text" class="form-control" id="card_ho_ten" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_sdt">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_sdt" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_muon">Ngày mượn / Hạn trả</label>
                        <input type="text" class="form-control" id="card_ngay_muon" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_tra">Ngày trả sách</label>
                        <input type="text" class="form-control" id="card_ngay_tra" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_tinh_trang_han">Tình trạng hạn</label>
                        <input type="text" class="form-control" id="card_tinh_trang_han" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_pm_status">Trạng thái PM liên kết</label>
                        <input type="text" class="form-control" id="card_pm_status" disabled>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label fw-semibold mb-2">
                            <i class="bi bi-journal-check me-1"></i> Danh sách sách trả
                        </label>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="110">Mã sách</th>
                                        <th>Tên sách</th>
                                        <th class="text-center" width="190">Tình trạng kho hiện tại</th>
                                        <th class="text-center" width="110">SL trả</th>
                                        <th class="text-center" width="190">Tình trạng khi trả</th>
                                    </tr>
                                </thead>
                                <tbody id="card_book_detail_body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('returns/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_ngay_tra" value="<?= esc($ngay_loc) ?>">
                    <input type="hidden" name="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn phiếu trả này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH PHIẾU TRẢ ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="105">Mã phiếu trả</th>
                            <th class="text-center" width="120">Mã phiếu mượn</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="115">SĐT</th>
                            <th class="text-center" width="110">Ngày trả</th>
                            <th class="text-center" width="100">Số sách trả</th>
                            <th class="text-center" width="120">Tình trạng hạn</th>
                            <th class="text-center" width="150">Tình trạng PM</th>
                            <th class="text-center" width="235">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_phieu_tra)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có phiếu trả nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_phieu_tra as $pt):
                            $pt_id        = (int) $pt['id'];
                            $pm_id        = (int) $pt['phieu_muon_id'];
                            $pm_code      = sprintf('PM%03d', $pm_id);
                            $pm_exists    = !empty($pt['pm_exists_id']);
                            $pm_deleted   = $pm_exists && ((int) ($pt['pm_deleted_at'] ?? 0) === 1);
                            $pm_status    = (string) ($pt['pm_trang_thai'] ?? '');
                            $active_ret   = $map_active_return_pm[$pm_id] ?? null;
                            $has_other_pt = !empty($active_ret);

                            $han_tra_ymd  = !empty($pt['han_tra']) ? substr((string) $pt['han_tra'], 0, 10) : '';
                            $ngay_tra_ymd = !empty($pt['ngay_tra']) ? substr((string) $pt['ngay_tra'], 0, 10) : '';
                            $is_late      = ($han_tra_ymd !== '' && $ngay_tra_ymd !== '' && $ngay_tra_ymd > $han_tra_ymd);

                            $details          = $map_chi_tiet_tra[$pt_id] ?? [];
                            $restore_blockers = [];
                            $restore_warnings = [];
                            $restored_qty     = 0;
                            $lost_damaged_qty = 0;

                            if (!$pm_exists) {
                                $pm_badge_class     = 'bg-danger';
                                $pm_badge_text      = 'Không tồn tại';
                                $restore_blockers[] = 'phiếu mượn liên kết không còn tồn tại trong hệ thống';
                            } elseif ($pm_deleted) {
                                $pm_badge_class     = 'bg-warning text-dark';
                                $pm_badge_text      = 'Đã thu hồi';
                                $restore_blockers[] = 'phiếu mượn liên kết (' . $pm_code . ') đang ở trạng thái đã thu hồi';
                            } elseif ($has_other_pt) {
                                $pm_badge_class     = 'bg-danger';
                                $pm_badge_text      = 'Đã có ' . $active_ret['first_code'];
                                $restore_blockers[] = 'phiếu mượn ' . $pm_code . ' đã có phiếu trả đang hoạt động (' . $active_ret['first_code'] . ')';
                            } elseif ($pm_status === 'Đã trả') {
                                $pm_badge_class     = 'bg-danger';
                                $pm_badge_text      = 'Đang ở Đã trả';
                                $restore_blockers[] = 'phiếu mượn ' . $pm_code . ' đang ở trạng thái Đã trả';
                            } else {
                                $pm_badge_class = 'bg-success';
                                $pm_badge_text  = $pm_status !== '' ? $pm_status : 'Đang hoạt động';
                            }

                            $seen_missing = [];
                            foreach ($details as $ct) {
                                $s_id      = (int) ($ct['sach_id'] ?? 0);
                                $sl        = (int) ($ct['so_luong'] ?? 0);
                                $tt        = (string) ($ct['tinh_trang'] ?? 'Bình thường');
                                $s_exists  = !empty($ct['sach_exists_id']);
                                $s_deleted = $s_exists && ((int) ($ct['sach_deleted_at'] ?? 0) === 1);

                                if (!$s_exists) {
                                    $key = 'missing_' . $s_id;
                                    if (!isset($seen_missing[$key])) {
                                        $seen_missing[$key] = true;
                                        $restore_warnings[] = 'sách #' . $s_id . ' không còn tồn tại';
                                    }
                                    continue;
                                }

                                if ($s_deleted) {
                                    $key = 'deleted_' . $s_id;
                                    if (!isset($seen_missing[$key])) {
                                        $seen_missing[$key] = true;
                                        $restore_warnings[] = 'sách "' . ($ct['ten_sach'] ?? ('Sách #' . $s_id)) . '" đang ở trạng thái đã thu hồi';
                                    }
                                }

                                if ($tt !== 'Mất / Hư hỏng nặng') {
                                    $restored_qty += $sl;
                                } else {
                                    $lost_damaged_qty += $sl;
                                }
                            }

                            $can_restore = empty($restore_blockers);

                            $pt['chi_tiet']          = $details;
                            $pt['pm_exists']         = $pm_exists ? 1 : 0;
                            $pt['pm_deleted']        = $pm_deleted ? 1 : 0;
                            $pt['pm_status_label']   = $pm_badge_text;
                            $pt['has_han_tra']       = ($han_tra_ymd !== '') ? 1 : 0;
                            $pt['is_late']           = $is_late ? 1 : 0;
                            $pt['can_restore']       = $can_restore ? 1 : 0;
                            $pt['restore_blockers']  = $restore_blockers;
                            $pt['restore_warnings']  = $restore_warnings;
                            $pt['restored_qty']      = $restored_qty;
                            $pt['lost_damaged_qty']  = $lost_damaged_qty;

                            $items_map[$pt_id] = $pt;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $pt_id === $form_id) {
                                $reopen_item = $pt;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= sprintf('PT%03d', $pt_id) ?>
                                </td>

                                <td class="text-center text-nowrap fw-semibold text-primary">
                                    <?= esc($pm_code) ?>
                                </td>

                                <td class="fw-semibold">
                                    <?php if ($pm_exists && !empty($pt['ho_ten_nguoi_muon'])): ?>
                                        <?= esc($pt['ho_ten_nguoi_muon']) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Không rõ</span>
                                    <?php endif; ?>
                                </td>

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
                                    <?php if ($han_tra_ymd === ''): ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php elseif ($is_late): ?>
                                        <span class="badge bg-danger">Trả trễ hạn</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Đúng hạn</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <span class="badge <?= $pm_badge_class ?>"><?= esc($pm_badge_text) ?></span>
                                </td>

                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_restore ? 'btn-success' : 'btn-outline-success' ?>"
                                                title="<?= esc($can_restore ? 'Khôi phục' : 'Không thể khôi phục: ' . implode('; ', $restore_blockers)) ?>"
                                                data-action="restore" data-id="<?= $pt_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa hẳn"
                                                data-action="force_delete" data-id="<?= $pt_id ?>">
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
                    Hiển thị <b><?= count($ds_phieu_tra) ?></b> / <b><?= $total_rows ?></b> phiếu trả đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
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
                            <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('returns/trash') . '?' . http_build_query($query_params) ?>">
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

    function formatDateVN(dateStr) {
        if (!dateStr) return '-';
        const ymd = String(dateStr).slice(0, 10);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return String(dateStr);
        const [y, m, d] = ymd.split('-');
        return `${d}/${m}/${y}`;
    }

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

    function renderBookDetails(tbody, details) {
        if (!tbody) return;
        tbody.textContent = '';

        if (!Array.isArray(details) || details.length === 0) {
            const tr   = document.createElement('tr');
            const td   = document.createElement('td');
            td.colSpan = 5;
            td.className = 'text-center text-muted fst-italic py-2';
            td.textContent = 'Không có chi tiết sách trả.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        details.forEach((ct) => {
            const tr        = document.createElement('tr');
            const sachId    = parseInt(ct.sach_id ?? 0, 10);
            const exists    = Boolean(ct.sach_exists_id);
            const isDeleted = parseInt(ct.sach_deleted_at ?? 0, 10) === 1;
            const stock     = parseInt(ct.sach_ton_kho ?? 0, 10);
            const bStatus   = String(ct.sach_trang_thai || '');
            const cond      = String(ct.tinh_trang || 'Bình thường');

            const tdCode       = document.createElement('td');
            tdCode.className   = 'text-center text-secondary fw-semibold';
            tdCode.textContent = 'Sách' + String(sachId).padStart(3, '0');

            const tdName       = document.createElement('td');
            tdName.className   = 'fw-semibold';
            tdName.textContent = exists ? String(ct.ten_sach || '') : ('Sách #' + String(sachId));

            const tdStock     = document.createElement('td');
            tdStock.className = 'text-center';
            const stockBadge  = document.createElement('span');
            if (!exists) {
                stockBadge.className   = 'badge bg-danger';
                stockBadge.textContent = 'Không tồn tại';
            } else if (isDeleted) {
                stockBadge.className   = 'badge bg-secondary';
                stockBadge.textContent = 'Đã thu hồi (Kho: ' + stock + ')';
            } else if (bStatus === 'Sách hỏng') {
                stockBadge.className   = 'badge bg-danger';
                stockBadge.textContent = 'Sách hỏng (Kho: ' + stock + ')';
            } else if (stock <= 0) {
                stockBadge.className   = 'badge bg-warning text-dark';
                stockBadge.textContent = 'Tạm hết (Kho: 0)';
            } else {
                stockBadge.className   = 'badge bg-success';
                stockBadge.textContent = 'Sẵn sàng (Kho: ' + stock + ')';
            }
            tdStock.appendChild(stockBadge);

            const tdQty       = document.createElement('td');
            tdQty.className   = 'text-center fw-semibold';
            tdQty.textContent = String(parseInt(ct.so_luong ?? 0, 10)) + ' quyển';

            const tdCond     = document.createElement('td');
            tdCond.className = 'text-center';
            const condBadge  = document.createElement('span');
            if (cond === 'Mất / Hư hỏng nặng') {
                condBadge.className = 'badge bg-danger';
            } else if (cond === 'Hư hỏng nhẹ') {
                condBadge.className = 'badge bg-warning text-dark';
            } else {
                condBadge.className = 'badge bg-success';
            }
            condBadge.textContent = cond;
            tdCond.appendChild(condBadge);

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdStock);
            tr.appendChild(tdQty);
            tr.appendChild(tdCond);
            tbody.appendChild(tr);
        });
    }

    function openTrashCard(mode, item) {
        const card               = byId('trashActionCard');
        const header             = byId('cardHeader');
        const title              = byId('cardTitle');
        const actionType         = byId('card_action_type');
        const cardId             = byId('card_id');
        const restoreInfoBox     = byId('restoreInfoBox');
        const restoreStockNote   = byId('restoreStockNote');
        const restoreWarningNote = byId('restoreWarningNote');
        const restoreBlockedBox  = byId('restoreBlockedBox');
        const restoreBlockedText = byId('restoreBlockedText');
        const btnGoBorrowTrash   = byId('btnGoBorrowTrash');
        const forceWarningBox    = byId('forceWarningBox');
        const confirmWrap        = byId('confirmForceWrap');
        const confirmCb          = byId('card_confirm_force');
        const btnRestore         = byId('btnRestoreCard');
        const btnForceDelete     = byId('btnForceDeleteCard');

        if (!card || !header || !title || !actionType || !cardId || !item) return;

        const pmCode         = 'PM' + String(item.phieu_muon_id || '').padStart(3, '0');
        const pmExists       = parseInt(item.pm_exists ?? 0, 10) === 1;
        const pmDeleted      = parseInt(item.pm_deleted ?? 0, 10) === 1;
        const hasHanTra      = parseInt(item.has_han_tra ?? 0, 10) === 1;
        const isLate         = parseInt(item.is_late ?? 0, 10) === 1;
        const canRestore     = parseInt(item.can_restore ?? 0, 10) === 1;
        const restoredQty    = parseInt(item.restored_qty ?? 0, 10);
        const lostDamagedQty = parseInt(item.lost_damaged_qty ?? 0, 10);
        const blockers       = Array.isArray(item.restore_blockers) ? item.restore_blockers : [];
        const warnings       = Array.isArray(item.restore_warnings) ? item.restore_warnings : [];

        clearForceError();
        if (confirmCb)          confirmCb.checked = false;
        if (restoreInfoBox)     restoreInfoBox.classList.add('d-none');
        if (restoreWarningNote) { restoreWarningNote.textContent = ''; restoreWarningNote.classList.add('d-none'); }
        if (restoreBlockedBox)  restoreBlockedBox.classList.add('d-none');
        if (restoreBlockedText) restoreBlockedText.textContent = '';
        if (btnGoBorrowTrash)   btnGoBorrowTrash.classList.add('d-none');
        if (forceWarningBox)    forceWarningBox.classList.add('d-none');
        if (confirmWrap)        confirmWrap.classList.add('d-none');
        if (btnRestore)         btnRestore.classList.add('d-none');
        if (btnForceDelete)     btnForceDelete.classList.add('d-none');

        cardId.value                        = String(item.id);
        byId('card_id_display').value       = 'PT' + String(item.id).padStart(3, '0');
        byId('card_pm_display').value       = pmCode + (pmDeleted ? ' (Đã thu hồi)' : (!pmExists ? ' (Không tồn tại)' : ''));
        byId('card_ho_ten').value           = (pmExists && item.ho_ten_nguoi_muon) ? item.ho_ten_nguoi_muon : 'Không rõ';
        byId('card_sdt').value              = item.so_dien_thoai_nguoi_muon || '-';
        byId('card_ngay_muon').value        = formatDateVN(item.ngay_muon) + ' → ' + formatDateVN(item.han_tra);
        byId('card_ngay_tra').value         = formatDateVN(item.ngay_tra);
        byId('card_tinh_trang_han').value   = !hasHanTra ? '-' : (isLate ? 'Trả trễ hạn' : 'Đúng hạn');
        byId('card_pm_status').value        = item.pm_status_label || '-';
        renderBookDetails(byId('card_book_detail_body'), item.chi_tiet || []);

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu trả đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu trả';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (canRestore) {
                if (restoreStockNote) {
                    let note = 'Khi khôi phục, hệ thống sẽ cộng lại ' + restoredQty + ' quyển sách vào kho';
                    if (lostDamagedQty > 0) {
                        note += ' (' + lostDamagedQty + ' quyển mất/hư hỏng nặng không cộng tồn kho)';
                    }
                    note += ' và chuyển trạng thái ' + pmCode + ' về "Đã trả".';
                    restoreStockNote.textContent = note;
                }
                if (restoreWarningNote && warnings.length > 0) {
                    restoreWarningNote.textContent = 'Lưu ý: phiếu hiện gắn với ' + warnings.join(', ') + '.';
                    restoreWarningNote.classList.remove('d-none');
                }
                if (restoreInfoBox) restoreInfoBox.classList.remove('d-none');
                if (btnRestore)     btnRestore.classList.remove('d-none');
            } else if (restoreBlockedBox && restoreBlockedText) {
                restoreBlockedText.textContent =
                    'Không thể khôi phục phiếu trả này vì: ' + blockers.join('; ') + '.';
                if (pmDeleted && btnGoBorrowTrash) {
                    btnGoBorrowTrash.classList.remove('d-none');
                }
                restoreBlockedBox.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn phiếu trả';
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