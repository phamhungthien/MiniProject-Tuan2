<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ReturnModel;
use DateTime;

class ReturnController extends BaseController
{
    private function parseFilterDate(string $dateStr): string
    {
        $dateStr = trim($dateStr);
        if ($dateStr === '') {
            return '';
        }

        $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
        return ($dt !== false && $dt->format('Y-m-d') === $dateStr) ? $dateStr : '';
    }

    private function formatReturnRow(array $pt, array $mapChiTietTra): array
    {
        $pt_id        = (int) $pt['id'];
        $pm_id        = (int) $pt['phieu_muon_id'];
        $han_tra_ymd  = !empty($pt['han_tra']) ? substr((string) $pt['han_tra'], 0, 10) : '';
        $ngay_tra_ymd = !empty($pt['ngay_tra']) ? substr((string) $pt['ngay_tra'], 0, 10) : '';
        $is_late      = ($han_tra_ymd !== '' && $ngay_tra_ymd !== '' && $ngay_tra_ymd > $han_tra_ymd);
        $pm_deleted   = (int) ($pt['pm_deleted_at'] ?? 0) === 1;

        $pt['ma_phieu_tra']  = sprintf('PT%03d', $pt_id);
        $pt['ma_phieu_muon'] = sprintf('PM%03d', $pm_id);
        $pt['has_han_tra']   = ($han_tra_ymd !== '') ? 1 : 0;
        $pt['is_late']       = $is_late ? 1 : 0;
        $pt['pm_deleted']    = $pm_deleted ? 1 : 0;
        $pt['chi_tiet']      = $mapChiTietTra[$pt_id] ?? [];

        return $pt;
    }

