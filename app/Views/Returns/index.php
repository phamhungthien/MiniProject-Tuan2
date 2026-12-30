<?php
/**
 * @var string $keyword
 * @var string $ngay_loc
 * @var int    $limit
 * @var array  $ds_phieu_tra
 * @var array  $ds_phieu_muon_all
 * @var array  $map_pm_books
 * @var int    $total_rows
 * @var int    $total_page
 * @var int    $page
 * @var string $next_code
 * @var string $today
 * @var int    $trashed_count
 */

$form_errors     = session()->getFlashdata('form_errors') ?? [];
$form_mode       = (string) (session()->getFlashdata('form_mode') ?? '');
$form_id         = (int) (session()->getFlashdata('form_id') ?? 0);
$raw_old         = session()->getFlashdata('form_old');
$form_old        = (is_array($raw_old) && !empty($raw_old)) ? $raw_old : null;
$trashed_count   = (int) ($trashed_count ?? 0);
$has_filters     = ($keyword !== '' || $ngay_loc !== '' || ($limit ?? 10) != 10);
$reopen_item     = null;
$items_map       = [];

$toast_success   = session()->getFlashdata('success');
$toast_error     = session()->getFlashdata('error');
$show_trash_link = (bool) session()->getFlashdata('show_trash_link');
$toast_msg       = $toast_error ?: $toast_success;
$toast_class     = $toast_error ? 'text-bg-danger' : 'text-bg-success';
?>

