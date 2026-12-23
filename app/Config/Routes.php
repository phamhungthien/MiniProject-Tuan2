<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Home::index');
    $routes->post('logout', 'AuthController::logout');

    $routes->get('profile', 'AuthController::profile');
    $routes->post('profile/change-password', 'AuthController::changePassword');

    // Xem danh sách sách (nút thêm/sửa/xóa chỉ dành cho qtv, super_admin)
    $routes->get('books', 'BookController::index');

    // Nghiệp vụ mượn / trả hằng ngày
    $routes->get('borrows', 'BorrowController::index');
    $routes->post('borrows/handle', 'BorrowController::handle');

    $routes->get('returns', 'ReturnController::index');
    $routes->post('returns/handle', 'ReturnController::handle');

    // Khu vực quản trị (chỉ qtv và super_admin)
    $routes->group('', ['filter' => 'role:qtv,super_admin'], static function ($routes) {
        $routes->post('books/handle', 'BookController::handle');
        $routes->get('books/trash', 'BookController::trash');
        $routes->post('books/trash/handle', 'BookController::handleTrash');
        $routes->get('books', 'BookController::index');
        $routes->get('books/filter', 'BookController::filter');

        $routes->get('categories', 'CategoryController::index');
        $routes->post('categories/handle', 'CategoryController::handle');
        $routes->get('categories/trash', 'CategoryController::trash');
        $routes->post('categories/trash/handle', 'CategoryController::handleTrash');

        $routes->get('publishers', 'PublisherController::index');
        $routes->post('publishers/handle', 'PublisherController::handle');
        $routes->get('publishers/trash', 'PublisherController::trash');
        $routes->post('publishers/trash/handle', 'PublisherController::handleTrash');

        $routes->get('employees', 'EmployeeController::index');
        $routes->post('employees/handle', 'EmployeeController::handle');
        $routes->get('employees/trash', 'EmployeeController::trash');
        $routes->post('employees/trash/handle', 'EmployeeController::handleTrash');

        $routes->get('accounts', 'AccountController::index');
        $routes->post('accounts/handle', 'AccountController::handle');
        $routes->get('accounts/trash', 'AccountController::trash');
        $routes->post('accounts/trash/handle', 'AccountController::handleTrash');

        $routes->get('borrows/trash', 'BorrowController::trash');
        $routes->post('borrows/trash/handle', 'BorrowController::handleTrash');

        $routes->get('returns/trash', 'ReturnController::trash');
        $routes->post('returns/trash/handle', 'ReturnController::handleTrash');
    });
});
