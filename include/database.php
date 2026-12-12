<?php
    if(!defined('_thien')){
        die('Truy cập không hợp lệ');
    }

    function getAll($sql){
        global $conn;
        $stm = $conn -> prepare($sql);

        $stm -> execute();

        $result = $stm -> fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }

    function getOne($sql){
        global $conn;
        $stm = $conn -> prepare($sql);

        $stm -> execute();

        $result = $stm -> fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }

    function insert($table, $data){
        global $conn;

        $key = array_keys($data);

        $truong = implode(',',$key);

        $place = ':' . implode(' ,:',$key);
        $sql = "INSERT INTO $table ($truong) VALUES ($place)";
        $stm = $conn ->prepare($sql);
        $stm -> execute($data);
    }

    function update($table,$data,$condition = ' '){
        global $conn;
        $update = '';

        foreach($data as $key => $value){
            $update .= $key . '=:' .$key . ','; 
        }

        $update = trim($update, ',');
        if(!empty($condition)){
            $sql = "UPDATE $table SET $update where $condition";
        }else {
            $sql = "UPDATE $table SET $update";
        }

        $stm = $conn -> prepare($sql);


        $stm ->execute($data);
    }

    //Delete

    function _delete($table , $condition = ''){
        global $conn;

        if(!empty($condition)){
            $sql = "DELETE FROM $table WHERE $condition";
        }else{
            $sql = "DELETE FROM $table";
        }

        $stm = $conn->prepare($sql);
        return $stm -> execute();

        
    }   

    function getRow($sql){
        global $conn;

        $stm = $conn ->prepare($sql);
        $stm -> execute();
        $rel = $stm ->rowCount();
        return $rel;
    }

    function getNew(){
        global $conn;

        return $conn ->lastInsertId();
    }