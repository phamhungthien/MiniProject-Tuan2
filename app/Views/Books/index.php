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
        <h3 class="mb-0">Quản lý sách</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('books/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1">
                    <?= $trashed_count ?>
                </span>
            </a>
            <button type="button" class="btn btn-success" data-action="add">
                <i class="bi bi-plus-circle me-1"></i> Thêm sách mới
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
                        <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- TÌM KIẾM & FILTER -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('books') ?>">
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
                                <a href="<?= base_url('books') ?>" class="btn btn-outline-danger" title="Đặt lại">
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
                                        <label class="btn btn-sm btn-outline-primary" for="tl_<?= esc($tl['id']) ?>">
                                            <?= esc($tl['ten_the_loai']) ?>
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
                                            <?= esc($item['ten_nxb']) ?>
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

        <!-- CARD THÊM / XEM CHI TIẾT / SỬA / XÁC NHẬN XÓA MỀM (MẶC ĐỊNH ẨN) -->
        <div class="card border-primary mb-4 d-none" id="bookActionCard">
            <div class="card-header bg-info text-white d-flex align-items-center" id="cardHeader">
                <h5 class="mb-0" id="cardTitle">Thông tin sách</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-none mb-3" id="deleteWarningBox">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Xác nhận xóa mềm:</strong> Cuốn sách này sẽ được chuyển vào mục
                    <a href="<?= base_url('books/trash') ?>" class="alert-link">Đã thu hồi</a>
                    (lịch sử mượn/trả và các thể loại gắn kèm vẫn được bảo toàn) và có thể khôi phục lại!
                </div>

                <form method="POST" action="<?= base_url('books/handle') ?>" id="bookActionForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã sách</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="card_ten_sach">
                                Tên sách <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="ten_sach" id="card_ten_sach" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_ten_sach"></div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="card_tac_gia">
                                Tác giả <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="tac_gia" id="card_tac_gia" class="form-control editable-field">
                            <div class="invalid-feedback d-none" id="err_tac_gia"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="card_nxb">
                                Nhà xuất bản <span class="text-danger">*</span>
                            </label>
                            <select name="nxb_id" id="card_nxb" class="form-select editable-field">
                                <option value="">-- Chọn nhà xuất bản --</option>
                                <?php foreach ($ds_nxb as $item): ?>
                                    <option value="<?= esc($item['id']) ?>"><?= esc($item['ten_nxb']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-none" id="err_nxb_id"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_so_luong">
                                Số lượng <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="so_luong" id="card_so_luong"
                                   class="form-control editable-field" min="0" step="1">
                            <div class="invalid-feedback d-none" id="err_so_luong"></div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                            <!-- Luôn disabled: chỉ tự nhảy theo số lượng hoặc nút gạt Sách hỏng -->
                            <select id="card_trang_thai" class="form-select fw-semibold" disabled>
                                <option value="Sẵn sàng">Sẵn sàng</option>
                                <option value="Tạm hết">Tạm hết</option>
                                <option value="Sách hỏng">Sách hỏng</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold d-block mb-1">
                                Thể loại <span class="text-danger">*</span>
                                <small class="text-muted fw-normal">(Có thể chọn nhiều thể loại)</small>
                            </label>
                            <div class="border rounded p-2 d-flex flex-wrap gap-3" id="categoryBoxWrap" style="max-height: 150px; overflow-y: auto;">
                                <?php if (empty($ds_the_loai)): ?>
                                    <span class="text-muted fst-italic">Chưa có thể loại sách nào đang hoạt động.</span>
                                <?php else: foreach ($ds_the_loai as $tl): ?>
                                    <div class="form-check m-0">
                                        <input class="form-check-input editable-field the-loai-checkbox"
                                               type="checkbox"
                                               name="the_loai_ids[]"
                                               value="<?= esc($tl['id']) ?>"
                                               id="card_tl_<?= esc($tl['id']) ?>">
                                        <label class="form-check-label" for="card_tl_<?= esc($tl['id']) ?>">
                                            <?= esc($tl['ten_the_loai']) ?>
                                        </label>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                            <div class="invalid-feedback d-none" id="err_the_loai_ids"></div>
                            <div class="form-text text-warning d-none mt-1" id="deletedCategoriesNote"></div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input editable-field" type="checkbox" role="switch"
                                       id="card_is_damaged" name="is_damaged" value="1">
                                <label class="form-check-label fw-semibold text-danger" for="card_is_damaged">
                                    Đánh dấu là Sách hỏng
                                </label>
                            </div>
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

        <!-- BẢNG SÁCH -->
        <div class="card shadow-sm" id="bookTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="100">Mã sách</th>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th>Thể loại</th>
                            <th>Nhà xuất bản</th>
                            <th class="text-center" width="95">Số lượng</th>
                            <th class="text-center" width="120">Trạng thái</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_sach)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu sách phù hợp.</td></tr>
                        <?php else: foreach ($ds_sach as $sach):
                            $sach_id = (int) $sach['id'];
                            $trang_thai_hien_tai = ($sach['trang_thai'] === 'Sách hỏng')
                                ? 'Sách hỏng'
                                : (((int) $sach['so_luong'] <= 0) ? 'Tạm hết' : 'Sẵn sàng');
                            $sach['trang_thai_hien_tai'] = $trang_thai_hien_tai;

                            $badge = match ($trang_thai_hien_tai) {
                                'Tạm hết'   => 'bg-warning text-dark',
                                'Sách hỏng' => 'bg-danger',
                                default     => 'bg-success',
                            };
                            $cats = $sach['the_loai_list'] ?? [];

                            $items_map[$sach_id] = $sach;
                            if ($form_mode === 'edit' && $form_id > 0 && $sach_id === $form_id) {
                                $reopen_item = $sach;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($sach['ma_sach']) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($sach['ten_sach']) ?></td>
                                <td><?= esc($sach['tac_gia']) ?></td>
                                <td>
                                    <?php if (!empty($cats)): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($cats as $cat): ?>
                                                <?php if ((int) ($cat['deleted_at'] ?? 0) === 1): ?>
                                                    <span class="badge bg-secondary" title="Thể loại đã bị xóa mềm">
                                                        <?= esc($cat['ten_the_loai']) ?> (Đã xóa)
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
                                            <span class="text-muted small">(Đã xóa)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= (int) $sach['so_luong'] ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $badge ?>"><?= esc($trang_thai_hien_tai) ?></span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $sach_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                data-action="edit" data-id="<?= $sach_id ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                data-action="delete" data-id="<?= $sach_id ?>">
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
                    Hiển thị <b><?= count($ds_sach) ?></b> / <b><?= $total_rows ?></b> quyển sách (Trang <?= $page ?>/<?= $total_page ?>)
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
                            <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>">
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
        ten_sach: { input: 'card_ten_sach', err: 'err_ten_sach' },
        tac_gia:  { input: 'card_tac_gia',  err: 'err_tac_gia' },
        nxb_id:   { input: 'card_nxb',      err: 'err_nxb_id' },
        so_luong: { input: 'card_so_luong', err: 'err_so_luong' },
    };

    let currentMode = '';

    function clearFieldError(fieldKey) {
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
            if (el)  el.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'the_loai_ids') {
            const wrap = byId('categoryBoxWrap');
            const err  = byId('err_the_loai_ids');
            if (wrap) wrap.classList.remove('border-danger');
            if (err)  { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        }
    }

    function clearAllErrors() {
        Object.keys(FIELD_MAP).forEach(clearFieldError);
        clearFieldError('the_loai_ids');
    }

    function setFieldError(fieldKey, message) {
        if (!message) return;
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
            if (el)  el.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'the_loai_ids') {
            const wrap = byId('categoryBoxWrap');
            const err  = byId('err_the_loai_ids');
            if (wrap) wrap.classList.add('border-danger');
            if (err)  { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        }
    }

    function applyFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach(key => setFieldError(key, errors[key]));

        const order = ['ten_sach', 'tac_gia', 'nxb_id', 'so_luong', 'the_loai_ids'];
        for (const k of order) {
            if (errors[k]) {
                const target = (k === 'the_loai_ids')
                    ? byId('categoryBoxWrap')
                    : (FIELD_MAP[k] ? byId(FIELD_MAP[k].input) : null);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (k === 'the_loai_ids') {
                        const firstCb = target.querySelector('.the-loai-checkbox');
                        if (firstCb) firstCb.focus({ preventScroll: true });
                    } else if (typeof target.focus === 'function') {
                        target.focus({ preventScroll: true });
                    }
                }
                break;
            }
        }
    }

    function validateTenSachField() {
        const val = byId('card_ten_sach')?.value.trim() || '';
        return val !== '' ? '' : 'Tên sách không được để trống.';
    }

    function validateTacGiaField() {
        const val = byId('card_tac_gia')?.value.trim() || '';
        return val !== '' ? '' : 'Tác giả không được để trống.';
    }

    function validateNxbField() {
        const el = byId('card_nxb');
        if (!el) return '';
        const val = el.value.trim();
        if (!val || !/^[1-9]\d*$/.test(val)) {
            return 'Vui lòng chọn nhà xuất bản.';
        }
        const selectedOpt = el.options[el.selectedIndex];
        if (selectedOpt && selectedOpt.dataset.deleted === '1') {
            return 'Nhà xuất bản này đã bị xóa mềm, vui lòng chọn nhà xuất bản khác.';
        }
        return '';
    }

    function validateSoLuongField() {
        const el = byId('card_so_luong');
        if (!el) return '';
        if (el.validity && el.validity.badInput) {
            return 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.';
        }
        const val = el.value.trim();
        if (val === '') {
            return 'Vui lòng nhập số lượng sách.';
        }
        if (!/^\d+$/.test(val)) {
            return 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.';
        }
        return '';
    }

    function validateTheLoaiField() {
        const checkedCount = document.querySelectorAll('.the-loai-checkbox:checked').length;
        return checkedCount > 0 ? '' : 'Vui lòng chọn ít nhất 1 thể loại sách.';
    }

    function ensurePublisherOption(selectEl, nxbId, nxbName, isDeleted) {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-nxb-opt').forEach(opt => opt.remove());

        const idStr = String(nxbId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some(opt => opt.value === idStr);
        if (!exists) {
            const opt           = document.createElement('option');
            opt.value           = idStr;
            opt.className       = 'temp-nxb-opt';
            opt.dataset.deleted = isDeleted ? '1' : '0';
            opt.textContent     = (nxbName || (`NXB #${idStr}`)) + (isDeleted ? ' (Đã xóa)' : ' (Không còn trong danh sách)');
            selectEl.appendChild(opt);
        }
    }

    function syncBookStatus() {
        const isDamaged = byId('card_is_damaged')?.checked || false;
        const slEl      = byId('card_so_luong');
        const statusEl  = byId('card_trang_thai');
        if (!statusEl) return;

        const raw = slEl ? slEl.value.trim() : '';
        if (isDamaged) {
            statusEl.value = 'Sách hỏng';
        } else if (!/^\d+$/.test(raw) || parseInt(raw, 10) <= 0) {
            statusEl.value = 'Tạm hết';
        } else {
            statusEl.value = 'Sẵn sàng';
        }
    }

    function resetCategoryCheckboxes() {
        document.querySelectorAll('.the-loai-checkbox').forEach(cb => cb.checked = false);
        const note = byId('deletedCategoriesNote');
        if (note) {
            note.textContent = '';
            note.classList.add('d-none');
        }
    }

    function setTableDimmed(isDimmed) {
        const tableCard = byId('bookTableCard');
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

    function openBookCard(mode, sach = null, oldData = null) {
        const card       = byId('bookActionCard');
        const header     = byId('cardHeader');
        const title      = byId('cardTitle');
        const btnSave    = byId('btnSaveCard');
        const btnDelete  = byId('btnDeleteCard');
        const warnBox    = byId('deleteWarningBox');
        const actionType = byId('card_action_type');
        const isDamaged  = byId('card_is_damaged');
        const selectNxb  = byId('card_nxb');
        const statusEl   = byId('card_trang_thai');
        const note       = byId('deletedCategoriesNote');
        const fields     = document.querySelectorAll('#bookActionCard .editable-field');

        if (!card || !header || !title || !actionType || !isDamaged || !selectNxb) return;

        clearAllErrors();
        currentMode = mode;

        if (warnBox)   warnBox.classList.add('d-none');
        if (btnSave)   btnSave.classList.add('d-none');
        if (btnDelete) btnDelete.classList.add('d-none');
        resetCategoryCheckboxes();

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);

        if (mode === 'add') {
            ensurePublisherOption(selectNxb, '', '', false);
            actionType.value              = 'add';
            byId('card_id').value         = '';
            byId('card_id_display').value = NEXT_CODE_STR;
            byId('card_ten_sach').value   = hasOldKey('ten_sach') ? String(oldData.ten_sach ?? '') : '';
            byId('card_tac_gia').value    = hasOldKey('tac_gia') ? String(oldData.tac_gia ?? '') : '';
            selectNxb.value               = hasOldKey('nxb_id') ? String(oldData.nxb_id ?? '') : '';
            byId('card_so_luong').value   = hasOldKey('so_luong') ? String(oldData.so_luong ?? '') : '1';
            isDamaged.checked             = hasOldKey('is_damaged') ? (String(oldData.is_damaged) === '1') : false;

            if (hasOldKey('the_loai_ids') && Array.isArray(oldData.the_loai_ids)) {
                const oldCatIds = oldData.the_loai_ids.map(String);
                document.querySelectorAll('.the-loai-checkbox').forEach(cb => {
                    cb.checked = oldCatIds.includes(String(cb.value));
                });
            }

            syncBookStatus();

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Thêm sách mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            fields.forEach(el => el.disabled = false);

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Thêm sách';
                btnSave.className = 'btn btn-success';
            }
        } else if (sach) {
            ensurePublisherOption(selectNxb, sach.nxb_id, sach.ten_nxb, parseInt(sach.nxb_deleted ?? 0, 10) === 1);

            byId('card_id').value         = sach.id;
            byId('card_id_display').value = sach.ma_sach || ('Sach' + String(sach.id).padStart(3, '0'));
            byId('card_ten_sach').value   = hasOldKey('ten_sach') ? String(oldData.ten_sach ?? '') : (sach.ten_sach || '');
            byId('card_tac_gia').value    = hasOldKey('tac_gia') ? String(oldData.tac_gia ?? '') : (sach.tac_gia || '');
            selectNxb.value               = hasOldKey('nxb_id') ? String(oldData.nxb_id ?? '') : String(sach.nxb_id || '');
            byId('card_so_luong').value   = hasOldKey('so_luong') ? String(oldData.so_luong ?? '') : String(parseInt(sach.so_luong ?? 0, 10));
            isDamaged.checked             = hasOldKey('is_damaged')
                ? (String(oldData.is_damaged) === '1')
                : ((sach.trang_thai || '').trim() === 'Sách hỏng');

            const selectedIds = (hasOldKey('the_loai_ids') && Array.isArray(oldData.the_loai_ids))
                ? oldData.the_loai_ids.map(String)
                : (sach.the_loai_ids || []).map(String);

            document.querySelectorAll('.the-loai-checkbox').forEach(cb => {
                cb.checked = selectedIds.includes(String(cb.value));
            });

            // Cảnh báo nếu sách đang gắn thể loại đã bị xóa mềm
            const deletedCats = (sach.the_loai_list || [])
                .filter(cat => parseInt(cat.deleted_at, 10) === 1)
                .map(cat => cat.ten_the_loai);

            if (deletedCats.length > 0 && note) {
                note.textContent = 'Lưu ý: Sách đang gắn thể loại đã xóa mềm (' + deletedCats.join(', ') + '). Nếu bấm Lưu thay đổi, thể loại đã xóa sẽ bị gỡ khỏi sách.';
                note.classList.remove('d-none');
            }

            syncBookStatus();

            if (mode === 'view') {
                actionType.value = 'view';
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết thông số sách';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);
            } else if (mode === 'edit') {
                actionType.value = 'edit';
                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thông tin sách';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                fields.forEach(el => el.disabled = false);

                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                actionType.value = 'delete';
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm sách';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                fields.forEach(el => el.disabled = true);

                if (warnBox)   warnBox.classList.remove('d-none');
                if (btnDelete) btnDelete.classList.remove('d-none');
            }
        }

        if (statusEl) statusEl.disabled = true;

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeBookCard() {
        clearAllErrors();
        currentMode = '';
        const card = byId('bookActionCard');
        if (card) card.classList.add('d-none');
        setTableDimmed(false);
    }

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;
        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'add') {
            openBookCard('add');
        } else if (action === 'close') {
            closeBookCard();
        } else if (action === 'view' || action === 'edit' || action === 'delete') {
            const id   = trigger.dataset.id || '';
            const item = ITEMS_MAP[id];
            if (!item) {
                console.error('Không tìm thấy dữ liệu sách id =', id, ITEMS_MAP);
                return;
            }
            openBookCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form       = byId('bookActionForm');
        const inputName  = byId('card_ten_sach');
        const inputAuth  = byId('card_tac_gia');
        const selectNxb  = byId('card_nxb');
        const inputQty   = byId('card_so_luong');
        const isDamaged  = byId('card_is_damaged');
        const catBoxWrap = byId('categoryBoxWrap');

        if (inputName) {
            inputName.addEventListener('input', () => clearFieldError('ten_sach'));
        }

        if (inputAuth) {
            inputAuth.addEventListener('input', () => clearFieldError('tac_gia'));
        }

        if (selectNxb) {
            selectNxb.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                const msg = validateNxbField();
                if (msg) setFieldError('nxb_id', msg);
                else clearFieldError('nxb_id');
            });
        }

        if (inputQty) {
            inputQty.addEventListener('input', () => {
                clearFieldError('so_luong');
                syncBookStatus();
            });
            inputQty.addEventListener('change', () => {
                if (currentMode !== 'add' && currentMode !== 'edit') return;
                syncBookStatus();
                const msg = validateSoLuongField();
                if (msg) setFieldError('so_luong', msg);
                else clearFieldError('so_luong');
            });
        }

        if (isDamaged) {
            isDamaged.addEventListener('change', syncBookStatus);
        }

        if (catBoxWrap) {
            catBoxWrap.addEventListener('change', (e) => {
                if (e.target instanceof Element && e.target.classList.contains('the-loai-checkbox')) {
                    clearFieldError('the_loai_ids');
                }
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

                const errors  = {};
                const errName = validateTenSachField();
                const errAuth = validateTacGiaField();
                const errNxb  = validateNxbField();
                const errQty  = validateSoLuongField();
                const errCats = validateTheLoaiField();

                if (errName) errors.ten_sach     = errName;
                if (errAuth) errors.tac_gia      = errAuth;
                if (errNxb)  errors.nxb_id       = errNxb;
                if (errQty)  errors.so_luong     = errQty;
                if (errCats) errors.the_loai_ids = errCats;

                if (Object.keys(errors).length > 0) {
                    e.preventDefault();
                    applyFieldErrors(errors);
                }
            });
        }

        if (SERVER_FORM_MODE === 'add') {
            openBookCard('add', null, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        } else if (SERVER_FORM_MODE === 'edit' && SERVER_FORM_ID > 0) {
            const fallbackItem = SERVER_REOPEN_ITEM || {
                id: SERVER_FORM_ID,
                ma_sach: 'Sach' + String(SERVER_FORM_ID).padStart(3, '0'),
                ten_sach: SERVER_FORM_OLD?.ten_sach ?? '',
                tac_gia: SERVER_FORM_OLD?.tac_gia ?? '',
                nxb_id: SERVER_FORM_OLD?.nxb_id ?? '',
                ten_nxb: '',
                nxb_deleted: 0,
                so_luong: SERVER_FORM_OLD?.so_luong ?? 0,
                trang_thai: (SERVER_FORM_OLD?.is_damaged === '1') ? 'Sách hỏng' : 'Sẵn sàng',
                the_loai_list: [],
                the_loai_ids: [],
            };
            openBookCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();
</script>
<?= $this->endSection() ?>