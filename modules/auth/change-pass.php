<?php
    if(!defined('_thien')){
        die('Truy cập không hợp lệ');
    }

    $user = getSession('user');

    if(empty($user) ){
        die('Vui lòng đăng nhập để thực hiện chức năng này');
    }

    if(isPost()){
        $oldpass = $_POST['old_password'];
        $newpass = $_POST['new_password'];
        $confirmpasss = $_POST['confirm_password'];
        $userID = $user['id'];

        if (empty($oldPass) || empty($newPass) || empty($confirmPass)) {
            echo("Vui lòng nhập đầy đủ thông tin");
        } elseif ($newPass !== $confirmPass) {
            echo ("Mật khẩu mới và xác nhận mật khẩu phải chính xác");
        } else {
            $userdb = getOne("SELECT password FROM ACCOUNT where id = '$userID' ");
            if($userdb && password_verify($oldpass, PASSWORD_DEFAULT)){
                $dataUpdate=[
                    'password' => password_hash($newPass,PASSWORD_DEFAULT)
                ];

                if(update('account',$dataUpdate,"id = '$userID'")){
                    echo "Đổi mật khẩu thành công";
                }
            }
        }
    }
?>

<div class="container mt-4" style="max-width: 450px;">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Đổi mật khẩu</h5>
        </div>
        <div class="card-body">

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" name="old_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nhập lại mật khẩu mới</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Lưu thay đổi</button>
            </form>
        </div>
    </div>
</div>