    private function getReturnFilterState(ReturnModel $model): array
    {
        $keyword  = trim((string) $this->request->getGet('keyword'));
        $ngay_loc = $this->parseFilterDate((string) $this->request->getGet('ngay_tra'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countReturns($keyword, $ngay_loc);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset           = ($page - 1) * $limit;
        $rawList          = $model->getReturns($keyword, $ngay_loc, $limit, $offset);
        $pt_ids           = array_column($rawList, 'id');
        $map_chi_tiet_tra = $model->getChiTietTraMap($pt_ids);
        $trashed_count    = $model->countTrashedReturns();

        $ds_phieu_tra = array_map(
            fn (array $pt): array => $this->formatReturnRow($pt, $map_chi_tiet_tra),
            $rawList
        );

        return [
            'ds_phieu_tra'  => $ds_phieu_tra,
            'keyword'       => $keyword,
            'ngay_loc'      => $ngay_loc,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'trashed_count' => $trashed_count,
        ];
    }

    private function formatTrashedReturnRow(
        array $pt,
        array $mapChiTietTra,
        array $mapActiveReturnPm
    ): array {
        $pt_id        = (int) $pt['id'];
        $pm_id        = (int) $pt['phieu_muon_id'];
        $pm_code      = sprintf('PM%03d', $pm_id);
        $pm_exists    = !empty($pt['pm_exists_id']);
        $pm_deleted   = $pm_exists && ((int) ($pt['pm_deleted_at'] ?? 0) === 1);
        $pm_status    = (string) ($pt['pm_trang_thai'] ?? '');
        $active_ret   = $mapActiveReturnPm[$pm_id] ?? null;
        $has_other_pt = !empty($active_ret);

        $han_tra_ymd  = !empty($pt['han_tra']) ? substr((string) $pt['han_tra'], 0, 10) : '';
        $ngay_tra_ymd = !empty($pt['ngay_tra']) ? substr((string) $pt['ngay_tra'], 0, 10) : '';
        $is_late      = ($han_tra_ymd !== '' && $ngay_tra_ymd !== '' && $ngay_tra_ymd > $han_tra_ymd);

        $details          = $mapChiTietTra[$pt_id] ?? [];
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

        $pt['ma_phieu_tra']     = sprintf('PT%03d', $pt_id);
        $pt['ma_phieu_muon']    = $pm_code;
        $pt['chi_tiet']         = $details;
        $pt['pm_exists']        = $pm_exists ? 1 : 0;
        $pt['pm_deleted']       = $pm_deleted ? 1 : 0;
        $pt['pm_badge_class']   = $pm_badge_class;
        $pt['pm_status_label']  = $pm_badge_text;
        $pt['has_han_tra']      = ($han_tra_ymd !== '') ? 1 : 0;
        $pt['is_late']          = $is_late ? 1 : 0;
        $pt['can_restore']      = $can_restore ? 1 : 0;
        $pt['restore_blockers'] = $restore_blockers;
        $pt['restore_warnings'] = $restore_warnings;
        $pt['restored_qty']     = $restored_qty;
        $pt['lost_damaged_qty'] = $lost_damaged_qty;

        return $pt;
    }

    private function getTrashFilterState(ReturnModel $model): array
    {
        $keyword  = trim((string) $this->request->getGet('keyword'));
        $ngay_loc = $this->parseFilterDate((string) $this->request->getGet('ngay_tra'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedReturns($keyword, $ngay_loc);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset               = ($page - 1) * $limit;
        $rawList              = $model->getTrashedReturns($keyword, $ngay_loc, $limit, $offset);
        $pt_ids               = array_column($rawList, 'id');
        $pm_ids               = array_column($rawList, 'phieu_muon_id');
        $map_chi_tiet_tra     = $model->getChiTietTraMap($pt_ids, true);
        $map_active_return_pm = $model->getActiveReturnInfoByBorrowMap($pm_ids);

        $ds_phieu_tra = array_map(
            fn (array $pt): array => $this->formatTrashedReturnRow($pt, $map_chi_tiet_tra, $map_active_return_pm),
            $rawList
        );

        return [
            'ds_phieu_tra' => $ds_phieu_tra,
            'keyword'      => $keyword,
            'ngay_loc'     => $ngay_loc,
            'limit'        => $limit,
            'total_rows'   => $total_rows,
            'total_page'   => $total_page,
            'page'         => $page,
        ];
    }

    public function index()
    {
        $model = new ReturnModel();
        $today = date('Y-m-d');
        $state = $this->getReturnFilterState($model);

        return view('Returns/index', array_merge($state, [
            'title'             => 'Quản lý phiếu trả',
            'ds_phieu_muon_all' => $model->getAllBorrows(),
            'map_pm_books'      => $model->getBorrowBooksMap(),
            'next_code'         => $model->getNextCode(),
            'today'             => $today,
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc danh sách phiếu trả không reload trang
    public function filter()
    {
        try {
            $model = new ReturnModel();
            $state = $this->getReturnFilterState($model);

            return $this->response->setJSON([
                'ok'            => true,
                'data'          => $state['ds_phieu_tra'],
                'trashed_count' => $state['trashed_count'],
                'pagination'    => [
                    'page'       => $state['page'],
                    'limit'      => $state['limit'],
                    'total_rows' => $state['total_rows'],
                    'total_page' => $state['total_page'],
                    'showing'    => count($state['ds_phieu_tra']),
                ],
                'filters'       => [
                    'keyword'  => $state['keyword'],
                    'ngay_tra' => $state['ngay_loc'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách phiếu trả: ' . $e->getMessage(),
            ]);
        }
    }

    public function handle()
    {
        $action_type = (string) $this->request->getPost('action_type');
        $id          = (int) $this->request->getPost('id');
        $postData    = $this->request->getPost();

        try {
            $model = new ReturnModel();
            $today = date('Y-m-d');

            // 1. THÊM MỚI
            if ($action_type === 'add') {
                $result = $model->saveReturn('add', 0, $postData, $today);
                if (!$result['ok']) {
                    return redirect()->back()
                        ->with('form_errors', $result['errors'])
                        ->with('form_mode', 'add')
                        ->with('form_id', 0)
                        ->with('form_old', $postData);
                }

                return redirect()->to('/returns')->with('success', 'Tạo phiếu trả sách thành công (' . $result['code'] . ')!');
            }

            // 2. CHỈNH SỬA
            if ($action_type === 'edit' && $id > 0) {
                $result = $model->saveReturn('edit', $id, $postData, $today);
                if (!$result['ok']) {
                    return redirect()->back()
                        ->with('form_errors', $result['errors'])
                        ->with('form_mode', 'edit')
                        ->with('form_id', $id)
                        ->with('form_old', $postData);
                }

                return redirect()->back()->with('success', 'Cập nhật phiếu trả thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $result = $model->softDeleteReturn($id, $today);
                $msg    = 'Đã thu hồi phiếu trả ' . $result['code'] . '!';

                if ($result['deducted_qty'] > 0) {
                    $msg .= ' (Đã trừ lại ' . $result['deducted_qty'] . ' quyển sách khỏi kho).';
                }
                if ($result['pm_status'] !== '') {
                    $msg .= ' Trạng thái ' . $result['pm_code'] . ' chuyển về "' . $result['pm_status'] . '".';
                }

                return redirect()->back()
                    ->with('success', $msg)
                    ->with('show_trash_link', true);
            }

            return redirect()->to('/returns');
        } catch (\Throwable $e) {
            if (in_array($action_type, ['add', 'edit'], true)) {
                return redirect()->back()
                    ->with('form_errors', ['general' => $e->getMessage()])
                    ->with('form_mode', $action_type)
                    ->with('form_id', $id)
                    ->with('form_old', $postData);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // DANH SÁCH PHIẾU TRẢ ĐÃ THU HỒI
    public function trash()
    {
        $model = new ReturnModel();
        $today = date('Y-m-d');
        $state = $this->getTrashFilterState($model);

        return view('Returns/trash', array_merge($state, [
            'title' => 'Phiếu trả đã thu hồi',
            'today' => $today,
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc phiếu trả đã thu hồi không reload trang
    public function filterTrash()
    {
        try {
            $model = new ReturnModel();
            $state = $this->getTrashFilterState($model);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $state['ds_phieu_tra'],
                'pagination' => [
                    'page'       => $state['page'],
                    'limit'      => $state['limit'],
                    'total_rows' => $state['total_rows'],
                    'total_page' => $state['total_page'],
                    'showing'    => count($state['ds_phieu_tra']),
                ],
                'filters'    => [
                    'keyword'  => $state['keyword'],
                    'ngay_tra' => $state['ngay_loc'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách phiếu trả đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new ReturnModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword  = trim((string) ($postData['return_keyword'] ?? ''));
        $ngay_loc = $this->parseFilterDate((string) ($postData['return_ngay_tra'] ?? ''));

        $limit = (int) ($postData['return_limit'] ?? 10);
        $page  = max(1, (int) ($postData['return_page'] ?? 1));
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $queryParams = [];
        if ($keyword !== '') {
            $queryParams['keyword'] = $keyword;
        }
        if ($ngay_loc !== '') {
            $queryParams['ngay_tra'] = $ngay_loc;
        }
        if ($limit !== 10) {
            $queryParams['limit'] = $limit;
        }
        if ($page > 1) {
            $queryParams['page'] = $page;
        }
        $redirectUrl = base_url('returns/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy phiếu trả trong danh sách đã thu hồi!');
            }

            $code = sprintf('PT%03d', $id);

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0, cộng lại kho & chuyển phiếu mượn về 'Đã trả')
            if ($action_type === 'restore') {
                $result = $model->restoreReturn($id);
                $msg    = 'Đã khôi phục phiếu trả ' . $result['code'] . '!';

                if ($result['restored_qty'] > 0) {
                    $msg .= ' (Đã cộng lại ' . $result['restored_qty'] . ' quyển sách vào kho).';
                }
                if ($result['lost_or_damaged_qty'] > 0) {
                    $msg .= ' (' . $result['lost_or_damaged_qty'] . ' quyển mất/hư hỏng nặng không cộng tồn kho).';
                }
                $msg .= ' Trạng thái ' . $result['pm_code'] . ' chuyển về "Đã trả".';

                if (!empty($result['warnings'])) {
                    $msg .= ' Lưu ý: ' . implode(', ', $result['warnings']) . '.';
                }

                return redirect()->to($redirectUrl)->with('success', $msg);
            }

            // 2. XÓA HẲN (DELETE chi_tiet_phieu_tra & DELETE phieu_tra — không thay đổi tồn kho / phiếu mượn)
            if (($postData['confirm_force'] ?? '') !== '1') {
                return redirect()->to($redirectUrl)
                    ->with('form_errors', [
                        'confirm_force' => 'Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.',
                    ])
                    ->with('form_mode', 'force_delete')
                    ->with('form_id', $id);
            }

            if ($model->forceDeleteReturn($id)) {
                return redirect()->to($redirectUrl)->with(
                    'success',
                    'Đã xóa hẳn phiếu trả ' . $code . ' và chi tiết sách trả khỏi cơ sở dữ liệu!'
                );
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn phiếu trả này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì phiếu trả đang được bảng khác tham chiếu!');
            }

            $redirect = redirect()->to($redirectUrl)->with('error', $msg);
            if ($action_type === 'restore' && $model->wasLastRestoreBlockedByDeletedBorrow()) {
                $redirect->with('show_borrow_trash_link', true);
            }

            return $redirect;
        }
    }
}