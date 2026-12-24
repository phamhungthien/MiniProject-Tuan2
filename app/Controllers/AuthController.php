<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AuthModel;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/books');
        }

        return view('Auth/login', [
            'title' => 'Đăng nhập hệ thống',
        ]);
    }

    public function attemptLogin()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/books');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $rules = [
            'username' => 'required|max_length[50]',
            'password' => 'required|max_length[255]',
        ];

        $messages = [
            'username' => [
                'required'   => 'Vui lòng nhập tên đăng nhập.',
                'max_length' => 'Tên đăng nhập tối đa 50 ký tự.',
            ],
            'password' => [
                'required'   => 'Vui lòng nhập mật khẩu.',
                'max_length' => 'Mật khẩu không hợp lệ.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return redirect()->to('/login')
                ->with('form_errors', $this->validator->getErrors())
                ->with('old_username', $username);
        }

        $model   = new AuthModel();
        $account = $model->findByUsernameForLogin($username);

        if (!$account || !password_verify($password, (string) $account['password'])) {
            return redirect()->to('/login')
                ->with('error', 'Tên đăng nhập hoặc mật khẩu không chính xác.')
                ->with('old_username', $username);
        }

        if ((int) $account['acc_deleted_at'] === 1 || (int) $account['user_deleted_at'] === 1) {
            return redirect()->to('/login')
                ->with('error', 'Tài khoản hoặc hồ sơ nhân viên này đã bị thu hồi.')
                ->with('old_username', $username);
        }

        if ($account['trang_thai'] !== 'Hoạt động') {
            return redirect()->to('/login')
                ->with('error', 'Tài khoản này đang bị khóa. Vui lòng liên hệ quản trị viên.')
                ->with('old_username', $username);
        }

        $session = session();
        $session->regenerate(true);
        $session->set([
            'isLoggedIn' => true,
            'account_id' => (int) $account['account_id'],
            'user_id'    => (int) $account['user_id'],
            'ma_nv'      => (string) $account['ma_nv'],
            'username'   => (string) $account['username'],
            'fullname'   => (string) $account['ho_ten'],
            'email'      => (string) $account['email'],
            'role'       => (string) $account['vai_tro'],
        ]);

        return redirect()->to('/books')->with('success', 'Đăng nhập thành công! Xin chào ' . $account['ho_ten'] . '.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }

    public function profile()
    {
        $accountId = (int) session()->get('account_id');
        $account   = (new AuthModel())->findSessionAccount($accountId);

        if (!$account) {
            session()->destroy();
            return redirect()->to('/login')->with('error', 'Không tìm thấy thông tin tài khoản.');
        }

        return view('Auth/profile', [
            'title'   => 'Hồ sơ cá nhân',
            'account' => $account,
        ]);
    }

    public function changePassword()
    {
        $accountId       = (int) session()->get('account_id');
        $currentPassword = (string) $this->request->getPost('current_password');
        $newPassword     = (string) $this->request->getPost('new_password');

        $rules = [
            'current_password' => 'required|max_length[255]',
            'new_password'     => 'required|min_length[6]|max_length[255]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        $messages = [
            'current_password' => [
                'required' => 'Vui lòng nhập mật khẩu hiện tại.',
            ],
            'new_password' => [
                'required'   => 'Vui lòng nhập mật khẩu mới.',
                'min_length' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
                'max_length' => 'Mật khẩu mới tối đa 255 ký tự.',
            ],
            'confirm_password' => [
                'required' => 'Vui lòng nhập lại mật khẩu mới.',
                'matches'  => 'Xác nhận mật khẩu mới không khớp.',
            ],
        ];

        if (!$this->validate($rules, $messages)) {
            return redirect()->to('/profile')
                ->with('form_errors', $this->validator->getErrors());
        }

        $model   = new AuthModel();
        $account = $model->findAccountWithPasswordById($accountId);
        session()->regenerate(true);

        if (!$account || !password_verify($currentPassword, (string) $account['password'])) {
            return redirect()->to('/profile')
                ->with('form_errors', ['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        if ($newPassword === $currentPassword) {
            return redirect()->to('/profile')
                ->with('form_errors', ['new_password' => 'Mật khẩu mới không được trùng mật khẩu hiện tại.']);
        }

        $model->updatePassword($accountId, $newPassword);

        return redirect()->to('/profile')->with('success', 'Đổi mật khẩu thành công!');
    }
}