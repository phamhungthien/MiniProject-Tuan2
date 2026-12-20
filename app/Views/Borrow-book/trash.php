<?php
/**
 * @var string $keyword
 * @var string $trang_thai
 * @var int    $limit
 * @var array  $ds_phieu_muon
 * @var array  $map_chi_tiet
 * @var array  $map_return_counts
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
            <h3 class="mb-0">Phiếu mượn đã thu hồi</h3>
            <small class="text-muted">Khôi phục về danh sách chính hoặc xóa hẳn khỏi cơ sở dữ liệu</small>
        </div>
        <a href="<?= base_url('borrows') ?>" class="btn btn-outline-secondary">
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
                    <?php if (session()->getFlashdata('show_book_trash_link')): ?>
                        <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-book me-1"></i> Mở Sách đã thu hồi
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

        <!-- TÌM KIẾM, LỌC TRẠNG THÁI & SỐ DÒNG / TRANG -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= base_url('borrows/trash') ?>">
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
                                <a href="<?= base_url('borrows/trash') ?>" class="btn btn-outline-danger w-100" title="Đặt lại">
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
                <h5 class="mb-0" id="cardTitle">Thông tin phiếu mượn đã thu hồi</h5>
                <button type="button" class="btn-close btn-close-white ms-auto" data-action="close"></button>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-none mb-3" id="restoreInfoBox">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    <strong>Xác nhận khôi phục:</strong> Phiếu mượn sẽ quay lại danh sách <b>Quản lý phiếu mượn</b> đang hoạt động.
                    <div class="mt-1 small text-dark" id="restoreStockNote"></div>
                    <div class="mt-1 small text-dark d-none" id="restoreWarningNote"></div>
                </div>

                <div class="alert alert-warning d-none mb-3" id="restoreBlockedBox">
                    <div id="restoreBlockedText"></div>
                    <a href="<?= base_url('books/trash') ?>" class="btn btn-sm btn-outline-dark mt-2 d-none" id="btnGoBookTrash">
                        <i class="bi bi-book me-1"></i> Mở Sách đã thu hồi
                    </a>
                </div>

                <div class="alert alert-danger d-none mb-3" id="forceWarningBox">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Cảnh báo xóa hẳn:</strong> Phiếu mượn và toàn bộ chi tiết sách mượn sẽ bị xóa vĩnh viễn khỏi cơ sở dữ liệu và <b>không thể khôi phục</b>! Tồn kho sách sẽ <b>không thay đổi</b> (do phiếu chưa trả đã hoàn kho khi thu hồi, hoặc phiếu đã trả trước đó).
                </div>

                <div class="alert alert-warning d-none mb-3" id="forceBlockedBox"></div>

                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_id_display">Mã phiếu</label>
                        <input type="text" class="form-control fw-semibold" id="card_id_display" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_nhan_vien">Nhân viên lập phiếu</label>
                        <input type="text" class="form-control" id="card_nhan_vien" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_ngay_muon">Ngày mượn</label>
                        <input type="text" class="form-control" id="card_ngay_muon" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_han_tra">Hạn trả</label>
                        <input type="text" class="form-control" id="card_han_tra" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_ho_ten">Họ tên người mượn</label>
                        <input type="text" class="form-control" id="card_ho_ten" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_sdt">Số điện thoại</label>
                        <input type="text" class="form-control" id="card_sdt" disabled>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="card_email">Email</label>
                        <input type="text" class="form-control" id="card_email" disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold" for="card_trang_thai">Trạng thái</label>
                        <input type="text" class="form-control" id="card_trang_thai" disabled>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="card_return_info">Phiếu trả liên kết</label>
                        <input type="text" class="form-control" id="card_return_info" disabled>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label fw-semibold mb-2">
                            <i class="bi bi-journal-bookmark me-1"></i> Danh sách sách mượn
                        </label>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tên sách</th>
                                        <th class="text-center" width="210">Tình trạng sách hiện tại</th>
                                        <th class="text-center" width="130">SL mượn</th>
                                    </tr>
                                </thead>
                                <tbody id="card_book_detail_body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= base_url('borrows/trash/handle') ?>" id="trashActionForm" novalidate class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" id="card_action_type" value="view">
                    <input type="hidden" name="id" id="card_id" value="">
                    <input type="hidden" name="return_keyword" value="<?= esc($keyword) ?>">
                    <input type="hidden" name="return_trang_thai" value="<?= esc($trang_thai) ?>">
                    <input type="hidden" name="return_limit" value="<?= (int) $limit ?>">
                    <input type="hidden" name="return_page" value="<?= (int) $page ?>">

                    <div class="mb-3 d-none" id="confirmForceWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="confirm_force" value="1" id="card_confirm_force">
                            <label class="form-check-label fw-semibold text-danger" for="card_confirm_force">
                                Tôi xác nhận muốn xóa hẳn phiếu mượn này và hiểu thao tác không thể hoàn tác.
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

        <!-- BẢNG DANH SÁCH PHIẾU MƯỢN ĐÃ THU HỒI -->
        <div class="card shadow-sm" id="trashTableCard" style="transition: all 0.25s ease;">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="95">Mã phiếu</th>
                            <th>Người mượn</th>
                            <th class="text-center" width="115">SĐT</th>
                            <th>Nhân viên lập</th>
                            <th class="text-center" width="105">Ngày mượn</th>
                            <th class="text-center" width="105">Hạn trả</th>
                            <th class="text-center" width="95">Số sách</th>
                            <th class="text-center" width="110">Trạng thái</th>
                            <th class="text-center" width="155">Phiếu trả liên kết</th>
                            <th class="text-center" width="235">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ds_phieu_muon)): ?>
                            <tr><td colspan="10" class="text-center py-4 text-muted">Không có phiếu mượn nào đã thu hồi.</td></tr>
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

                            $details       = $map_chi_tiet[$pm_id] ?? [];
                            $ret_info      = $map_return_counts[$pm_id] ?? ['total' => 0, 'active' => 0, 'trash' => 0];
                            $total_ret     = (int) $ret_info['total'];
                            $active_ret    = (int) $ret_info['active'];
                            $trash_ret     = (int) $ret_info['trash'];
                            $can_delete    = ($total_ret === 0);
                            $should_deduct = ($pm['trang_thai'] !== 'Đã trả' && $active_ret === 0);

                            $user_exists = !empty($pm['user_exists_id']);
                            $user_trash  = $user_exists && ((int) ($pm['user_deleted'] ?? 0) === 1);

                            if ($total_ret === 0) {
                                $ret_badge_class = 'bg-secondary';
                                $ret_badge_text  = '0 phiếu trả';
                            } elseif ($active_ret > 0) {
                                $ret_badge_class = 'bg-danger';
                                $ret_badge_text  = $active_ret . ' hoạt động / ' . $total_ret . ' tổng';
                            } else {
                                $ret_badge_class = 'bg-warning text-dark';
                                $ret_badge_text  = $trash_ret . ' phiếu trả đã thu hồi';
                            }

                            $restore_blockers         = [];
                            $restore_warnings         = [];
                            $has_deleted_book_blocker = false;

                            if ($user_exists && $user_trash) {
                                $restore_warnings[] = 'nhân viên lập phiếu đang ở trạng thái đã thu hồi';
                            } elseif (!$user_exists) {
                                $restore_warnings[] = 'nhân viên lập phiếu không còn tồn tại';
                            }

                            $needed_by_book = [];
                            foreach ($details as $ct) {
                                $s_id = (int) ($ct['sach_id'] ?? 0);
                                $qty  = (int) ($ct['so_luong'] ?? 0);
                                if ($s_id > 0 && $qty > 0) {
                                    $needed_by_book[$s_id] = [
                                        'qty'      => ($needed_by_book[$s_id]['qty'] ?? 0) + $qty,
                                        'ten_sach' => (string) ($ct['ten_sach'] ?? ('Sách #' . $s_id)),
                                        'exists'   => !empty($ct['sach_exists_id']),
                                        'deleted'  => ((int) ($ct['sach_deleted_at'] ?? 0) === 1),
                                        'status'   => (string) ($ct['sach_trang_thai'] ?? ''),
                                        'ton_kho'  => (int) ($ct['sach_ton_kho'] ?? 0),
                                    ];
                                }
                            }

                            if ($should_deduct) {
                                foreach ($needed_by_book as $s_id => $b_info) {
                                    if (!$b_info['exists']) {
                                        $restore_blockers[] = 'đầu sách #' . $s_id . ' không còn tồn tại';
                                        continue;
                                    }
                                    if ($b_info['deleted']) {
                                        $has_deleted_book_blocker = true;
                                        $restore_blockers[]       = 'sách "' . $b_info['ten_sach'] . '" đang ở trạng thái đã thu hồi';
                                    }
                                    if ($b_info['status'] === 'Sách hỏng') {
                                        $restore_blockers[] = 'sách "' . $b_info['ten_sach'] . '" đang báo hỏng';
                                    }
                                    if ($b_info['ton_kho'] < $b_info['qty']) {
                                        $restore_blockers[] = 'sách "' . $b_info['ten_sach'] . '" chỉ còn ' . $b_info['ton_kho'] . '/' . $b_info['qty'] . ' quyển khả dụng';
                                    }
                                }
                            } else {
                                $deleted_book_names = [];
                                foreach ($needed_by_book as $s_id => $b_info) {
                                    if (!$b_info['exists']) {
                                        $deleted_book_names[] = 'Sách #' . $s_id . ' (không tồn tại)';
                                    } elseif ($b_info['deleted']) {
                                        $deleted_book_names[] = $b_info['ten_sach'];
                                    }
                                }
                                if (!empty($deleted_book_names)) {
                                    $restore_warnings[] = 'sách đã thu hồi/không tồn tại (' . implode(', ', $deleted_book_names) . ')';
                                }
                            }

                            $can_restore = empty($restore_blockers);

                            $pm['trang_thai_hien_tai']      = $trang_thai_ht;
                            $pm['chi_tiet']                 = $details;
                            $pm['return_total']             = $total_ret;
                            $pm['return_active']            = $active_ret;
                            $pm['return_trash']             = $trash_ret;
                            $pm['should_deduct_stock']      = $should_deduct ? 1 : 0;
                            $pm['user_exists']              = $user_exists ? 1 : 0;
                            $pm['user_trash']               = $user_trash ? 1 : 0;
                            $pm['can_restore']              = $can_restore ? 1 : 0;
                            $pm['has_deleted_book_blocker'] = $has_deleted_book_blocker ? 1 : 0;
                            $pm['restore_blockers']         = $restore_blockers;
                            $pm['restore_warnings']         = $restore_warnings;

                            $items_map[$pm_id] = $pm;
                            if ($form_mode === 'force_delete' && $form_id > 0 && $pm_id === $form_id) {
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
                                <td>
                                    <?php if ($user_exists): ?>
                                        <?= esc($pm['ten_nhan_vien']) ?>
                                        <?php if ($user_trash): ?>
                                            <span class="text-muted small">(Đã thu hồi)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Không rõ</span>
                                    <?php endif; ?>
                                </td>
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
                                <td class="text-center">
                                    <span class="badge <?= $ret_badge_class ?>"><?= esc($ret_badge_text) ?></span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết"
                                                data-action="view" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_restore ? 'btn-success' : 'btn-outline-success' ?>"
                                                title="<?= esc($can_restore ? 'Khôi phục' : 'Không thể khôi phục: ' . implode('; ', $restore_blockers)) ?>"
                                                data-action="restore" data-id="<?= $pm_id ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm <?= $can_delete ? 'btn-danger' : 'btn-outline-danger' ?>"
                                                title="<?= esc($can_delete ? 'Xóa hẳn' : 'Không thể xóa hẳn vì còn ' . $total_ret . ' phiếu trả liên kết') ?>"
                                                data-action="force_delete" data-id="<?= $pm_id ?>">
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
                    Hiển thị <b><?= count($ds_phieu_muon) ?></b> / <b><?= $total_rows ?></b> phiếu mượn đã thu hồi (Trang <?= $page ?>/<?= $total_page ?>)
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
                            <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php for ($i = 1; $i <= $total_page; $i++):
                            $query_params['page'] = $i;
                        ?>
                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= ($page >= $total_page) ? 'disabled' : '' ?>">
                            <?php $query_params['page'] = $page + 1; ?>
                            <a class="page-link" href="<?= base_url('borrows/trash') . '?' . http_build_query($query_params) ?>">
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
            td.colSpan = 3;
            td.className = 'text-center text-muted fst-italic py-2';
            td.textContent = 'Không có chi tiết sách mượn.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        details.forEach((ct) => {
            const tr        = document.createElement('tr');
            const exists    = Boolean(ct.sach_exists_id);
            const isDeleted = parseInt(ct.sach_deleted_at ?? 0, 10) === 1;
            const status    = String(ct.sach_trang_thai || '');
            const stock     = parseInt(ct.sach_ton_kho ?? 0, 10);

            const tdName     = document.createElement('td');
            tdName.className = 'fw-semibold';
            tdName.textContent = exists ? String(ct.ten_sach || '') : ('Sách #' + String(ct.sach_id || ''));

            const tdStatus     = document.createElement('td');
            tdStatus.className = 'text-center';
            const badge        = document.createElement('span');

            if (!exists) {
                badge.className   = 'badge bg-danger';
                badge.textContent = 'Không tồn tại';
            } else if (isDeleted) {
                badge.className   = 'badge bg-secondary';
                badge.textContent = 'Đã thu hồi (Kho: ' + stock + ')';
            } else if (status === 'Sách hỏng') {
                badge.className   = 'badge bg-danger';
                badge.textContent = 'Sách hỏng (Kho: ' + stock + ')';
            } else if (stock <= 0) {
                badge.className   = 'badge bg-warning text-dark';
                badge.textContent = 'Tạm hết (Kho: 0)';
            } else {
                badge.className   = 'badge bg-success';
                badge.textContent = 'Sẵn sàng (Kho: ' + stock + ')';
            }
            tdStatus.appendChild(badge);

            const tdQty       = document.createElement('td');
            tdQty.className   = 'text-center fw-semibold';
            tdQty.textContent = String(parseInt(ct.so_luong ?? 0, 10)) + ' quyển';

            tr.appendChild(tdName);
            tr.appendChild(tdStatus);
            tr.appendChild(tdQty);
            tbody.appendChild(tr);
        });
    }

    function openTrashCard(mode, item) {
        const card                = byId('trashActionCard');
        const header              = byId('cardHeader');
        const title               = byId('cardTitle');
        const actionType          = byId('card_action_type');
        const cardId              = byId('card_id');
        const restoreInfoBox      = byId('restoreInfoBox');
        const restoreStockNote    = byId('restoreStockNote');
        const restoreWarningNote  = byId('restoreWarningNote');
        const restoreBlockedBox   = byId('restoreBlockedBox');
        const restoreBlockedText  = byId('restoreBlockedText');
        const btnGoBookTrash      = byId('btnGoBookTrash');
        const forceWarningBox     = byId('forceWarningBox');
        const forceBlockedBox     = byId('forceBlockedBox');
        const confirmWrap         = byId('confirmForceWrap');
        const confirmCb           = byId('card_confirm_force');
        const btnRestore          = byId('btnRestoreCard');
        const btnForceDelete      = byId('btnForceDeleteCard');

        if (!card || !header || !title || !actionType || !cardId || !item) return;

        const retTotal        = parseInt(item.return_total ?? 0, 10);
        const retActive       = parseInt(item.return_active ?? 0, 10);
        const retTrash        = parseInt(item.return_trash ?? 0, 10);
        const totalQty        = parseInt(item.tong_so_sach ?? 0, 10);
        const shouldDeduct    = parseInt(item.should_deduct_stock ?? 0, 10) === 1;
        const canRestore      = parseInt(item.can_restore ?? 0, 10) === 1;
        const hasDelBookBlock = parseInt(item.has_deleted_book_blocker ?? 0, 10) === 1;
        const blockers        = Array.isArray(item.restore_blockers) ? item.restore_blockers : [];
        const warnings        = Array.isArray(item.restore_warnings) ? item.restore_warnings : [];
        const canDelete       = (retTotal === 0);

        clearForceError();
        if (confirmCb)          confirmCb.checked = false;
        if (restoreInfoBox)     restoreInfoBox.classList.add('d-none');
        if (restoreWarningNote) { restoreWarningNote.textContent = ''; restoreWarningNote.classList.add('d-none'); }
        if (restoreBlockedBox)  restoreBlockedBox.classList.add('d-none');
        if (restoreBlockedText) restoreBlockedText.textContent = '';
        if (btnGoBookTrash)     btnGoBookTrash.classList.add('d-none');
        if (forceWarningBox)    forceWarningBox.classList.add('d-none');
        if (forceBlockedBox)    { forceBlockedBox.textContent = ''; forceBlockedBox.classList.add('d-none'); }
        if (confirmWrap)        confirmWrap.classList.add('d-none');
        if (btnRestore)         btnRestore.classList.add('d-none');
        if (btnForceDelete)     btnForceDelete.classList.add('d-none');

        let empLabel = 'Không rõ';
        if (parseInt(item.user_exists ?? 0, 10) === 1) {
            empLabel = String(item.ten_nhan_vien || ('NV' + String(item.user_id).padStart(3, '0')));
            if (parseInt(item.user_trash ?? 0, 10) === 1) empLabel += ' (Đã thu hồi)';
        }

        let retLabel = '0 phiếu trả';
        if (retTotal > 0) {
            if (retActive > 0) {
                retLabel = retActive + ' đang hoạt động / ' + retTotal + ' tổng';
            } else {
                retLabel = retTrash + ' phiếu trả đã thu hồi';
            }
        }

        cardId.value                    = String(item.id);
        byId('card_id_display').value   = 'PM' + String(item.id).padStart(3, '0');
        byId('card_nhan_vien').value    = empLabel;
        byId('card_ngay_muon').value    = formatDateVN(item.ngay_muon);
        byId('card_han_tra').value      = formatDateVN(item.han_tra);
        byId('card_ho_ten').value       = item.ho_ten_nguoi_muon || '';
        byId('card_sdt').value          = item.so_dien_thoai_nguoi_muon || '-';
        byId('card_email').value        = item.email_nguoi_muon || '-';
        byId('card_trang_thai').value   = item.trang_thai_hien_tai || item.trang_thai || '';
        byId('card_return_info').value  = retLabel;
        renderBookDetails(byId('card_book_detail_body'), item.chi_tiet || []);

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu mượn';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (canRestore) {
                if (restoreStockNote) {
                    if (shouldDeduct) {
                        restoreStockNote.textContent = 'Phiếu này chưa trả sách: khi khôi phục, hệ thống sẽ kiểm tra và trừ lại ' + totalQty + ' quyển sách khỏi kho.';
                    } else if (retActive > 0) {
                        restoreStockNote.textContent = 'Phiếu này đã có ' + retActive + ' phiếu trả đang hoạt động nên tồn kho sẽ giữ nguyên.';
                    } else {
                        restoreStockNote.textContent = 'Phiếu này đã ở trạng thái Đã trả nên tồn kho sẽ giữ nguyên.';
                    }
                }
                if (restoreWarningNote && warnings.length > 0) {
                    restoreWarningNote.textContent = 'Lưu ý: phiếu hiện gắn với ' + warnings.join(' và ') + '.';
                    restoreWarningNote.classList.remove('d-none');
                }
                if (restoreInfoBox) restoreInfoBox.classList.remove('d-none');
                if (btnRestore)     btnRestore.classList.remove('d-none');
            } else if (restoreBlockedBox && restoreBlockedText) {
                restoreBlockedText.textContent =
                    'Không thể khôi phục phiếu mượn này vì: ' + blockers.join('; ') + '.';
                if (hasDelBookBlock && btnGoBookTrash) {
                    btnGoBookTrash.classList.remove('d-none');
                }
                restoreBlockedBox.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn phiếu mượn';
            card.className   = 'card border-danger mb-4 shadow';
            header.className = 'card-header bg-danger text-white d-flex align-items-center';

            if (canDelete) {
                if (forceWarningBox) forceWarningBox.classList.remove('d-none');
                if (confirmWrap)     confirmWrap.classList.remove('d-none');
                if (btnForceDelete)  btnForceDelete.classList.remove('d-none');
            } else if (forceBlockedBox) {
                forceBlockedBox.textContent =
                    'Không thể xóa hẳn phiếu mượn này vì còn ' + retTotal +
                    ' phiếu trả liên kết (' + retActive + ' đang hoạt động, ' + retTrash + ' đã thu hồi). ' +
                    'Hãy giữ lại ở trạng thái đã thu hồi để bảo toàn lịch sử trả sách.';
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