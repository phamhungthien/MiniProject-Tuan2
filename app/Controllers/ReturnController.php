<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ReturnModel;
use DateTime;

class ReturnController extends BaseController
{
    public function index()
    {
        $model    = new ReturnModel();
        $today    = date('Y-m-d');
        $keyword  = trim((string) $this->request->getGet('keyword'));
        $ngay_loc = trim((string) $this->request->getGet('ngay_tra'));

        if ($ngay_loc !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $ngay_loc);
            if ($dt === false || $dt->format('Y-m-d') !== $ngay_loc) {
                $ngay_loc = '';
            }
        }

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
        $ds_phieu_tra     = $model->getReturns($keyword, $ngay_loc, $limit, $offset);
        $pt_ids           = array_column($ds_phieu_tra, 'id');
        $map_chi_tiet_tra = $model->getChiTietTraMap($pt_ids);
        $trashed_count    = $model->countTrashedReturns();

        return view('Returns/index', [
            'title'             => 'Quản lý phiếu trả',
            'ds_phieu_tra'      => $ds_phieu_tra,
            'map_chi_tiet_tra'  => $map_chi_tiet_tra,
            'ds_phieu_muon_all' => $model->getAllBorrows(),
            'map_pm_books'      => $model->getBorrowBooksMap(),
            'keyword'           => $keyword,
            'ngay_loc'          => $ngay_loc,
            'limit'             => $limit,
            'total_rows'        => $total_rows,
            'total_page'        => $total_page,
            'page'              => $page,
            'next_code'         => $model->getNextCode(),
            'today'             => $today,
            'trashed_count'     => $trashed_count,
        ]);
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
        $model    = new ReturnModel();
        $today    = date('Y-m-d');
        $keyword  = trim((string) $this->request->getGet('keyword'));
        $ngay_loc = trim((string) $this->request->getGet('ngay_tra'));

        if ($ngay_loc !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $ngay_loc);
            if ($dt === false || $dt->format('Y-m-d') !== $ngay_loc) {
                $ngay_loc = '';
            }
        }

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

        $offset                = ($page - 1) * $limit;
        $ds_phieu_tra          = $model->getTrashedReturns($keyword, $ngay_loc, $limit, $offset);
        $pt_ids                = array_column($ds_phieu_tra, 'id');
        $pm_ids                = array_column($ds_phieu_tra, 'phieu_muon_id');
        $map_chi_tiet_tra      = $model->getChiTietTraMap($pt_ids, true);
        $map_active_return_pm  = $model->getActiveReturnInfoByBorrowMap($pm_ids);

        return view('Returns/trash', [
            'title'                => 'Phiếu trả đã thu hồi',
            'ds_phieu_tra'         => $ds_phieu_tra,
            'map_chi_tiet_tra'     => $map_chi_tiet_tra,
            'map_active_return_pm' => $map_active_return_pm,
            'keyword'              => $keyword,
            'ngay_loc'             => $ngay_loc,
            'limit'                => $limit,
            'total_rows'           => $total_rows,
            'total_page'           => $total_page,
            'page'                 => $page,
            'today'                => $today,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new ReturnModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword  = trim((string) ($postData['return_keyword'] ?? ''));
        $ngay_loc = trim((string) ($postData['return_ngay_tra'] ?? ''));
        if ($ngay_loc !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $ngay_loc);
            if ($dt === false || $dt->format('Y-m-d') !== $ngay_loc) {
                $ngay_loc = '';
            }
        }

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