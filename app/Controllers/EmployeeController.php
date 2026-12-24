<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;

class EmployeeController extends BaseController
{
    public function index()
    {
        $model   = new EmployeeModel();
        $keyword = trim((string) $this->request->getGet('keyword'));
        $vai_tro = trim((string) $this->request->getGet('vai_tro'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countEmployee($keyword, $vai_tro);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset        = ($page - 1) * $limit;
        $ds_users      = $model->getEmployee($keyword, $vai_tro, $limit, $offset);
        $next_code     = $model->getNextCode('nv');
        $next_sa_code  = $model->getNextCode('super_admin');
        $trashed_count = $model->countTrashedEmployees();

        return view('Users/index', [
            'title'         => 'Quản lý thông tin nhân viên',
            'ds_users'      => $ds_users,
            'keyword'       => $keyword,
            'vai_tro'       => $vai_tro,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'next_code'     => $next_code,
            'next_sa_code'  => $next_sa_code,
            'trashed_count' => $trashed_count,
        ]);
    }

    public function handle()
    {
        $model       = new EmployeeModel();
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
                        return redirect()->back()->with('error', 'Không tìm thấy hồ sơ nhân viên cần chỉnh sửa!');
                    }
                }

                $data = [
                    'ho_ten'        => trim((string) ($postData['ho_ten'] ?? '')),
                    'email'         => mb_strtolower(trim((string) ($postData['email'] ?? '')), 'UTF-8'),
                    'so_dien_thoai' => trim((string) ($postData['so_dien_thoai'] ?? '')),
                    'vai_tro'       => trim((string) ($postData['vai_tro'] ?? '')),
                ];

                $formErrors = [];
                $excludeId  = ($action_type === 'edit') ? $id : 0;

                if ($data['ho_ten'] === '') {
                    $formErrors['ho_ten'] = 'Họ và tên nhân viên không được để trống.';
                }

                if ($data['email'] === '') {
                    $formErrors['email'] = 'Email của nhân viên không được để trống.';
                } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    $formErrors['email'] = 'Định dạng email không hợp lệ.';
                } else {
                    $dupEmail = $model->findByEmail($data['email'], $excludeId);
                    if ($dupEmail) {
                        $formErrors['email'] = ((int) $dupEmail['deleted_at'] === 1)
                            ? 'Email này thuộc một nhân viên trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                            : 'Email này đã được sử dụng cho nhân viên khác.';
                    }
                }

                if ($data['so_dien_thoai'] === '') {
                    $formErrors['so_dien_thoai'] = 'Số điện thoại của nhân viên không được để trống.';
                } elseif (!preg_match('/^[0-9]{9,10}$/', $data['so_dien_thoai'])) {
                    $formErrors['so_dien_thoai'] = 'Số điện thoại chỉ gồm chữ số (từ 9 đến 10 số).';
                } else {
                    $dupPhone = $model->findByPhone($data['so_dien_thoai'], $excludeId);
                    if ($dupPhone) {
                        $formErrors['so_dien_thoai'] = ((int) $dupPhone['deleted_at'] === 1)
                            ? 'Số điện thoại này thuộc một nhân viên trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                            : 'Số điện thoại này đã được sử dụng cho nhân viên khác.';
                    }
                }

                if (!in_array($data['vai_tro'], ['nv', 'qtv', 'super_admin'], true)) {
                    $formErrors['vai_tro'] = 'Vai trò người dùng không hợp lệ.';
                }

                if (!empty($formErrors)) {
                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', $postData);
                }

                if ($action_type === 'add') {
                    $data['ma_nv']      = $model->getNextCode($data['vai_tro']);
                    $data['deleted_at'] = 0;

                    if ($model->insert($data) === false) {
                        return redirect()->back()->with('error', 'Không thể thêm nhân viên mới!');
                    }

                    return redirect()->to('/employees')->with('success', 'Thêm nhân viên mới thành công (' . $data['ma_nv'] . ')!');
                }