<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>
<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="mb-0">Quản lý phiếu trả</h3>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('returns/trash') ?>" class="btn btn-outline-danger">
                <i class="bi bi-trash3 me-1"></i> Đã thu hồi
                <span class="badge <?= $trashed_count > 0 ? 'bg-danger' : 'bg-secondary' ?> ms-1" id="trashedCountBadge">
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
                    <?php if ($show_trash_link): ?>
                        <a href="<?= base_url('returns/trash') ?>" class="btn btn-sm btn-outline-danger">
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

        <!-- TÌM KIẾM, LỌC NGÀY TRẢ & SỐ DÒNG / TRANG (AJAX) -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('returns') ?>" id="returnFilterForm" novalidate>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" name="keyword" id="filter_keyword" class="form-control"
                                       placeholder="Nhập mã, tên hoặc SĐT..." value="<?= esc($keyword) ?>"
                                       autocomplete="off">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i> Tìm
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <input type="date" name="ngay_tra" id="filter_ngay_tra" class="form-control"
                                   value="<?= esc($ngay_loc) ?>" title="Lọc theo ngày trả">
                        </div>

                        <div class="col-md-2">
                            <select name="limit" id="filter_limit" class="form-select" title="Số bản ghi mỗi trang">
                                <option value="10" <?= ($limit ?? 10) == 10 ? 'selected' : '' ?>>10 dòng / trang</option>
                                <option value="25" <?= ($limit ?? 10) == 25 ? 'selected' : '' ?>>25 dòng / trang</option>
                                <option value="50" <?= ($limit ?? 10) == 50 ? 'selected' : '' ?>>50 dòng / trang</option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex align-items-center gap-2">
                            <a href="<?= base_url('returns') ?>" class="btn btn-outline-danger flex-grow-1 <?= $has_filters ? '' : 'd-none' ?>" id="btnResetFilter" title="Đặt lại">
                                <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                            </a>
                            <span class="spinner-border spinner-border-sm text-primary d-none flex-shrink-0" id="filterSpinner" role="status" aria-hidden="true"></span>
                        </div>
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
                        <div class="col-md-2">
                            <label class="form-label fw-semibold" for="card_id_display">Mã phiếu trả</label>
                            <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="card_phieu_muon_id">
                                Phiếu mượn liên kết <span class="text-danger">*</span>
                            </label>
                            <select name="phieu_muon_id" id="card_phieu_muon_id" class="form-select editable-field">
                                <option value="">-- Chọn phiếu mượn cần trả --</option>
                                <?php foreach ($ds_phieu_muon_all as $pm):
                                    $pmNgayMuon  = !empty($pm['ngay_muon']) ? substr((string) $pm['ngay_muon'], 0, 10) : '';
                                    $pmHanTra    = !empty($pm['han_tra']) ? substr((string) $pm['han_tra'], 0, 10) : '';
                                    $pmHanTraGoc = !empty($pm['han_tra_goc']) ? substr((string) $pm['han_tra_goc'], 0, 10) : '';
                                    $pmPhatNgay  = max(0, (int) ($pm['phat_qua_han_ngay'] ?? 0));
                                    $pmDeleted   = (int) ($pm['deleted_at'] ?? 0);
                                    $pmHasRet    = (int) ($pm['has_return'] ?? 0);
                                    $pmCode      = trim((string) ($pm['ma_pm'] ?? ''));
                                    if ($pmCode === '') {
                                        $pmCode = sprintf('PM%03d', (int) $pm['id']);
                                    }
                                ?>
                                    <option value="<?= esc($pm['id']) ?>"
                                            data-ngay-muon="<?= esc($pmNgayMuon) ?>"
                                            data-han-tra="<?= esc($pmHanTra) ?>"
                                            data-han-tra-goc="<?= esc($pmHanTraGoc) ?>"
                                            data-phat-qua-han-ngay="<?= $pmPhatNgay ?>"
                                            data-trang-thai="<?= esc($pm['trang_thai']) ?>"
                                            data-deleted="<?= $pmDeleted ?>"
                                            data-has-return="<?= $pmHasRet ?>">
                                        <?= esc($pmCode) ?> - <?= esc($pm['ho_ten_nguoi_muon']) ?>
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
                            <th class="text-center" width="185">Tình trạng hạn</th>
                            <th class="text-center" width="140">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="returnTableBody">
                        <?php
                        $resolveDueMeta = static function (array $pt): array {
                            $hasHanTra      = ((int) ($pt['has_han_tra'] ?? 0) === 1);
                            $isLate         = ((int) ($pt['is_late'] ?? 0) === 1);
                            $ngayTra        = substr((string) ($pt['ngay_tra'] ?? ''), 0, 10);
                            $hanTra         = substr((string) ($pt['han_tra'] ?? ''), 0, 10);
                            $hanTraGoc      = substr((string) ($pt['han_tra_goc'] ?? ''), 0, 10);
                            $phatQuaHanNgay = max(0, (int) ($pt['phat_qua_han_ngay'] ?? 0));

                            $calcDiff = static function (string $from, string $to): int {
                                if ($from === '' || $to === '') {
                                    return 0;
                                }
                                $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $from);
                                $t = \DateTimeImmutable::createFromFormat('!Y-m-d', $to);
                                if (!$f || !$t || $f->format('Y-m-d') !== $from || $t->format('Y-m-d') !== $to) {
                                    return 0;
                                }
                                return (int) $f->diff($t)->format('%r%a');
                            };

                            if ($isLate || ($hanTra !== '' && $ngayTra !== '' && $ngayTra > $hanTra)) {
                                $days = $calcDiff($hanTra, $ngayTra);
                                return [
                                    'text' => $days > 0 ? "Trễ {$days} ngày" : 'Trả trễ hạn',
                                    'cls'  => 'bg-danger',
                                ];
                            }

                            if ($phatQuaHanNgay > 0) {
                                return [
                                    'text' => "Trễ {$phatQuaHanNgay} ngày (đã lập phạt)",
                                    'cls'  => 'bg-warning text-dark',
                                ];
                            }

                            if ($hanTraGoc !== '' && $ngayTra !== '' && $ngayTra > $hanTraGoc) {
                                $days = $calcDiff($hanTraGoc, $ngayTra);
                                if ($days > 0) {
                                    return [
                                        'text' => "Trễ {$days} ngày (đã gia hạn)",
                                        'cls'  => 'bg-warning text-dark',
                                    ];
                                }
                            }

                            if (!$hasHanTra) {
                                return ['text' => '-', 'cls' => 'bg-secondary'];
                            }

                            return ['text' => 'Đúng hạn', 'cls' => 'bg-success'];
                        };
                        ?>
                        <?php if (empty($ds_phieu_tra)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu phiếu trả phù hợp.</td></tr>
                        <?php else: foreach ($ds_phieu_tra as $pt):
                            $pt_id      = (int) $pt['id'];
                            $pm_deleted = ((int) ($pt['pm_deleted'] ?? 0) === 1);
                            $pt_code    = trim((string) ($pt['ma_phieu_tra'] ?? ''));
                            if ($pt_code === '') {
                                $pt_code = sprintf('PT%03d', $pt_id);
                            }
                            $pm_code    = trim((string) ($pt['ma_phieu_muon'] ?? ''));
                            if ($pm_code === '') {
                                $pm_code = sprintf('PM%03d', (int) $pt['phieu_muon_id']);
                            }
                            $due_meta   = $resolveDueMeta($pt);

                            $items_map[$pt_id] = $pt;
                            if ($form_mode === 'edit' && $form_id > 0 && $pt_id === $form_id) {
                                $reopen_item = $pt;
                            }
                        ?>
                            <tr>
                                <td class="text-center text-nowrap fw-semibold text-secondary"><?= esc($pt_code) ?></td>
                                <td class="text-center text-nowrap fw-semibold text-primary">
                                    <?= esc($pm_code) ?>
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
                                    <span class="badge <?= esc($due_meta['cls']) ?>"><?= esc($due_meta['text']) ?></span>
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
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small" id="returnPaginationInfo">
                    Hiển thị <b><?= count($ds_phieu_tra) ?></b> / <b><?= $total_rows ?></b> phiếu trả (Trang <?= $page ?>/<?= $total_page ?>)
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="returnPaginationNav">
                        <?php
                        $query_params = [];
                        if ($keyword !== '')      $query_params['keyword']  = $keyword;
                        if ($ngay_loc !== '')     $query_params['ngay_tra'] = $ngay_loc;
                        if (($limit ?? 10) != 10) $query_params['limit']    = $limit;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = max(1, $page - 1); ?>
                            <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>" data-page="<?= max(1, $page - 1) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_page; $i++): $query_params['page'] = $i; ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>" data-page="<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = min($total_page, $page + 1); ?>
                            <a class="page-link" href="<?= base_url('returns') . '?' . http_build_query($query_params) ?>" data-page="<?= min($total_page, $page + 1) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL XÁC NHẬN THÊM / CẬP NHẬT -->
