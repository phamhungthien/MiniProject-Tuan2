<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BorrowModel;

class BorrowController extends BaseController
{
    public function index()
    {
        $model      = new BorrowModel();
        $today      = date('Y-m-d');
        $defaultDue = date('Y-m-d', strtotime('+14 days'));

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
        $ds_phieu_muon    = $model->getBorrows($keyword, $trang_thai, $today, $limit, $offset);
        $pm_ids           = array_column($ds_phieu_muon, 'id');
        $map_chi_tiet     = $model->getChiTietMap($pm_ids);
        $map_phieu_tra    = $model->getReturnCountMap($pm_ids);
        $map_min_ngay_tra = $model->getMinReturnDateMap($pm_ids);
        $trashed_count    = $model->countTrashedBorrows('', '', $today);

        return view('Borrow-book/index', [
            'title'            => 'Quản lý phiếu mượn',
            'ds_phieu_muon'    => $ds_phieu_muon,
            'map_chi_tiet'     => $map_chi_tiet,
            'map_phieu_tra'    => $map_phieu_tra,
            'map_min_ngay_tra' => $map_min_ngay_tra,
            'ds_users'         => $model->getAllUsers(),
            'ds_sach'          => $model->getAllBooks(),
            'keyword'          => $keyword,
            'trang_thai'       => $trang_thai,
            'limit'            => $limit,
            'total_rows'       => $total_rows,
            'total_page'       => $total_page,
            'page'             => $page,
            'next_code'        => $model->getNextCode(),
            'today'            => $today,
            'default_due'      => $defaultDue,
            'trashed_count'    => $trashed_count,
        ]);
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
        $model      = new BorrowModel();
        $today      = date('Y-m-d');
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
        $ds_phieu_muon     = $model->getTrashedBorrows($keyword, $trang_thai, $today, $limit, $offset);
        $pm_ids            = array_column($ds_phieu_muon, 'id');
        $map_chi_tiet      = $model->getChiTietMap($pm_ids, true);
        $map_return_counts = $model->getAllReturnCountsMap($pm_ids);

        return view('Borrow-book/trash', [
            'title'             => 'Phiếu mượn đã thu hồi',
            'ds_phieu_muon'     => $ds_phieu_muon,
            'map_chi_tiet'      => $map_chi_tiet,
            'map_return_counts' => $map_return_counts,
            'keyword'           => $keyword,
            'trang_thai'        => $trang_thai,
            'limit'             => $limit,
            'total_rows'        => $total_rows,
            'total_page'        => $total_page,
            'page'              => $page,
            'today'             => $today,
        ]);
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