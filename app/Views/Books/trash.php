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
$has_filters = ($keyword !== '' || $is_filtering || ($limit ?? 10) != 10);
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

        <!-- TÌM KIẾM & BỘ LỌC (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('books/trash') ?>" id="trashFilterForm">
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

                            <a href="<?= base_url('books/trash') ?>" class="btn btn-outline-danger <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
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
                                        <label class="btn btn-sm <?= (int) ($tl['deleted_at'] ?? 0) === 1 ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                                               for="tl_<?= esc($tl['id']) ?>">
                                            <?= esc($tl['ten_the_loai']) ?><?= (int) ($tl['deleted_at'] ?? 0) === 1 ? ' (Đã thu hồi)' : '' ?>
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

        <!-- CARD XEM CHI TIẾT / XÁC NHẬN KHÔI PHỤC / XÓA HẲN -->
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
                    <strong>Cảnh báo xóa hẳn:</strong> Bản ghi sách, các liên kết thể loại gắn kèm và tệp ảnh bìa (nếu có) sẽ bị xóa vĩnh viễn và <b>không thể khôi phục</b>!
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <!-- Cột ảnh bìa -->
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

                    <!-- Cột thông tin chính -->
                    <div class="col-md-9 col-lg-10">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" for="card_id_display">Mã sách</label>
                                <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                            </div>

                            <div class="col-md-5">
                                <label class="form-label fw-semibold" for="card_ten_sach">Tên sách</label>
                                <input type="text" class="form-control" id="card_ten_sach" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="card_tac_gia">Tác giả</label>
                                <input type="text" class="form-control" id="card_tac_gia" disabled>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="card_nxb">Nhà xuất bản</label>
                                <input type="text" class="form-control" id="card_nxb" disabled>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold" for="card_so_luong">Số lượng</label>
                                <input type="text" class="form-control" id="card_so_luong" disabled>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                                <input type="text" class="form-control" id="card_trang_thai" disabled>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold" for="card_borrow_info">Lịch sử mượn/trả</label>
                                <input type="text" class="form-control" id="card_borrow_info" disabled>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold d-block mb-1">Thể loại gắn kèm</label>
                                <div class="border rounded p-2 bg-body-tertiary d-flex flex-wrap gap-1" id="card_the_loai_list"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('books/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" id="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_the_loai" id="return_the_loai" value="<?= esc($the_loai) ?>">
                    <input type="hidden" name="return_nxb" id="return_nxb" value="<?= esc($nxb) ?>">
                    <input type="hidden" name="return_trang_thai" id="return_trang_thai" value="<?= esc($trang_thai) ?>">
                    <input type="hidden" name="return_limit" id="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" id="return_page" value="<?= (int) $page ?>">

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
                            <th class="text-center" width="70">Ảnh</th>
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
                    <tbody id="trashTableBody">
                        <?php if (empty($ds_sach)): ?>
                            <tr><td colspan="10" class="text-center py-4 text-muted">Không có cuốn sách nào đã thu hồi.</td></tr>
                        <?php else: foreach ($ds_sach as $sach):
                            $sach_id = (int) $sach['id'];
                            $trang_thai_hien_tai = (string) ($sach['trang_thai_hien_tai'] ?? 'Sẵn sàng');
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
                                <td class="text-center text-nowrap fw-semibold text-secondary">
                                    <?= esc($sach['ma_sach'] ?? sprintf('Sach%03d', $sach_id)) ?>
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

            <!-- PHÂN TRANG -->
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="trashPaginationInfo">
                    Hiển thị <b><?= count($ds_sach) ?></b> / <b><?= $total_rows ?></b> quyển sách đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="trashPaginationNav">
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
                            <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('books/trash') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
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
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục sách
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Bạn có chắc chắn muốn khôi phục cuốn sách sau về danh sách đang hoạt động?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã sách:</span> <strong id="modal_restore_ma_sach">-</strong></div>
                    <div><span class="text-muted">Tên sách:</span> <strong id="modal_restore_ten_sach">-</strong></div>
                    <div><span class="text-muted">Tác giả:</span> <strong id="modal_restore_tac_gia">-</strong></div>
                    <div><span class="text-muted">Nhà xuất bản:</span> <strong id="modal_restore_nxb">-</strong></div>
                    <div><span class="text-muted">Số lượng:</span> <strong id="modal_restore_so_luong">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-success" id="modal_restore_trang_thai">-</span>
                    </div>
                </div>
                <div class="form-text text-warning-emphasis mt-2 d-none" id="modal_restore_relation_note"></div>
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
                <p class="mb-2 text-danger fw-semibold">Thao tác này không thể hoàn tác! Bản ghi sách, liên kết thể loại và ảnh bìa sẽ bị xóa vĩnh viễn:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã sách:</span> <strong id="modal_force_ma_sach">-</strong></div>
                    <div><span class="text-muted">Tên sách:</span> <strong id="modal_force_ten_sach">-</strong></div>
                    <div><span class="text-muted">Tác giả:</span> <strong id="modal_force_tac_gia">-</strong></div>
                    <div><span class="text-muted">Nhà xuất bản:</span> <strong id="modal_force_nxb">-</strong></div>
                    <div><span class="text-muted">Số lượng:</span> <strong id="modal_force_so_luong">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="badge bg-success" id="modal_force_trang_thai">-</span>
                    </div>
                    <div class="mt-1">
                        <span class="text-muted">Lịch sử mượn:</span>
                        <span class="badge bg-secondary" id="modal_force_borrow_info">0 phiếu mượn</span>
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
    'filterUrl'  => base_url('books/trash/filter'),
    'pageUrl'    => base_url('books/trash'),
    'loginUrl'   => base_url('login'),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.BOOKS_TRASH_CONFIG = <?= json_encode($trashConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/books-trash.js') ?>"></script>
<?= $this->endSection() ?>