<div class="modal fade" id="confirmSaveReturnModal" tabindex="-1" aria-labelledby="confirmSaveReturnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" id="confirmSaveReturnHeader">
                <h5 class="modal-title" id="confirmSaveReturnLabel">
                    <i class="bi bi-save me-1"></i> Xác nhận lưu phiếu trả
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" id="confirmSaveReturnIntro">Bạn có chắc chắn muốn lưu phiếu trả này?</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu trả:</span> <strong id="modal_save_ma_phieu_tra">-</strong></div>
                    <div><span class="text-muted">Phiếu mượn liên kết:</span> <strong id="modal_save_phieu_muon">-</strong></div>
                    <div><span class="text-muted">Ngày trả sách:</span> <strong id="modal_save_ngay_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_save_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Tình trạng hạn:</span>
                        <span class="badge bg-secondary" id="modal_save_tinh_trang_han">-</span>
                    </div>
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

<!-- MODAL XÁC NHẬN THU HỒI (XÓA MỀM) -->
<div class="modal fade" id="confirmDeleteReturnModal" tabindex="-1" aria-labelledby="confirmDeleteReturnLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="confirmDeleteReturnLabel">
                    <i class="bi bi-trash me-1"></i> Xác nhận thu hồi phiếu trả
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Phiếu trả sau sẽ được chuyển sang mục <b>Đã thu hồi</b> và có thể khôi phục lại:</p>
                <div class="border rounded bg-body-tertiary p-2 small">
                    <div><span class="text-muted">Mã phiếu trả:</span> <strong id="modal_del_ma_phieu_tra">-</strong></div>
                    <div><span class="text-muted">Phiếu mượn liên kết:</span> <strong id="modal_del_phieu_muon">-</strong></div>
                    <div><span class="text-muted">Người mượn:</span> <strong id="modal_del_ho_ten">-</strong></div>
                    <div><span class="text-muted">Ngày trả sách:</span> <strong id="modal_del_ngay_tra">-</strong></div>
                    <div><span class="text-muted">Số lượng sách:</span> <strong id="modal_del_so_sach">-</strong></div>
                    <div class="mt-1">
                        <span class="text-muted">Tình trạng hạn:</span>
                        <span class="badge bg-secondary" id="modal_del_tinh_trang_han">-</span>
                    </div>
                </div>
                <div class="form-text text-danger mt-2 fw-semibold" id="modal_del_impact"></div>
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

<!-- TOAST THÔNG BÁO -->
<?php if ($toast_msg): ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="flashToast" class="toast align-items-center <?= $toast_class ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <div><?= esc($toast_msg) ?></div>
                <?php if (!$toast_error && $show_trash_link): ?>
                    <a href="<?= base_url('returns/trash') ?>" class="btn btn-sm btn-light mt-2">
                        <i class="bi bi-trash3 me-1"></i> Xem danh sách đã thu hồi
                    </a>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
$returnsConfig = [
    'filterUrl'  => base_url('returns/filter'),
    'pageUrl'    => base_url('returns'),
    'loginUrl'   => base_url('login'),
    'today'      => (string) $today,
    'nextCode'   => (string) $next_code,
    'pmBooksMap' => (object) ($map_pm_books ?? []),
    'items'      => (object) $items_map,
    'formMode'   => $form_mode,
    'formId'     => $form_id,
    'formErrors' => (object) $form_errors,
    'formOld'    => $form_old,
    'reopenItem' => $reopen_item,
];
?>
<script>
    window.RETURNS_CONFIG = <?= json_encode($returnsConfig, $jsFlags) ?>;
</script>
<script src="<?= base_url('assets/js/returns.js') ?>"></script>
<?= $this->endSection() ?>