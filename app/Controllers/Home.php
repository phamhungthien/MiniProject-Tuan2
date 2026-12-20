<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('dashboard', [
            'title' => 'Trang chủ - Quản lý thư viện'
        ]);
    }
}
