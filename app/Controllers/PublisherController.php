<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\PublisherModel;

class PublisherController extends BaseController
{
    public function index()
    {
        $model   = new PublisherModel();
        $keyword = trim((string) $this->request->getGet('keyword'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countPublishers($keyword);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset        = ($page - 1) * $limit;
        $ds_nxb        = $model->getPublishersWithBookCount($keyword, $limit, $offset);
        $next_code     = $model->getNextCode();
        $trashed_count = $model->countTrashedPublishers();

        return view('Publishers/index', [
            'title'         => 'Quản lý nhà xuất bản',
            'ds_nxb'        => $ds_nxb,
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
        $model       = new PublisherModel();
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
                        return redirect()->back()->with('error', 'Không tìm thấy nhà xuất bản cần chỉnh sửa!');
                    }
                }

                $ten_nxb       = trim((string) ($postData['ten_nxb'] ?? ''));
                $email         = mb_strtolower(trim((string) ($postData['email'] ?? '')), 'UTF-8');
                $so_dien_thoai = trim((string) ($postData['so_dien_thoai'] ?? ''));
                $dia_chi       = trim((string) ($postData['dia_chi'] ?? ''));

                $formErrors = [];
                $excludeId  = ($action_type === 'edit') ? $id : 0;

                if ($ten_nxb === '') {
                    $formErrors['ten_nxb'] = 'Tên nhà xuất bản không được để trống.';
                } else {
                    $dupName = $model->findDuplicateByName($ten_nxb, $excludeId);
                    if ($dupName !== null) {
                        $formErrors['ten_nxb'] = ((int) $dupName['deleted_at'] === 1)
                            ? 'Nhà xuất bản "' . $dupName['ten_nxb'] . '" đang nằm trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                            : 'Tên nhà xuất bản "' . $ten_nxb . '" đã tồn tại.';
                    }
                }

                if ($email !== '') {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $formErrors['email'] = 'Định dạng email không hợp lệ.';
                    } else {
                        $dupEmail = $model->findByEmail($email, $excludeId);
                        if ($dupEmail !== null) {
                            $formErrors['email'] = ((int) $dupEmail['deleted_at'] === 1)
                                ? 'Email này thuộc một NXB trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                                : 'Email này đã được sử dụng cho nhà xuất bản khác.';
                        }
                    }
                }

                if ($so_dien_thoai !== '') {
                    if (!preg_match('/^[0-9]{9,15}$/', $so_dien_thoai)) {
                        $formErrors['so_dien_thoai'] = 'Số điện thoại chỉ gồm chữ số (từ 9 đến 15 số).';
                    } else {
                        $dupPhone = $model->findByPhone($so_dien_thoai, $excludeId);
                        if ($dupPhone !== null) {
                            $formErrors['so_dien_thoai'] = ((int) $dupPhone['deleted_at'] === 1)
                                ? 'Số điện thoại này thuộc một NXB trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                                : 'Số điện thoại này đã được sử dụng cho nhà xuất bản khác.';
                        }
                    }
                }

                if (!empty($formErrors)) {
                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', [
                            'ten_nxb'       => (string) ($postData['ten_nxb'] ?? ''),
                            'email'         => (string) ($postData['email'] ?? ''),
                            'so_dien_thoai' => (string) ($postData['so_dien_thoai'] ?? ''),
                            'dia_chi'       => (string) ($postData['dia_chi'] ?? ''),
                        ]);
                }

                $data = [
                    'ten_nxb'       => $ten_nxb,
                    'email'         => ($email !== '') ? $email : null,
                    'so_dien_thoai' => ($so_dien_thoai !== '') ? $so_dien_thoai : null,
                    'dia_chi'       => $dia_chi,
                ];

                if ($action_type === 'add') {
                    $data['ma_nxb']     = $model->getNextCode();
                    $data['deleted_at'] = 0;

                    if ($model->insert($data) === false) {
                        return redirect()->back()->with('error', 'Không thể thêm nhà xuất bản mới!');
                    }

                    return redirect()->to('/publishers')->with('success', 'Thêm nhà xuất bản mới thành công (' . $data['ma_nxb'] . ')!');
                }

                if ($model->update($id, $data) === false) {
                    return redirect()->back()->with('error', 'Không thể cập nhật nhà xuất bản!');
                }