                // Đồng bộ tiền tố mã SA/NV nếu đổi vai trò sang hoặc từ super_admin
                $numPart       = preg_replace('/^[A-Za-z]+/', '', (string) $existing['ma_nv']) ?: str_pad((string) $id, 3, '0', STR_PAD_LEFT);
                $newPrefix     = ($data['vai_tro'] === 'super_admin') ? 'SA' : 'NV';
                $candidateCode = $newPrefix . $numPart;

                if ($candidateCode !== $existing['ma_nv']) {
                    $data['ma_nv'] = $model->isCodeExists($candidateCode, $id)
                        ? $model->getNextCode($data['vai_tro'])
                        : $candidateCode;
                }

                if ($model->update($id, $data) === false) {
                    return redirect()->back()->with('error', 'Không thể cập nhật thông tin nhân viên!');
                }

                return redirect()->back()->with('success', 'Cập nhật thông tin nhân viên thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1, đồng bộ tài khoản liên kết)
            if ($action_type === 'delete' && $id > 0) {
                $existing = $model->where('deleted_at', 0)->find($id);
                if (!$existing) {
                    return redirect()->back()->with('error', 'Hồ sơ nhân viên không tồn tại hoặc đã bị xóa!');
                }

                if(($existing['vai_tro'] ?? '') === 'super_admin'){
                    return redirect()->back()->with('error', 'Super admin chỉ được xem và sửa không được xóa mềm');
                }

                $currentUserId = (int) (session()->get('user_id') ?? 0);
                if ($currentUserId > 0 && $currentUserId === $id) {
                    return redirect()->back()->with('error', 'Không thể xóa tài khoản đang đăng nhập!');
                }

                $trashedAccounts = 0;
                if ($model->softDeleteEmployee($id, $trashedAccounts)) {
                    $msg = 'Đã thu hồi hồ sơ nhân viên "' . $existing['ho_ten'] . '" (' . $existing['ma_nv'] . ')!';
                    if ($trashedAccounts > 0) {
                        $msg .= ' (' . $trashedAccounts . ' tài khoản liên kết cũng đã được thu hồi).';
                    }

                    return redirect()->back()
                        ->with('success', $msg)
                        ->with('show_trash_link', true);
                }

                return redirect()->back()->with('error', 'Không thể thu hồi nhân viên này!');
            }

            return redirect()->to('/employees');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }
    // API lọc & phân trang nhân viên đang hoạt động (JSON)
    public function filter()
    {
        try {
            $model   = new EmployeeModel();
            $keyword = trim((string) $this->request->getGet('keyword'));
            $vai_tro = trim((string) $this->request->getGet('vai_tro'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countEmployee($keyword, $vai_tro);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset   = ($page - 1) * $limit;
            $ds_users = $model->getEmployee($keyword, $vai_tro, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_users,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_users),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách nhân viên: ' . $e->getMessage(),
            ]);
        }
    }

