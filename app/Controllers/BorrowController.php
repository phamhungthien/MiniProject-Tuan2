<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BorrowModel;

class BorrowController extends BaseController
{
    private function formatBorrowRow(
        array $pm,
        array $mapChiTiet,
        array $mapPhieuTra,
        array $mapMinNgayTra,
        string $today
    ): array {
        $pm_id         = (int) $pm['id'];
        $han_tra_ymd   = !empty($pm['han_tra']) ? substr((string) $pm['han_tra'], 0, 10) : '';
        $trang_thai_ht = ($pm['trang_thai'] === 'Đang mượn' && $han_tra_ymd !== '' && $han_tra_ymd < $today)
            ? 'Quá hạn'
            : $pm['trang_thai'];

        $pm['ma_phieu']            = sprintf('PM%03d', $pm_id);
        $pm['trang_thai_hien_tai'] = $trang_thai_ht;
        $pm['chi_tiet']            = $mapChiTiet[$pm_id] ?? [];
        $pm['so_phieu_tra']        = (int) ($mapPhieuTra[$pm_id] ?? 0);
        $pm['min_ngay_tra']        = (string) ($mapMinNgayTra[$pm_id] ?? '');

        return $pm;
    }

    private function getBorrowFilterState(BorrowModel $model, string $today): array
    {
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countBorrows($keyword, $trang_thai, $today);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset           = ($page - 1) * $limit;
        $rawList          = $model->getBorrows($keyword, $trang_thai, $today, $limit, $offset);
        $pm_ids           = array_column($rawList, 'id');
        $map_chi_tiet     = $model->getChiTietMap($pm_ids);
        $map_phieu_tra    = $model->getReturnCountMap($pm_ids);
        $map_min_ngay_tra = $model->getMinReturnDateMap($pm_ids);
        $trashed_count    = $model->countTrashedBorrows('', '', $today);

        $ds_phieu_muon = array_map(
            fn (array $pm): array => $this->formatBorrowRow($pm, $map_chi_tiet, $map_phieu_tra, $map_min_ngay_tra, $today),
            $rawList
        );

        return [
            'ds_phieu_muon' => $ds_phieu_muon,
            'keyword'       => $keyword,
            'trang_thai'    => $trang_thai,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'trashed_count' => $trashed_count,
        ];
    }

    private function formatTrashedBorrowRow(
        array $pm,
        array $mapChiTiet,
        array $mapReturnCounts,
        string $today
    ): array {
        $pm_id         = (int) $pm['id'];
        $han_tra_ymd   = !empty($pm['han_tra']) ? substr((string) $pm['han_tra'], 0, 10) : '';
        $trang_thai_ht = ($pm['trang_thai'] === 'Đang mượn' && $han_tra_ymd !== '' && $han_tra_ymd < $today)
            ? 'Quá hạn'
            : $pm['trang_thai'];

        $details       = $mapChiTiet[$pm_id] ?? [];
        $ret_info      = $mapReturnCounts[$pm_id] ?? ['total' => 0, 'active' => 0, 'trash' => 0];
        $total_ret     = (int) $ret_info['total'];
        $active_ret    = (int) $ret_info['active'];
        $trash_ret     = (int) $ret_info['trash'];
        $can_delete    = ($total_ret === 0);
        $should_deduct = ($pm['trang_thai'] !== 'Đã trả' && $active_ret === 0);

        $user_exists = !empty($pm['user_exists_id']);
        $user_trash  = $user_exists && ((int) ($pm['user_deleted'] ?? 0) === 1);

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

        $pm['ma_phieu']                 = sprintf('PM%03d', $pm_id);
        $pm['trang_thai_hien_tai']      = $trang_thai_ht;
        $pm['chi_tiet']                 = $details;
        $pm['return_total']             = $total_ret;
        $pm['return_active']            = $active_ret;
        $pm['return_trash']             = $trash_ret;
        $pm['can_delete']               = $can_delete ? 1 : 0;
        $pm['should_deduct_stock']      = $should_deduct ? 1 : 0;
        $pm['user_exists']              = $user_exists ? 1 : 0;
        $pm['user_trash']               = $user_trash ? 1 : 0;
        $pm['can_restore']              = $can_restore ? 1 : 0;
        $pm['has_deleted_book_blocker'] = $has_deleted_book_blocker ? 1 : 0;
        $pm['restore_blockers']         = $restore_blockers;
        $pm['restore_warnings']         = $restore_warnings;

        return $pm;
    }