                return redirect()->back()->with('success', 'Cập nhật nhà xuất bản thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $existing = $model->where('deleted_at', 0)->find($id);
                if (!$existing) {
                    return redirect()->back()->with('error', 'Nhà xuất bản không tồn tại hoặc đã bị xóa!');
                }

                $so_sach = $model->countActiveBooksByPublisher($id);
                $code    = !empty($existing['ma_nxb']) ? $existing['ma_nxb'] : sprintf('NXB%03d', $id);

                if ($model->softDeletePublisher($id)) {
                    $msg = 'Đã thu hồi nhà xuất bản "' . $existing['ten_nxb'] . '" (' . $code . ')!';
                    if ($so_sach > 0) {
                        $msg .= ' (' . $so_sach . ' đầu sách thuộc NXB này vẫn được giữ nguyên).';
                    }

                    return redirect()->back()
                        ->with('success', $msg)
                        ->with('show_trash_link', true);
                }

                return redirect()->back()->with('error', 'Không thể thu hồi nhà xuất bản này!');
            }

            return redirect()->to('/publishers');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }

    public function filter()
    {
        try {
            $model   = new PublisherModel();
            $keyword = trim((string) $this->request->getGet('keyword'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countPublishers($keyword);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset = ($page - 1) * $limit;
            $ds_nxb = $model->getPublishersWithBookCount($keyword, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_nxb,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_nxb),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách nhà xuất bản: ' . $e->getMessage(),
            ]);
        }
    }

    // API lọc & phân trang nhà xuất bản đã thu hồi (JSON)
    public function filterTrash()
    {
        try {
            $model   = new PublisherModel();
            $keyword = trim((string) $this->request->getGet('keyword'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countTrashedPublishers($keyword);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset = ($page - 1) * $limit;
            $ds_nxb = $model->getTrashedPublishersWithBookCount($keyword, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_nxb,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_nxb),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách nhà xuất bản đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }

    // DANH SÁCH NHÀ XUẤT BẢN ĐÃ THU HỒI
    public function trash()
    {
        $model   = new PublisherModel();
        $keyword = trim((string) $this->request->getGet('keyword'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedPublishers($keyword);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset = ($page - 1) * $limit;
        $ds_nxb = $model->getTrashedPublishersWithBookCount($keyword, $limit, $offset);

        return view('Publishers/trash', [
            'title'      => 'Nhà xuất bản đã thu hồi',
            'ds_nxb'     => $ds_nxb,
            'keyword'    => $keyword,
            'limit'      => $limit,
            'total_rows' => $total_rows,
            'total_page' => $total_page,
            'page'       => $page,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new PublisherModel();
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
        $redirectUrl = base_url('publishers/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy nhà xuất bản trong danh sách đã thu hồi!');
            }

            $code = !empty($existing['ma_nxb']) ? (string) $existing['ma_nxb'] : sprintf('NXB%03d', $id);
            $name = (string) ($existing['ten_nxb'] ?? '');

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0)
            if ($action_type === 'restore') {
                if (!empty($existing['ma_nxb']) && $model->isCodeExists((string) $existing['ma_nxb'], $id, 0)) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì mã "' . $existing['ma_nxb'] . '" đang trùng với NXB đang hoạt động!');
                }

                if ($model->findDuplicateByName($name, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì đã có NXB đang hoạt động trùng tên "' . $name . '"!');
                }

                $email = (string) ($existing['email'] ?? '');
                if ($email !== '' && $model->findByEmail($email, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì email "' . $email . '" đang được NXB khác sử dụng!');
                }

                $phone = (string) ($existing['so_dien_thoai'] ?? '');
                if ($phone !== '' && $model->findByPhone($phone, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì số điện thoại "' . $phone . '" đang được NXB khác sử dụng!');
                }

                if ($model->restorePublisher($id)) {
                    return redirect()->to($redirectUrl)->with('success', 'Đã khôi phục nhà xuất bản "' . $name . '" (' . $code . ')!');
                }

                return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục nhà xuất bản này!');
            }

            // 2. XÓA HẲN (DELETE FROM nxb)
            $totalBooks = $model->countAllBooksByPublisher($id);
            if ($totalBooks > 0) {
                $activeBooks = $model->countActiveBooksByPublisher($id);
                return redirect()->to($redirectUrl)->with(
                    'error',
                    'Không thể xóa hẳn nhà xuất bản "' . $name . '" (' . $code . ') vì vẫn còn ' . $totalBooks . ' đầu sách liên kết (' . $activeBooks . ' sách đang hoạt động).'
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

            if ($model->forceDeletePublisher($id)) {
                return redirect()->to($redirectUrl)->with('success', 'Đã xóa hẳn nhà xuất bản "' . $name . '" (' . $code . ') khỏi cơ sở dữ liệu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn nhà xuất bản này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì dữ liệu đang được bảng khác tham chiếu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không thành công: ' . $msg);
        }
    }
}