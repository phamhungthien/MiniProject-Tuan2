<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AccountModel;

class AccountController extends BaseController
{
    public function index()
    {
        $model      = new AccountModel();
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $vai_tro    = trim((string) $this->request->getGet('vai_tro'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countAccount($keyword, $vai_tro, $trang_thai);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset        = ($page - 1) * $limit;
        $ds_account    = $model->getAccount($keyword, $vai_tro, $trang_thai, $limit, $offset);
        $ds_users      = $model->getAllUsersWithAccountStatus();
        $next_code     = $model->getNextCode();
        $trashed_count = $model->countTrashedAccounts();

        return view('Accounts/index', [
            'title'         => 'Quản lý tài khoản nhân viên',
            'ds_account'    => $ds_account,
            'ds_users'      => $ds_users,
            'keyword'       => $keyword,
            'vai_tro'       => $vai_tro,
            'trang_thai'    => $trang_thai,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'next_code'     => $next_code,
            'trashed_count' => $trashed_count,
        ]);
    }

    // API lọc & phân trang tài khoản đang hoạt động (JSON)
    public function filter()
    {
        try {
            $model      = new AccountModel();
            $keyword    = trim((string) $this->request->getGet('keyword'));
            $vai_tro    = trim((string) $this->request->getGet('vai_tro'));
            $trang_thai = trim((string) $this->request->getGet('trang_thai'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countAccount($keyword, $vai_tro, $trang_thai);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset     = ($page - 1) * $limit;
            $ds_account = $model->getAccount($keyword, $vai_tro, $trang_thai, $limit, $offset);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_account,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_account),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách tài khoản: ' . $e->getMessage(),
            ]);
        }
    }

    // API lọc & phân trang tài khoản đã thu hồi (JSON)
    public function filterTrash()
    {
        try {
            $model      = new AccountModel();
            $keyword    = trim((string) $this->request->getGet('keyword'));
            $vai_tro    = trim((string) $this->request->getGet('vai_tro'));
            $trang_thai = trim((string) $this->request->getGet('trang_thai'));

            $limit = (int) ($this->request->getGet('limit') ?? 10);
            if (!in_array($limit, [10, 25, 50], true)) {
                $limit = 10;
            }

            $total_rows = $model->countTrashedAccounts($keyword, $vai_tro, $trang_thai);
            $total_page = max(1, (int) ceil($total_rows / $limit));

            $page = (int) ($this->request->getGet('page') ?? 1);
            if ($page < 1) {
                $page = 1;
            }
            if ($page > $total_page) {
                $page = $total_page;
            }

            $offset     = ($page - 1) * $limit;
            $ds_account = $model->getTrashedAccounts($keyword, $vai_tro, $trang_thai, $limit, $offset);

            foreach ($ds_account as &$acc) {
                $ownerExists         = !empty($acc['owner_id']);
                $ownerTrash          = $ownerExists && ((int) ($acc['user_deleted'] ?? 0) === 1);
                $acc['owner_exists'] = $ownerExists ? 1 : 0;
                $acc['owner_trash']  = $ownerTrash ? 1 : 0;
            }
            unset($acc);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ds_account,
                'pagination' => [
                    'page'       => $page,
                    'limit'      => $limit,
                    'total_rows' => $total_rows,
                    'total_page' => $total_page,
                    'showing'    => count($ds_account),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách tài khoản đã thu hồi: ' . $e->getMessage(),
            ]);
        }
    }
    
