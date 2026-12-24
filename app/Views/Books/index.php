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
 * @var bool   $can_manage
 */

$form_errors   = session()->getFlashdata('form_errors') ?? [];
$form_mode     = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id       = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old       = session()->getFlashdata('form_old');
$form_old      = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count = (int) ($trashed_count ?? 0);
$can_manage    = (bool) ($can_manage ?? in_array((string) session()->get('role'), ['qtv', 'super_admin'], true));
$has_filters   = ($keyword !== '' || $is_filtering || ($limit ?? 10) != 10);
$reopen_item   = null;
$items_map     = [];

$toast_success = session()->getFlashdata('success');
$toast_error   = session()->getFlashdata('error');
$toast_msg     = $toast_error ?: $toast_success;
$toast_class   = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>
<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>

<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Quản lý sách</h3>
        <?php if ($can_manage): ?>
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
        <?php endif; ?>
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
            <div class="alert alert-success fade show d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div><?= esc($toast_success) ?></div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($can_manage && session()->getFlashdata('show_trash_link')): ?>
                        <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            </div>
        <?php endif; ?>

        <div class="alert alert-danger alert-dismissible fade show d-none" id="ajaxErrorAlert">
            <span id="ajaxErrorText"></span>
            <button type="button" class="btn-close" id="btnCloseAjaxError" aria-label="Đóng"></button>
        </div>

        <!-- TÌM KIẾM & BỘ LỌC (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('books') ?>" id="bookFilterForm">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-5 col-md-12">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã sách, tên sách hoặc tác giả..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-2 col-md-4">
                            <select name="limit" id="filter_limit" class="form-select" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-lg-5 col-md-8 d-flex flex-wrap gap-2 align-items-center">
                            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterBox">
                                <i class="bi bi-funnel"></i> Bộ lọc
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-filter-circle"></i> Lọc
                            </button>

                            <a href="<?= base_url('books') ?>" class="btn btn-outline-danger <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>

                            <span class="spinner-border spinner-border-sm text-primary d-none ms-1" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
                    </div>

                    <div class="collapse <?= $is_filtering ? 'show' : '' ?> mt-3" id="filterBox">
                        <div class="border-top pt-3 row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold d-block mb-2">
                                    <i class="bi bi-tags"></i> Thể loại sách:
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <input type="radio" class="btn-check filter-auto" name="the_loai" id="tl_all" value=""
                                        <?= $the_loai === '' ? 'checked' : '' ?>>
                                    <label class="btn btn-sm btn-outline-primary" for="tl_all">Tất cả</label>

                                    <?php foreach ($ds_the_loai as $tl): ?>
                                        <input type="radio" class="btn-check filter-auto" name="the_loai" id="tl_<?= esc($tl['id']) ?>"
                                               value="<?= esc($tl['id']) ?>" <?= $the_loai == $tl['id'] ? 'checked' : '' ?>>
                                        <label class="btn btn-sm btn-outline-primary" for="tl_<?= esc($tl['id']) ?>">
                                            <?= esc($tl['ten_the_loai']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold d-block mb-2" for="filter_nxb">
                                    <i class="bi bi-building"></i> Nhà xuất bản:
                                </label>
                                <select name="nxb" id="filter_nxb" class="form-select form-select-sm filter-auto">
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
                                    <input type="radio" class="btn-check filter-auto" name="trang_thai" id="st_all" value=""
                                        <?= $trang_thai === '' ? 'checked' : '' ?>>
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
                                        <input type="radio" class="btn-check filter-auto" name="trang_thai" id="st_<?= $id_st ?>"
                                               value="<?= esc($st) ?>" <?= $trang_thai === $st ? 'checked' : '' ?>>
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

        <!-- CARD THÊM / XEM / SỬA / XÓA MỀM -->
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

                <form method="POST" action="<?= base_url('books/handle') ?>" id="bookActionForm" enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="edit">
                    <input type="hidden" name="id" id="card_id">

                    <div class="row g-3">
                        <div class="col-md-3 col-lg-2 text-center">
                            <label class="form-label fw-semibold d-block">Ảnh bìa</label>
                            <div class="border rounded bg-body-tertiary d-flex align-items-center justify-content-center mx-auto overflow-hidden"
                                 style="width: 130px; height: 180px;">
                                <img id="coverPreviewImg" src="" alt="Ảnh bìa sách" class="w-100 h-100 d-none" style="object-fit: cover;">
                                <div id="coverPlaceholder" class="text-muted small px-2">
                                    <i class="bi bi-image fs-1 d-block mb-1"></i>
                                    Chưa có ảnh
                                </div>
                            </div>
                        </div>

                        <div class="col-md-9 col-lg-10">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold" for="card_id_display">Mã sách</label>
                                    <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                                </div>

                                <div class="col-md-9">
                                    <label class="form-label fw-semibold" for="card_ten_sach">
                                        Tên sách <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="ten_sach" id="card_ten_sach" class="form-control editable-field">
                                    <div class="invalid-feedback d-none" id="err_ten_sach"></div>
                                </div>

                                <div class="col-md-6">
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
                                    <select id="card_trang_thai" class="form-select fw-semibold" disabled>
                                        <option value="Sẵn sàng">Sẵn sàng</option>
                                        <option value="Tạm hết">Tạm hết</option>
                                        <option value="Sách hỏng">Sách hỏng</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="card_anh_bia">
                                        Tải ảnh bìa <small class="text-muted fw-normal">(JPG, PNG, WEBP — tối đa 2MB)</small>
                                    </label>
                                    <input type="file" name="anh_bia" id="card_anh_bia"
                                           class="form-control editable-field"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <div class="invalid-feedback d-none" id="err_anh_bia"></div>
                                    <div class="form-check mt-1 d-none" id="removeCoverWrap">
                                        <input class="form-check-input editable-field" type="checkbox" name="remove_cover" value="1" id="card_remove_cover">
                                        <label class="form-check-label small text-danger" for="card_remove_cover">
                                            Gỡ ảnh bìa hiện tại
                                        </label>
                                    </div>
                                </div>
                            </div>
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
                        <button type="submit" class="btn btn-primary d-none" id="btnSaveCard">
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
                            <th class="text-center" width="70">Ảnh</th>
                            <th class="text-center" width="100">Mã sách</th>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th>Thể loại</th>
                            <th>Nhà xuất bản</th>
                            <th class="text-center" width="90">Số lượng</th>
                            <th class="text-center" width="115">Trạng thái</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="bookTableBody">
                        <?php if (empty($ds_sach)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu sách phù hợp.</td></tr>
                        <?php else: foreach ($ds_sach as $sach):
                            $sach_id    = (int) $sach['id'];
                            $status     = (string) ($sach['trang_thai_hien_tai'] ?? 'Sẵn sàng');
                            $cover_url  = (string) ($sach['anh_bia_url'] ?? '');
                            $cats       = $sach['the_loai_list'] ?? [];
                            $badge      = match ($status) {
                                'Tạm hết'   => 'bg-warning text-dark',
                                'Sách hỏng' => 'bg-danger',
                                default     => 'bg-success',
                            };

                            $items_map[$sach_id] = $sach;
                            if ($form_mode === 'edit' && $form_id > 0 && $sach_id === $form_id) {
                                $reopen_item = $sach;
                            }
                        ?>
                            <tr>
                                <td class="text-center">
                                    <?php if ($cover_url !== ''): ?>
                                        <img src="<?= esc($cover_url) ?>" alt="<?= esc($sach['ten_sach']) ?>"
                                             class="rounded border" style="width: 42px; height: 58px; object-fit: cover;" loading="lazy">
                                    <?php else: ?>
                                        <div class="border rounded bg-body-tertiary d-inline-flex align-items-center justify-content-center text-muted"
                                             style="width: 42px; height: 58px;">
                                            <i class="bi bi-book"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($sach['ma_sach']) ?>
                                </td>
                                <td class="fw-semibold"><?= esc($sach['ten_sach']) ?></td>
                                <td><?= esc($sach['tac_gia']) ?></td>
                                <td>
                                    <?php if (!empty($cats)): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($cats as $cat):
                                                $is_cat_deleted = (int) ($cat['deleted_at'] ?? 0) === 1;
                                            ?>
                                                <span class="badge <?= $is_cat_deleted ? 'bg-secondary' : 'bg-info text-dark' ?>"
                                                      <?= $is_cat_deleted ? 'title="Thể loại đã bị xóa mềm"' : '' ?>>
                                                    <?= esc($cat['ten_the_loai']) ?><?= $is_cat_deleted ? ' (Đã xóa)' : '' ?>
                                                </span>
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
                                    <span class="badge <?= $badge ?>"><?= esc($status) ?></span>
                                </td>
                                <td class="text-center text-nowrap" style="width: 140px;">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $sach_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <?php if ($can_manage): ?>
                                            <button type="button" class="btn btn-sm btn-warning" title="Sửa"
                                                    data-action="edit" data-id="<?= $sach_id ?>">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm"
                                                    data-action="delete" data-id="<?= $sach_id ?>">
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

            <!-- PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="bookPaginationInfo">
                    Hiển thị <b><?= count($ds_sach) ?></b> / <b><?= $total_rows ?></b> quyển sách (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="bookPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')       $query_params['keyword']    = $keyword;
                        if ($the_loai !== '')      $query_params['the_loai']   = $the_loai;
                        if ($nxb !== '')           $query_params['nxb']        = $nxb;
                        if ($trang_thai !== '')    $query_params['trang_thai'] = $trang_thai;
                        if (($limit ?? 10) != 10)  $query_params['limit']      = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('books') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN XÓA MỀM LẦN CUỐI -->
<div class="modal fade" id="confirmSoftDeleteModal" tabindex="-1" aria-labelledby="confirmSoftDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmSoftDeleteLabel">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Xác nhận thu hồi sách
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn chuyển cuốn sách sau sang mục <strong>Đã thu hồi</strong> không?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã sách:</span> <strong id="modal_del_ma_sach">-</strong></div>
                    <div><span class="text-muted">Tên sách:</span> <strong id="modal_del_ten_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-success" id="modal_del_trang_thai">-</span>
                    </div>
                </div>
                <div class="form-text mt-2">
                    Dữ liệu sách vẫn được giữ trong mục Đã thu hồi và có thể khôi phục lại bất cứ lúc nào.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="btnConfirmFinalDelete">
                    <i class="bi bi-trash me-1"></i> Đồng ý thu hồi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN LƯU THAY ĐỔI -->
<div class="modal fade" id="confirmSaveEditModal" tabindex="-1" aria-labelledby="confirmSaveEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="confirmSaveEditLabel">
                    <i class="bi bi-save me-1"></i> Xác nhận lưu thay đổi
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn cập nhật thông tin cho cuốn sách sau?</p>
                <div class="border rounded bg-body-tertiary p-2 small mb-2">
                    <div><span class="text-muted">Mã sách:</span> <strong id="modal_save_ma_sach">-</strong></div>
                    <div><span class="text-muted">Tên sách:</span> <strong id="modal_save_ten_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái sau lưu:</span>
                        <span class="badge bg-success" id="modal_save_trang_thai">-</span>
                    </div>
                </div>
                <div class="small fw-semibold mb-1">Thay đổi ghi nhận:</div>
                <ul class="small mb-0 ps-3" id="modal_save_changes_list"></ul>
                <div class="small text-muted fst-italic d-none" id="modal_save_no_change">
                    Chưa phát hiện thay đổi nào so với dữ liệu hiện tại.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="btnConfirmFinalSave">
                    <i class="bi bi-check-lg me-1"></i> Đồng ý lưu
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
$booksConfig = [
    'nextCode'   => (string) $next_code,
    'filterUrl'  => base_url('books/filter'),
    'pageUrl'    => base_url('books'),
    'loginUrl'   => base_url('login'),
    'canManage'  => $can_manage,
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'formOld'    => $form_old,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.BOOKS_CONFIG = <?= json_encode($booksConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/books.js') ?>"></script>
<?= $this->endSection() ?>