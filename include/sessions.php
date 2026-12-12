<?php
    if (!defined('_thien')) {
        die('Truy cập không hợp lệ');
    }

    // Gán sessions
    function setSession($key, $value) {
        $_SESSION[$key] = $value;
    }

    //Đọc Session
    function getSession($key = '') {
        if (empty($key)) {
            return $_SESSION;
        }
        return isset($_SESSION[$key]) ? $_SESSION[$key] : false;
    }

    //Xóa session
    function removeSession($key = '') {
        if (empty($key)) {
            session_destroy();
            return true;
        }
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
            return true;
        }
        return false;
    }