    // API lọc & phân trang nhân viên đã thu hồi (JSON)
    public function filterTrash()
    {
        try {
            $model   = new EmployeeModel();
            $keyword = trim((string) $this->request->getGet('keyword'));
            $vai_tro = trim((string) $this->request->getGet('vai_tro'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countTrashedEmployees($keyword, $vai_tro);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset   = ($page - 1) * $limit;
            $ds_users = $model->getTrashedEmployees($keyword, $vai_tro, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_users,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_users),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách nhân viên đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }

    // DANH SÁCH NHÂN VIÊN ĐÃ THU HỒI
    public function trash()
    {
        $model   = new EmployeeModel();
        $keyword = trim((string) $this->request->getGet('keyword'));
        $vai_tro = trim((string) $this->request->getGet('vai_tro'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedEmployees($keyword, $vai_tro);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset   = ($page - 1) * $limit;
        $ds_users = $model->getTrashedEmployees($keyword, $vai_tro, $limit, $offset);

        return view('Users/trash', [
            'title'      => 'Nhân viên đã thu hồi',
            'ds_users'   => $ds_users,
            'keyword'    => $keyword,
            'vai_tro'    => $vai_tro,
            'limit'      => $limit,
            'total_rows' => $total_rows,
            'total_page' => $total_page,
            'page'       => $page,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new EmployeeModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword = trim((string) ($postData['return_keyword'] ?? ''));
        $vai_tro = trim((string) ($postData['return_vai_tro'] ?? ''));
        $limit   = (int) ($postData['return_limit'] ?? 10);
        $page    = max(1, (int) ($postData['return_page'] ?? 1));
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $queryParams = [];
        if ($keyword !== '') {
            $queryParams['keyword'] = $keyword;
        }
        if ($vai_tro !== '') {
            $queryParams['vai_tro'] = $vai_tro;
        }
        if ($limit !== 10) {
            $queryParams['limit'] = $limit;
        }
        if ($page > 1) {
            $queryParams['page'] = $page;
        }
        $redirectUrl = base_url('employees/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy hồ sơ nhân viên trong danh sách đã thu hồi!');
            }

            $code = !empty($existing['ma_nv']) ? (string) $existing['ma_nv'] : sprintf('NV%03d', $id);
            $name = (string) ($existing['ho_ten'] ?? '');

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0)
            if ($action_type === 'restore') {
                if (!empty($existing['ma_nv']) && $model->isCodeExists((string) $existing['ma_nv'], $id, 0)) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì mã "' . $existing['ma_nv'] . '" đang trùng với nhân viên đang hoạt động!');
                }

                $email = (string) ($existing['email'] ?? '');
                if ($email !== '' && $model->findByEmail($email, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì email "' . $email . '" đang được nhân viên khác sử dụng!');
                }

                $phone = (string) ($existing['so_dien_thoai'] ?? '');
                if ($phone !== '' && $model->findByPhone($phone, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì số điện thoại "' . $phone . '" đang được nhân viên khác sử dụng!');
                }

                $restoreAccounts  = (($postData['restore_accounts'] ?? '') === '1');
                $restoredAccounts = 0;

                if ($model->restoreEmployee($id, $restoreAccounts, $restoredAccounts)) {
                    $msg = 'Đã khôi phục hồ sơ nhân viên "' . $name . '" (' . $code . ')!';
                    if ($restoredAccounts > 0) {
                        $msg .= ' (Đã khôi phục kèm ' . $restoredAccounts . ' tài khoản liên kết).';
                    }

                    return redirect()->to($redirectUrl)->with('success', $msg);
                }

                return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục hồ sơ nhân viên này!');
            }

            // 2. XÓA HẲN (DELETE accounts đã thu hồi & DELETE users)
            if(($existing['vai_tro'] ?? '') === 'super_admin'){
                return redirect()->to($redirectUrl)->with('error','Hồ sơ super_admin không thể xóa');
            }
            $currentUserId = (int) (session()->get('user_id') ?? 0);
            if ($currentUserId > 0 && $currentUserId === $id) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn tài khoản đang đăng nhập!');
            }

            $activeAccounts = $model->countActiveAccountsByUser($id);
            if ($activeAccounts > 0) {
                return redirect()->to($redirectUrl)->with(
                    'error',
                    'Không thể xóa hẳn nhân viên "' . $name . '" (' . $code . ') vì vẫn còn ' . $activeAccounts . ' tài khoản liên kết đang hoạt động.'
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

            $deletedAccounts = 0;
            if ($model->forceDeleteEmployee($id, $deletedAccounts)) {
                $msg = 'Đã xóa hẳn hồ sơ nhân viên "' . $name . '" (' . $code . ') khỏi cơ sở dữ liệu!';
                if ($deletedAccounts > 0) {
                    $msg .= ' (Đã xóa kèm ' . $deletedAccounts . ' tài khoản đã thu hồi liên kết).';
                }

                return redirect()->to($redirectUrl)->with('success', $msg);
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn hồ sơ nhân viên này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì hồ sơ nhân viên hoặc tài khoản đang được bảng khác tham chiếu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không thành công: ' . $msg);
        }
    }
}