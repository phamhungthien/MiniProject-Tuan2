<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\CategoryModel;

class CategoryController extends BaseController
{
    public function index()
    {
        $model   = new CategoryModel();
        $keyword = trim((string) $this->request->getGet('keyword'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countCategories($keyword);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset        = ($page - 1) * $limit;
        $ds_the_loai   = $model->getCategoriesWithBookCount($keyword, $limit, $offset);
        $next_code     = $model->getNextCode();
        $trashed_count = $model->countTrashedCategories();

        return view('Categories/index', [
            'title'         => 'Quản lý thể loại sách',
            'ds_the_loai'   => $ds_the_loai,
            'keyword'       => $keyword,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'next_code'     => $next_code,
            'trashed_count' => $trashed_count,
        ]);
    }

    public function handle()
    {
        $model       = new CategoryModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        try {
            // 1. THÊM MỚI & 2. CHỈNH SỬA
            if ($action_type === 'add' || ($action_type === 'edit' && $id > 0)) {
                $existing = null;
                if ($action_type === 'edit') {
                    $existing = $model->where('deleted_at', 0)->find($id);
                    if (!$existing) {
                        return redirect()->back()->with('error', 'Không tìm thấy thể loại sách cần chỉnh sửa!');
                    }
                }

                $ten_the_loai = trim((string) ($postData['ten_the_loai'] ?? ''));
                $formErrors   = [];

                if ($ten_the_loai === '') {
                    $formErrors['ten_the_loai'] = 'Tên thể loại sách không được để trống.';
                } else {
                    $duplicate = $model->findDuplicateByName($ten_the_loai, ($action_type === 'edit') ? $id : 0);
                    if ($duplicate !== null) {
                        $formErrors['ten_the_loai'] = ((int) $duplicate['deleted_at'] === 1)
                            ? 'Thể loại "' . $duplicate['ten_the_loai'] . '" đang nằm trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                            : 'Tên thể loại "' . $duplicate['ten_the_loai'] . '" đã tồn tại.';
                    }
                }

                if (!empty($formErrors)) {
                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', [
                            'ten_the_loai' => (string) ($postData['ten_the_loai'] ?? ''),
                        ]);
                }

                if ($action_type === 'add') {
                    $ma_tl = $model->getNextCode();
                    if ($model->insert(['ma_tl' => $ma_tl, 'ten_the_loai' => $ten_the_loai, 'deleted_at' => 0]) === false) {
                        return redirect()->back()->with('error', 'Không thể thêm thể loại sách mới!');
                    }

                    return redirect()->to('/categories')->with('success', 'Thêm thể loại sách mới thành công (' . $ma_tl . ')!');
                }

                if ($model->update($id, ['ten_the_loai' => $ten_the_loai]) === false) {
                    return redirect()->back()->with('error', 'Không thể cập nhật thể loại sách!');
                }

                return redirect()->back()->with('success', 'Cập nhật thể loại sách thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $existing = $model->where('deleted_at', 0)->find($id);
                if (!$existing) {
                    return redirect()->back()->with('error', 'Thể loại sách không tồn tại hoặc đã bị xóa!');
                }

                $so_sach = $model->countActiveBooksByCategory($id);
                $code    = !empty($existing['ma_tl']) ? (string) $existing['ma_tl'] : sprintf('TL%03d', $id);

                if ($model->softDeleteCategory($id)) {
                    $msg = 'Đã thu hồi thể loại "' . $existing['ten_the_loai'] . '" (' . $code . ')!';
                    if ($so_sach > 0) {
                        $msg .= ' (' . $so_sach . ' đầu sách đang gắn vẫn được giữ nguyên).';
                    }

                    return redirect()->back()
                        ->with('success', $msg)
                        ->with('show_trash_link', true);
                }

                return redirect()->back()->with('error', 'Không thể thu hồi thể loại sách này!');
            }

            return redirect()->to('/categories');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }
    // API lọc & phân trang thể loại sách đang hoạt động (JSON)
    public function filter()
    {
        try {
            $model   = new CategoryModel();
            $keyword = trim((string) $this->request->getGet('keyword'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countCategories($keyword);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset      = ($page - 1) * $limit;
            $ds_the_loai = $model->getCategoriesWithBookCount($keyword, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_the_loai,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_the_loai),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách thể loại sách: ' . $e->getMessage(),
            ]);
        }
    }

    // API lọc & phân trang thể loại sách đã thu hồi (JSON)
    public function filterTrash()
    {
        try {
            $model   = new CategoryModel();
            $keyword = trim((string) $this->request->getGet('keyword'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countTrashedCategories($keyword);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset      = ($page - 1) * $limit;
            $ds_the_loai = $model->getTrashedCategoriesWithBookCount($keyword, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_the_loai,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_the_loai),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách thể loại sách đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }

    // DANH SÁCH THỂ LOẠI SÁCH ĐÃ THU HỒI
    public function trash()
    {
        $model   = new CategoryModel();
        $keyword = trim((string) $this->request->getGet('keyword'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedCategories($keyword);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset      = ($page - 1) * $limit;
        $ds_the_loai = $model->getTrashedCategoriesWithBookCount($keyword, $limit, $offset);

        return view('Categories/trash', [
            'title'       => 'Thể loại sách đã thu hồi',
            'ds_the_loai' => $ds_the_loai,
            'keyword'     => $keyword,
            'limit'       => $limit,
            'total_rows'  => $total_rows,
            'total_page'  => $total_page,
            'page'        => $page,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new CategoryModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword = trim((string) ($postData['return_keyword'] ?? ''));
        $limit   = (int) ($postData['return_limit'] ?? 10);
        $page    = max(1, (int) ($postData['return_page'] ?? 1));
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $queryParams = [];
        if ($keyword !== '') {
            $queryParams['keyword'] = $keyword;
        }
        if ($limit !== 10) {
            $queryParams['limit'] = $limit;
        }
        if ($page > 1) {
            $queryParams['page'] = $page;
        }
        $redirectUrl = base_url('categories/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy thể loại sách trong danh sách đã thu hồi!');
            }

            $code = !empty($existing['ma_tl']) ? (string) $existing['ma_tl'] : sprintf('TL%03d', $id);
            $name = (string) ($existing['ten_the_loai'] ?? '');

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0)
            if ($action_type === 'restore') {
                if (!empty($existing['ma_tl']) && $model->isCodeExists((string) $existing['ma_tl'], $id, 0)) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì mã "' . $existing['ma_tl'] . '" đang trùng với thể loại đang hoạt động!');
                }

                if ($model->findDuplicateByName($name, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì đã có thể loại đang hoạt động trùng tên "' . $name . '"!');
                }

                if ($model->restoreCategory($id)) {
                    return redirect()->to($redirectUrl)->with('success', 'Đã khôi phục thể loại "' . $name . '" (' . $code . ')!');
                }

                return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục thể loại sách này!');
            }

            // 2. XÓA HẲN (DELETE FROM the_loai_sach)
            $totalBooks = $model->countAllBooksByCategory($id);
            if ($totalBooks > 0) {
                $activeBooks = $model->countActiveBooksByCategory($id);
                return redirect()->to($redirectUrl)->with(
                    'error',
                    'Không thể xóa hẳn thể loại "' . $name . '" (' . $code . ') vì vẫn còn ' . $totalBooks . ' đầu sách đang gắn (' . $activeBooks . ' sách đang hoạt động).'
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

            if ($model->forceDeleteCategory($id)) {
                return redirect()->to($redirectUrl)->with('success', 'Đã xóa hẳn thể loại "' . $name . '" (' . $code . ') khỏi cơ sở dữ liệu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn thể loại sách này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì dữ liệu đang được bảng khác tham chiếu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không thành công: ' . $msg);
        }
    }
}