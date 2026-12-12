<?php
    if(!defined('_thien')){
        die('Truy cập không thành công');
    }

    try{
        if(class_exists('PDO')){
            $options = array(
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES UTF8",
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            );
            $conn = new PDO("mysql:host=" . _host . ";dbname=" . _db , _user_name, _password, $options);
        }
    } catch(Exception $ex){
        die('Lỗi kết nối CSDL: ' . $ex->getMessage());
    }