    private function getTrashFilterState(BorrowModel $model, string $today): array
    {
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedBorrows($keyword, $trang_thai, $today);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset            = ($page - 1) * $limit;
        $rawList           = $model->getTrashedBorrows($keyword, $trang_thai, $today, $limit, $offset);
        $pm_ids            = array_column($rawList, 'id');
        $map_chi_tiet      = $model->getChiTietMap($pm_ids, true);
        $map_return_counts = $model->getAllReturnCountsMap($pm_ids);

        $ds_phieu_muon = array_map(
            fn (array $pm): array => $this->formatTrashedBorrowRow($pm, $map_chi_tiet, $map_return_counts, $today),
            $rawList
        );

        return [
            'ds_phieu_muon' => $ds_phieu_muon,
            'keyword'       => $keyword,
            'trang_thai'    => $trang_thai,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
        ];
    }

    public function index()
    {
        $model      = new BorrowModel();
        $today      = date('Y-m-d');
        $defaultDue = date('Y-m-d', strtotime('+14 days'));
        $state      = $this->getBorrowFilterState($model, $today);

        return view('Borrow-book/index', array_merge($state, [
            'title'       => 'Quản lý phiếu mượn',
            'ds_users'    => $model->getAllUsers(),
            'ds_sach'     => $model->getAllBooks(),
            'next_code'   => $model->getNextCode(),
            'today'       => $today,
            'default_due' => $defaultDue,
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc danh sách phiếu mượn không reload trang
    public function filter()
    {
        try {
            $model = new BorrowModel();
            $today = date('Y-m-d');
            $state = $this->getBorrowFilterState($model, $today);

            return $this->response->setJSON([
                'ok'            => true,
                'data'          => $state['ds_phieu_muon'],
                'trashed_count' => $state['trashed_count'],
                'pagination'    => [
                    'page'       => $state['page'],
                    'limit'      => $state['limit'],
                    'total_rows' => $state['total_rows'],
                    'total_page' => $state['total_page'],
                    'showing'    => count($state['ds_phieu_muon']),
                ],
                'filters'       => [
                    'keyword'    => $state['keyword'],
                    'trang_thai' => $state['trang_thai'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách phiếu mượn: ' . $e->getMessage(),
            ]);
        }
    }

    public function handle()
    {
        $model       = new BorrowModel();
        $today       = date('Y-m-d');
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        try {
            // 1. THÊM MỚI
            if ($action_type === 'add') {
                $code = $model->saveBorrow('add', 0, $postData, $today);
                return redirect()->to('/borrows')->with('success', 'Tạo phiếu mượn mới thành công (' . $code . ')!');
            }

            // 2. CHỈNH SỬA
            if ($action_type === 'edit' && $id > 0) {
                $code = $model->saveBorrow('edit', $id, $postData, $today);
                return redirect()->back()->with('success', 'Cập nhật phiếu mượn ' . $code . ' thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $result = $model->softDeleteBorrow($id);
                $msg    = 'Đã thu hồi phiếu mượn ' . $result['code'] . '!';

                if ($result['refunded_qty'] > 0) {
                    $msg .= ' (Đã hoàn lại ' . $result['refunded_qty'] . ' quyển sách về kho).';
                } elseif ($result['has_return'] > 0) {
                    $msg .= ' (Phiếu trả liên kết vẫn được giữ nguyên, không cộng trùng tồn kho).';
                } else {
                    $msg .= ' (Phiếu đã trả trước đó nên không thay đổi tồn kho).';
                }

                return redirect()->back()
                    ->with('success', $msg)
                    ->with('show_trash_link', true);
            }

            return redirect()->to('/borrows');
        } catch (\Throwable $e) {
            $formErrors = $model->getFormErrors();
            if (!empty($formErrors) && in_array($action_type, ['add', 'edit'], true)) {
                return redirect()->back()
                    ->with('form_errors', $formErrors)
                    ->with('form_mode', $action_type)
                    ->with('form_id', $id)
                    ->with('form_old', $postData);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // DANH SÁCH PHIẾU MƯỢN ĐÃ THU HỒI
    public function trash()
    {
        $model = new BorrowModel();
        $today = date('Y-m-d');
        $state = $this->getTrashFilterState($model, $today);

        return view('Borrow-book/trash', array_merge($state, [
            'title' => 'Phiếu mượn đã thu hồi',
            'today' => $today,
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc phiếu mượn đã thu hồi không reload trang
    public function filterTrash()
    {
        try {
            $model = new BorrowModel();
            $today = date('Y-m-d');
            $state = $this->getTrashFilterState($model, $today);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $state['ds_phieu_muon'],
                'pagination' => [
                    'page'       => $state['page'],
                    'limit'      => $state['limit'],
                    'total_rows' => $state['total_rows'],
                    'total_page' => $state['total_page'],
                    'showing'    => count($state['ds_phieu_muon']),
                ],
                'filters'    => [
                    'keyword'    => $state['keyword'],
                    'trang_thai' => $state['trang_thai'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách phiếu mượn đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new BorrowModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword    = trim((string) ($postData['return_keyword'] ?? ''));
        $trang_thai = trim((string) ($postData['return_trang_thai'] ?? ''));
        $limit      = (int) ($postData['return_limit'] ?? 10);
        $page       = max(1, (int) ($postData['return_page'] ?? 1));
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $queryParams = [];
        if ($keyword !== '') {
            $queryParams['keyword'] = $keyword;
        }
        if ($trang_thai !== '') {
            $queryParams['trang_thai'] = $trang_thai;
        }
        if ($limit !== 10) {
            $queryParams['limit'] = $limit;
        }
        if ($page > 1) {
            $queryParams['page'] = $page;
        }
        $redirectUrl = base_url('borrows/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy phiếu mượn trong danh sách đã thu hồi!');
            }

            $code = sprintf('PM%03d', $id);

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0, trừ lại kho nếu chưa trả và không có phiếu trả hoạt động)
            if ($action_type === 'restore') {
                $result = $model->restoreBorrow($id);
                $msg    = 'Đã khôi phục phiếu mượn ' . $result['code'] . '!';

                if ($result['deducted_qty'] > 0) {
                    $msg .= ' (Đã trừ lại ' . $result['deducted_qty'] . ' quyển sách khỏi kho).';
                } elseif ($result['has_return'] > 0) {
                    $msg .= ' (Phiếu có phiếu trả liên kết nên không thay đổi tồn kho).';
                } else {
                    $msg .= ' (Phiếu đã trả trước đó nên không thay đổi tồn kho).';
                }

                if (!empty($result['warnings'])) {
                    $msg .= ' Lưu ý: phiếu gắn với ' . implode(' và ', $result['warnings']) . '.';
                }

                return redirect()->to($redirectUrl)->with('success', $msg);
            }

            // 2. XÓA HẲN (DELETE chi_tiet_phieu_muon & DELETE phieu_muon — không thay đổi tồn kho)
            $returnCounts = $model->countAllReturnsByBorrow($id);
            if ($returnCounts['total'] > 0) {
                $parts = [];
                if ($returnCounts['active'] > 0) {
                    $parts[] = $returnCounts['active'] . ' đang hoạt động';
                }
                if ($returnCounts['trash'] > 0) {
                    $parts[] = $returnCounts['trash'] . ' đã thu hồi';
                }
                $detail = !empty($parts) ? ' (' . implode(', ', $parts) . ')' : '';

                return redirect()->to($redirectUrl)->with(
                    'error',
                    'Không thể xóa hẳn phiếu mượn ' . $code . ' vì còn ' . $returnCounts['total'] . ' phiếu trả liên kết' . $detail . '.'
                );
            }

            if (($postData['confirm_force'] ?? '') !== '1') {
                return redirect()->to($redirectUrl)
                    ->with('form_errors', [
                        'confirm_force' => 'Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.',
                    ])
                    ->with('form_mode', 'force_delete')
                    ->with('form_id', $id);
            }

            if ($model->forceDeleteBorrow($id)) {
                return redirect()->to($redirectUrl)->with(
                    'success',
                    'Đã xóa hẳn phiếu mượn ' . $code . ' và chi tiết sách mượn khỏi cơ sở dữ liệu!'
                );
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn phiếu mượn này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì phiếu mượn đang được bảng khác tham chiếu!');
            }

            $redirect = redirect()->to($redirectUrl)->with('error', $msg);
            if ($action_type === 'restore' && $model->wasLastRestoreBlockedByDeletedBook()) {
                $redirect->with('show_book_trash_link', true);
            }

            return $redirect;
        }
    }
}