    public function handle()
    {
        $model       = new AccountModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        try {
            // 1. THÊM MỚI & 2. CHỈNH SỬA
            if ($action_type === 'add' || ($action_type === 'edit' && $id > 0)) {
                $existing             = null;
                $isExistingSuperAdmin = false;

                if ($action_type === 'edit') {
                    $existing = $model->where('deleted_at', 0)->find($id);
                    if (!$existing) {
                        return redirect()->back()->with('error', 'Không tìm thấy tài khoản cần chỉnh sửa!');
                    }

                    $existingOwner        = $model->findUserById((int) $existing['user_id']);
                    $isExistingSuperAdmin = $existingOwner && ($existingOwner['vai_tro'] ?? '') === 'super_admin';
                }

                $user_id    = (int) ($postData['user_id'] ?? 0);
                $user_name  = trim((string) ($postData['username'] ?? ''));
                $trang_thai = trim((string) ($postData['trang_thai'] ?? ''));
                $password   = trim((string) ($postData['password'] ?? ''));

                $formErrors         = [];
                $excludeId          = ($action_type === 'edit') ? $id : 0;
                $isTargetSuperAdmin = false;

                if ($user_id <= 0) {
                    $formErrors['user_id'] = 'Vui lòng chọn nhân viên để lập tài khoản.';
                } else {
                    $userRow = $model->findUserById($user_id);
                    if (!$userRow) {
                        $formErrors['user_id'] = 'Nhân viên được chọn không tồn tại trong hệ thống.';
                    } elseif ((int) ($userRow['deleted_at'] ?? 0) === 1) {
                        $formErrors['user_id'] = 'Nhân viên này đang ở trạng thái đã thu hồi, vui lòng khôi phục trước khi gán tài khoản.';
                    } else {
                        $isTargetSuperAdmin = ($userRow['vai_tro'] ?? '') === 'super_admin';

                        $dupUser = $model->findAccountByUserId($user_id, $excludeId);
                        if ($dupUser) {
                            $formErrors['user_id'] = ((int) $dupUser['deleted_at'] === 1)
                                ? 'Nhân viên này đã có tài khoản trong danh sách đã thu hồi, hãy khôi phục thay vì tạo mới.'
                                : 'Nhân viên này đã được cấp tài khoản.';
                        }
                    }
                }

                if ($user_name === '') {
                    $formErrors['username'] = 'Tên đăng nhập không được để trống.';
                } elseif (!preg_match('/^[a-zA-Z]{3,50}$/', $user_name)) {
                    $formErrors['username'] = 'Tên đăng nhập phải dài từ 3 đến 50 ký tự và chỉ gồm chữ cái (a-z, A-Z).';
                } else {
                    $dupUsername = $model->findAccountByUsername($user_name, $excludeId);
                    if ($dupUsername) {
                        $formErrors['username'] = ((int) $dupUsername['deleted_at'] === 1)
                            ? 'Tên đăng nhập này thuộc một tài khoản trong danh sách đã thu hồi.'
                            : 'Tên đăng nhập này đã tồn tại.';
                    }
                }

                if ($action_type === 'add') {
                    if ($password === '') {
                        $formErrors['password'] = 'Mật khẩu không được để trống.';
                    } elseif (mb_strlen($password, 'UTF-8') < 6) {
                        $formErrors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
                    }
                } elseif ($password !== '' && mb_strlen($password, 'UTF-8') < 6) {
                    $formErrors['password'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
                }

                $isProtectedStatus = $isExistingSuperAdmin || $isTargetSuperAdmin;
                if ($isProtectedStatus) {
                    if ($trang_thai === '') {
                        $trang_thai = 'Hoạt động';
                    } elseif ($trang_thai !== 'Hoạt động') {
                        $formErrors['trang_thai'] = 'Tài khoản Super Admin luôn ở trạng thái Hoạt động, không thể chuyển sang Khóa.';
                    }
                } elseif (!in_array($trang_thai, ['Hoạt động', 'Khóa'], true)) {
                    $formErrors['trang_thai'] = 'Trạng thái tài khoản không hợp lệ.';
                }

                if (!empty($formErrors)) {
                    // Không lưu lại mật khẩu thô vào session flashdata
                    $oldInput = [
                        'user_id'    => (string) ($postData['user_id'] ?? ''),
                        'username'   => (string) ($postData['username'] ?? ''),
                        'trang_thai' => $isProtectedStatus ? 'Hoạt động' : (string) ($postData['trang_thai'] ?? ''),
                    ];

                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', $oldInput);
                }

                if ($action_type === 'add') {
                    $inserted = $model->insert([
                        'user_id'    => $user_id,
                        'username'   => $user_name,
                        'password'   => password_hash($password, PASSWORD_DEFAULT),
                        'trang_thai' => $trang_thai,
                        'deleted_at' => 0,
                    ]);

                    if ($inserted === false) {
                        return redirect()->back()->with('error', 'Không thể cấp tài khoản mới!');
                    }

                    return redirect()->to('/accounts')->with('success', 'Cấp tài khoản mới thành công (' . $user_name . ')!');
                }

                $updateData = [
                    'user_id'    => $user_id,
                    'username'   => $user_name,
                    'trang_thai' => $trang_thai,
                ];

                if ($password !== '') {
                    $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
                }

                if ($model->update($id, $updateData) === false) {
                    return redirect()->back()->with('error', 'Không thể cập nhật tài khoản!');
                }

                return redirect()->back()->with('success', 'Cập nhật tài khoản thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $existing = $model->where('deleted_at', 0)->find($id);
                if (!$existing) {
                    return redirect()->back()->with('error', 'Tài khoản không tồn tại hoặc đã bị xóa!');
                }

                $owner = $model->findUserById((int) $existing['user_id']);
                if ($owner && ($owner['vai_tro'] ?? '') === 'super_admin') {
                    return redirect()->back()->with('error', 'Tài khoản Super Admin chỉ được xem và sửa, không thể xóa mềm!');
                }

                $currentUserId = (int) (session()->get('user_id') ?? 0);
                if ($currentUserId > 0 && (int) $existing['user_id'] === $currentUserId) {
                    return redirect()->back()->with('error', 'Không thể xóa tài khoản đang đăng nhập!');
                }

                if ($model->softDeleteAccount($id)) {
                    return redirect()->back()
                        ->with('success', 'Đã thu hồi tài khoản "' . $existing['username'] . '" (' . sprintf('TK%03d', $id) . ')!')
                        ->with('show_trash_link', true);
                }

                return redirect()->back()->with('error', 'Không thể thu hồi tài khoản này!');
            }

            return redirect()->to('/accounts');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }

    // DANH SÁCH TÀI KHOẢN ĐÃ THU HỒI
    public function trash()
    {
        $model      = new AccountModel();
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $vai_tro    = trim((string) $this->request->getGet('vai_tro'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedAccounts($keyword, $vai_tro, $trang_thai);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset     = ($page - 1) * $limit;
        $ds_account = $model->getTrashedAccounts($keyword, $vai_tro, $trang_thai, $limit, $offset);

        return view('Accounts/trash', [
            'title'      => 'Tài khoản đã thu hồi',
            'ds_account' => $ds_account,
            'keyword'    => $keyword,
            'vai_tro'    => $vai_tro,
            'trang_thai' => $trang_thai,
            'limit'      => $limit,
            'total_rows' => $total_rows,
            'total_page' => $total_page,
            'page'       => $page,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new AccountModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword    = trim((string) ($postData['return_keyword'] ?? ''));
        $vai_tro    = trim((string) ($postData['return_vai_tro'] ?? ''));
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
        if ($vai_tro !== '') {
            $queryParams['vai_tro'] = $vai_tro;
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
        $redirectUrl = base_url('accounts/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy tài khoản trong danh sách đã thu hồi!');
            }

            $code     = sprintf('TK%03d', $id);
            $username = (string) ($existing['username'] ?? '');
            $userId   = (int) ($existing['user_id'] ?? 0);

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0)
            if ($action_type === 'restore') {
                $userRow = $model->findUserById($userId);
                if (!$userRow) {
                    return redirect()->to($redirectUrl)->with(
                        'error',
                        'Không thể khôi phục tài khoản "' . $username . '" (' . $code . ') vì nhân viên sở hữu không còn tồn tại trong hệ thống!'
                    );
                }

                if ((int) ($userRow['deleted_at'] ?? 0) === 1) {
                    $ownerLabel = trim(($userRow['ma_nv'] ?? '') . ' - ' . ($userRow['ho_ten'] ?? ''), ' -');
                    return redirect()->to($redirectUrl)
                        ->with(
                            'error',
                            'Không thể khôi phục tài khoản "' . $username . '" (' . $code . ') vì nhân viên sở hữu (' . $ownerLabel . ') đang ở trạng thái đã thu hồi. Hãy khôi phục nhân viên trước tại mục Nhân viên đã thu hồi.'
                        )
                        ->with('show_employee_trash_link', true);
                }

                if ($model->findAccountByUserId($userId, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with(
                        'error',
                        'Không thể khôi phục vì nhân viên "' . $userRow['ho_ten'] . '" (' . $userRow['ma_nv'] . ') đã có tài khoản khác đang hoạt động!'
                    );
                }

                if ($username !== '' && $model->findAccountByUsername($username, $id, 0) !== null) {
                    return redirect()->to($redirectUrl)->with(
                        'error',
                        'Không thể khôi phục vì tên đăng nhập "' . $username . '" đang được tài khoản khác sử dụng!'
                    );
                }

                if ($model->restoreAccount($id)) {
                    return redirect()->to($redirectUrl)->with('success', 'Đã khôi phục tài khoản "' . $username . '" (' . $code . ')!');
                }

                return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục tài khoản này!');
            }

            // 2. XÓA HẲN (DELETE accounts — giữ nguyên bảng users)

            $owner = $model->findUserById($userId);
            if ($owner && ($owner['vai_tro'] ?? '') === 'super_admin') {
                return redirect()->to($redirectUrl)->with('error', 'Tài khoản Super Admin chỉ được xem và sửa, không thể xóa hẳn!');
            }

            $currentUserId = (int) (session()->get('user_id') ?? 0);
            if ($currentUserId > 0 && $userId === $currentUserId) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn tài khoản đang đăng nhập!');
            }

            if (($postData['confirm_force'] ?? '') !== '1') {
                return redirect()->to($redirectUrl)
                    ->with('form_errors', [
                        'confirm_force' => 'Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.',
                    ])
                    ->with('form_mode', 'force_delete')
                    ->with('form_id', $id);
            }

            if ($model->forceDeleteAccount($id)) {
                return redirect()->to($redirectUrl)->with(
                    'success',
                    'Đã xóa hẳn tài khoản "' . $username . '" (' . $code . ') khỏi cơ sở dữ liệu (hồ sơ nhân viên vẫn được giữ nguyên)!'
                );
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn tài khoản này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì tài khoản đang được bảng khác tham chiếu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không thành công: ' . $msg);
        }
    }
}