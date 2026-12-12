<?php 

    date_default_timezone_set('Asia/Ho_Chi_Minh');
    session_start();
    ob_start(); // header, cookie

    require_once './config.php';
    require_once './include/connect.php';


    require_once './include/database.php';
    require_once './include/sessions.php';
    require_once './include/functions.php';
    require_once './template/layout/index.php';

    $module = !empty($_GET['module']) ? trim($_GET['module']) : 'dashboard';
    $action = !empty($_GET['action']) ? trim($_GET['action']) : 'index';

    // Ghép thành đường dẫn tới file tương ứng trong thư mục modules
    $path = './modules/' . $module . '/' . $action . '.php';

    if (file_exists($path)) {
        require_once $path;
    } else {
        echo '<div class="alert alert-danger m-3">Không tìm thấy file tại đường dẫn: <b>' . $path . '</b>!</div>';
    }