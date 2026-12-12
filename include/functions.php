<?php
    if (!defined('_thien')) {
        die('Truy cập không hợp lệ');
    }

    // Kiểm tra phương thức POST
    function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    