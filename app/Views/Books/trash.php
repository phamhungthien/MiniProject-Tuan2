<?php
/**
 * @var string $keyword
 * @var string $the_loai
 * @var string $nxb
 * @var string $trang_thai
 * @var bool   $is_filtering
 * @var array  $ds_sach
 * @var array  $ds_the_loai
 * @var array  $ds_nxb
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var int    $limit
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
            <h3 class="mb-0">Sách đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('books') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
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
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM & BỘ LỌC -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('books/trash') ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-5 col-md-12">
                            <div class="input-group">
                                <input type="text" name="keyword" class="form-control"
                                       placeholder="Nhập mã sách, tên sách hoặc tác giả..." value="<?= esc($keyword) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-4">
                            <select name="limit" class="form-select" onchange="this.form.submit()" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-lg-5 col-md-8 d-flex flex-wrap gap-2">
                            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterBox">
                                <i class="bi bi-funnel"></i> Bộ lọc
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-filter-circle"></i> Lọc
                            </button>

                            <?php if ($keyword !== '' || $is_filtering || ($limit ?? 10) != 10): ?>
                                <a href="<?= base_url('books/trash') ?>" class="btn btn-outline-danger" title="Đặt lại">
                                    <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="collapse <?= $is_filtering ? 'show' : '' ?> mt-3" id="filterBox">
                        <div class="border-top pt-3 row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold d-block mb-2">
                                    <i class="bi bi-tags"></i> Thể loại sách:
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <input type="radio" class="btn-check" name="the_loai" id="tl_all" value=""
                                        <?= $the_loai === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="btn btn-sm btn-outline-primary" for="tl_all">Tất cả</label>

                                    <?php foreach ($ds_the_loai as $tl): ?>
                                        <input type="radio" class="btn-check" name="the_loai" id="tl_<?= esc($tl['id']) ?>"
                                            value="<?= esc($tl['id']) ?>" <?= $the_loai == $tl['id'] ? 'checked' : '' ?>
                                            onchange="this.form.submit()">
                                        <label class="btn btn-sm <?= (int) ($tl['deleted_at'] ?? 0) === 1 ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                                               for="tl_<?= esc($tl['id']) ?>">
                                            <?= esc($tl['ten_the_loai']) ?><?= (int) ($tl['deleted_at'] ?? 0) === 1 ? ' (Đã thu hồi)' : '' ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold d-block mb-2">
                                    <i class="bi bi-building"></i> Nhà xuất bản:
                                </label>
                                <select name="nxb" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">-- Tất cả nhà xuất bản --</option>
                                    <?php foreach ($ds_nxb as $item): ?>
                                        <option value="<?= esc($item['id']) ?>" <?= $nxb == $item['id'] ? 'selected' : '' ?>>
                                            <?= esc($item['ten_nxb']) ?><?= (int) ($item['deleted_at'] ?? 0) === 1 ? ' (Đã thu hồi)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold d-block mb-2">
                                    <i class="bi bi-check2-circle"></i> Trạng thái sách:
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <input type="radio" class="btn-check" name="trang_thai" id="st_all" value=""
                                        <?= $trang_thai === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="btn btn-sm btn-outline-secondary" for="st_all">Tất cả</label>

                                    <?php
                                    $status_styles = [
                                        'Sẵn sàng'  => 'btn-outline-success',
                                        'Tạm hết'   => 'btn-outline-warning',
                                        'Sách hỏng' => 'btn-outline-danger',
                                    ];
                                    foreach ($status_styles as $st => $btn_class):
                                        $id_st = md5($st);
                                    ?>
                                        <input type="radio" class="btn-check" name="trang_thai" id="st_<?= $id_st ?>"
                                            value="<?= esc($st) ?>" <?= $trang_thai === $st ? 'checked' : '' ?>
                                            onchange="this.form.submit()">
                                        <label class="btn btn-sm <?= $btn_class ?>" for="st_<?= $id_st ?>">
                                            <?= esc($st) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD XEM CHI TIẾT / XÁC NHẬN KHÔI PHỤC / XÓA HẲN (MẶC ĐỊNH ẨN) -->
        <div class="card border-info mb-4 d-none" id="trashActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin sách đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Cuốn sách này sẽ quay lại danh sách <b>Quản lý sách</b> đang hoạt động.
                    <div class="mt-1 small text-dark d-none" id="restoreRelationNote"></div>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Bản ghi sách và các liên kết thể loại gắn kèm sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>!
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã sách</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="card_ten_sach">Tên sách</label>
                        <input type="text" class="form-control" id="card_ten_sach" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_tac_gia">Tác giả</label>
                        <input type="text" class="form-control" id="card_tac_gia" disabled>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="card_nxb">Nhà xuất bản</label>
                        <input type="text" class="form-control" id="card_nxb" disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_so_luong">Số lượng</label>
                        <input type="text" class="form-control" id="card_so_luong" disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                        <input type="text" class="form-control" id="card_trang_thai" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_borrow_info">Lịch sử mượn/trả</label>
                        <input type="text" class="form-control" id="card_borrow_info" disabled>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold d-block mb-1">Thể loại gắn kèm</label>
                        <div class="border rounded p-2 bg-light d-flex flex-wrap gap-1" id="card_the_loai_list"></div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('books/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_the_loai" value="<?= esc($the_loai) ?>">
                    <input type="hidden" name="return_nxb" value="<?= esc($nxb) ?>">
                    <input type="hidden" name="return_trang_thai" value="<?= esc($trang_thai) ?>">
                    <input type="hidden" name="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn cuốn sách này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH SÁCH ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="100">Mã sách</th>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th>Thể loại</th>
                            <th>Nhà xuất bản</th>
                            <th class="text-center" width="70">SL</th>
                            <th class="text-center" width="110">Trạng thái</th>
                            <th class="text-center" width="150">Lịch sử mượn</th>
                            <th class="text-center" width="240">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_sach)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có cuốn sách nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_sach as $sach):
                            $sach_id = (int) $sach['id'];
                            $trang_thai_hien_tai = ($sach['trang_thai'] === 'Sách hỏng')
                                ? 'Sách hỏng'
                                : (((int) $sach['so_luong'] <= 0) ? 'Tạm hết' : 'Sẵn sàng');
                            $sach['trang_thai_hien_tai'] = $trang_thai_hien_tai;

                            $status_badge = match ($trang_thai_hien_tai) {
                                'Tạm hết'   => 'bg-warning text-dark',
                                'Sách hỏng' => 'bg-danger',
                                default     => 'bg-success',
                            };

                            $total_rows_ct = (int) ($sach['so_dong_ct_phieu_muon'] ?? 0);
                            $total_slips   = (int) ($sach['so_phieu_muon_tong'] ?? 0);
                            $active_slips  = (int) ($sach['so_phieu_muon_chua_tra'] ?? 0);
                            $can_delete    = ($total_rows_ct === 0);

                            if ($total_rows_ct === 0) {
                                $borrow_badge_class = 'bg-secondary';
                                $borrow_badge_text  = '0 phiếu mượn';
                            } elseif ($active_slips > 0) {
                                $borrow_badge_class = 'bg-danger';
                                $borrow_badge_text  = $active_slips . ' chưa trả / ' . $total_slips . ' phiếu';
                            } elseif ($total_slips > 0) {
                                $borrow_badge_class = 'bg-warning text-dark';
                                $borrow_badge_text  = $total_slips . ' phiếu mượn';
                            } else {
                                $borrow_badge_class = 'bg-warning text-dark';
                                $borrow_badge_text  = $total_rows_ct . ' bản ghi mượn';
                            }

                            $cats = $sach['the_loai_list'] ?? [];
                            $items_map[$sach_id] = $sach;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $sach_id === $form_id) {
                                $reopen_item = $sach;
                            }
                        ?>
                            <tr>
                                <td class="text-center">
                                    <?php if (!empty($sach['anh_bia_url'])): ?>
                                        <img src="<?= esc($sach['anh_bia_url']) ?>" alt="<?= esc($sach['ten_sach']) ?>"
                                             class="rounded border" style="width: 42px; height: 58px; object-fit: cover;" loading="lazy">
                                    <?php else: ?>
                                        <div class="border rounded bg-body-tertiary d-inline-flex align-items-center justify-content-center text-muted"
                                             style="width: 42px; height: 58px;">
                                            <i class="bi bi-book"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold"><?= esc($sach['ten_sach']) ?></td>
                                <td><?= esc($sach['tac_gia']) ?></td>
                                <td>
                                    <?php if (!empty($cats)): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($cats as $cat): ?>
                                                <?php if ((int) ($cat['deleted_at'] ?? 0) === 1): ?>
                                                    <span class="badge bg-secondary" title="Thể loại đã thu hồi">
                                                        <?= esc($cat['ten_the_loai']) ?> (Đã thu hồi)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-info text-dark">
                                                        <?= esc($cat['ten_the_loai']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($sach['ten_nxb'])): ?>
                                        <?= esc($sach['ten_nxb']) ?>
                                        <?php if ((int) ($sach['nxb_deleted'] ?? 0) === 1): ?>
                                            <span class="text-muted small">(Đã thu hồi)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= (int) $sach['so_luong'] ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $status_badge ?>"><?= esc($trang_thai_hien_tai) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $borrow_badge_class ?>"><?= esc($borrow_badge_text) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $sach_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-success" title="Khôi phục"
                                                data-action="restore" data-id="<?= $sach_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_delete ? 'btn-danger' : 'btn-outline-danger' ?>"
                                                title="<?= $can_delete ? 'Xóa hẳn' : 'Không thể xóa hẳn vì còn ' . $total_rows_ct . ' bản ghi lịch sử mượn/trả' ?>"
                                                data-action="force_delete" data-id="<?= $sach_id ?>">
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
                    Hiển thị <b><?= count($ds_sach) ?></b> / <b><?= $total_rows ?></b> quyển sách đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <?php if ($total_page >= 1):
                    $query_params = [];
                    if ($keyword !== '')      $query_params['keyword']    = $keyword;
                    if ($the_loai !== '')     $query_params['the_loai']   = $the_loai;
                    if ($nxb !== '')          $query_params['nxb']        = $nxb;
                    if ($trang_thai !== '')   $query_params['trang_thai'] = $trang_thai;
                    if (($limit ?? 10) != 10) $query_params['limit']      = $limit;
                ?>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page - 1; ?>
                            <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>">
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

    function renderCategoryBadges(container, cats) {
        if (!container) return;
        container.textContent = '';

        if (!Array.isArray(cats) || cats.length === 0) {
            const empty = document.createElement('span');
            empty.className   = 'text-muted fst-italic';
            empty.textContent = 'Không có thể loại gắn kèm';
            container.appendChild(empty);
            return;
        }

        cats.forEach((cat) => {
            const isDeleted = parseInt(cat.deleted_at ?? 0, 10) === 1;
            const badge     = document.createElement('span');
            badge.className = isDeleted ? 'badge bg-secondary' : 'badge bg-info text-dark';
            badge.textContent = String(cat.ten_the_loai ?? '') + (isDeleted ? ' (Đã thu hồi)' : '');
            container.appendChild(badge);
        });
    }

    function openTrashCard(mode, item) {
        const card                = byId('trashActionCard');
        const header              = byId('cardHeader');
        const title               = byId('cardTitle');
        const actionType          = byId('card_action_type');
        const cardId              = byId('card_id');
        const restoreInfoBox      = byId('restoreInfoBox');
        const restoreRelationNote = byId('restoreRelationNote');
        const forceWarningBox     = byId('forceWarningBox');
        const forceBlockedBox     = byId('forceBlockedBox');
        const confirmWrap         = byId('confirmForceWrap');
        const confirmCb           = byId('card_confirm_force');
        const btnRestore          = byId('btnRestoreCard');
        const btnForceDelete      = byId('btnForceDeleteCard');

        if (!card || !header || !title || !actionType || !cardId || !item) return;

        const totalBorrowRows = parseInt(item.so_dong_ct_phieu_muon ?? 0, 10);
        const totalSlips      = parseInt(item.so_phieu_muon_tong ?? 0, 10);
        const activeSlips     = parseInt(item.so_phieu_muon_chua_tra ?? 0, 10);
        const nxbDeleted      = parseInt(item.nxb_deleted ?? 0, 10) === 1;
        const cats            = Array.isArray(item.the_loai_list) ? item.the_loai_list : [];
        const deletedCats     = cats.filter(c => parseInt(c.deleted_at ?? 0, 10) === 1).map(c => String(c.ten_the_loai ?? ''));
        const canDelete       = (totalBorrowRows === 0);

        clearForceError();
        if (confirmCb)           confirmCb.checked = false;
        if (restoreInfoBox)      restoreInfoBox.classList.add('d-none');
        if (restoreRelationNote) { restoreRelationNote.textContent = ''; restoreRelationNote.classList.add('d-none'); }
        if (forceWarningBox)     forceWarningBox.classList.add('d-none');
        if (forceBlockedBox)     { forceBlockedBox.textContent = ''; forceBlockedBox.classList.add('d-none'); }
        if (confirmWrap)         confirmWrap.classList.add('d-none');
        if (btnRestore)          btnRestore.classList.add('d-none');
        if (btnForceDelete)      btnForceDelete.classList.add('d-none');

        const nxbLabel = item.ten_nxb
            ? String(item.ten_nxb) + (nxbDeleted ? ' (Đã thu hồi)' : '')
            : '-';

        let borrowLabel = '0 phiếu mượn';
        if (totalBorrowRows > 0) {
            if (activeSlips > 0) {
                borrowLabel = activeSlips + ' chưa trả / ' + totalSlips + ' phiếu';
            } else if (totalSlips > 0) {
                borrowLabel = totalSlips + ' phiếu mượn';
            } else {
                borrowLabel = totalBorrowRows + ' bản ghi mượn';
            }
        }

        cardId.value                    = String(item.id);
        byId('card_id_display').value   = item.ma_sach || ('Sach' + String(item.id).padStart(3, '0'));
        byId('card_ten_sach').value     = item.ten_sach || '';
        byId('card_tac_gia').value      = item.tac_gia || '';
        byId('card_nxb').value          = nxbLabel;
        byId('card_so_luong').value     = String(parseInt(item.so_luong ?? 0, 10));
        byId('card_trang_thai').value   = item.trang_thai_hien_tai || item.trang_thai || '';
        byId('card_borrow_info').value  = borrowLabel;
        renderCategoryBadges(byId('card_the_loai_list'), cats);

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết sách đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục sách';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (restoreInfoBox) restoreInfoBox.classList.remove('d-none');
            if (restoreRelationNote && (nxbDeleted || deletedCats.length > 0)) {
                const notes = [];
                if (nxbDeleted) notes.push('nhà xuất bản đang ở trạng thái đã thu hồi');
                if (deletedCats.length > 0) notes.push('thể loại đã thu hồi (' + deletedCats.join(', ') + ')');
                restoreRelationNote.textContent = 'Lưu ý: Cuốn sách vẫn sẽ khôi phục bình thường, nhưng hiện gắn với ' + notes.join(' và ') + '.';
                restoreRelationNote.classList.remove('d-none');
            }
            if (btnRestore) btnRestore.classList.remove('d-none');
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn sách';
            card.className   = 'card border-danger mb-4 shadow';
            header.className = 'card-header bg-danger text-white d-flex align-items-center';

            if (canDelete) {
                if (forceWarningBox) forceWarningBox.classList.remove('d-none');
                if (confirmWrap)     confirmWrap.classList.remove('d-none');
                if (btnForceDelete)  btnForceDelete.classList.remove('d-none');
            } else if (forceBlockedBox) {
                forceBlockedBox.textContent =
                    'Không thể xóa hẳn cuốn sách này vì còn ' + totalBorrowRows +
                    ' bản ghi lịch sử mượn/trả (' + activeSlips + ' phiếu chưa trả). ' +
                    'Hãy giữ lại ở trạng thái đã thu hồi để bảo toàn lịch sử phiếu mượn.';
                forceBlockedBox.classList.remove('d-none');
            }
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