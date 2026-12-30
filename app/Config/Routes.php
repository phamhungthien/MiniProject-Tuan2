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
    $routes->get('books/filter', 'BookController::filter');

    // Nghiệp vụ mượn / trả hằng ngày
    $routes->get('borrows', 'BorrowController::index');
    $routes->post('borrows/handle', 'BorrowController::handle');
    $routes->get('borrows/filter', 'BorrowController::filter');

    $routes->get('returns', 'ReturnController::index');
    $routes->post('returns/handle', 'ReturnController::handle');
    $routes->get('returns/filter', 'ReturnController::filter');

    //Phiếu phạt
    $routes->get('overdue', 'OverdueController::index');
    $routes->get('overdue/filter', 'OverdueController::filter');
    $routes->get('overdue/fines/filter', 'OverdueController::filterFines');
    $routes->get('overdue/detail/(:num)', 'OverdueController::detail/$1');
    $routes->post('overdue/handle', 'OverdueController::handle');
    $routes->get('overdue/export-excel', 'OverdueController::exportExcel');
    $routes->get('overdue/export-word', 'OverdueController::exportWord');

    // Khu vực quản trị (chỉ qtv và super_admin)
    $routes->group('', ['filter' => 'role:qtv,super_admin'], static function ($routes) {
        $routes->post('books/handle', 'BookController::handle');
        $routes->get('books/trash', 'BookController::trash');
        $routes->post('books/trash/handle', 'BookController::handleTrash');
        $routes->get('books/trash/filter', 'BookController::filterTrash');

        $routes->get('categories', 'CategoryController::index');
        $routes->post('categories/handle', 'CategoryController::handle');
        $routes->get('categories/trash', 'CategoryController::trash');
        $routes->get('categories/filter', 'CategoryController::filter');
        $routes->get('categories/trash/filter', 'CategoryController::filterTrash');
        $routes->post('categories/trash/handle', 'CategoryController::handleTrash');

        $routes->get('publishers', 'PublisherController::index');
        $routes->get('publishers/filter', 'PublisherController::filter');
        $routes->post('publishers/handle', 'PublisherController::handle');
        $routes->get('publishers/trash', 'PublisherController::trash');
        $routes->post('publishers/trash/handle', 'PublisherController::handleTrash');
        $routes->get('publishers/trash/filter', 'PublisherController::filterTrash');

        $routes->get('employees', 'EmployeeController::index');
        $routes->post('employees/handle', 'EmployeeController::handle');
        $routes->get('employees/trash', 'EmployeeController::trash');
        $routes->post('employees/trash/handle', 'EmployeeController::handleTrash');
        $routes->get('employees/trash/filter', 'EmployeeController::filterTrash');
        $routes->get('employees/filter', 'EmployeeController::filter');

        $routes->get('accounts', 'AccountController::index');
        $routes->post('accounts/handle', 'AccountController::handle');
        $routes->get('accounts/trash', 'AccountController::trash');
        $routes->post('accounts/trash/handle', 'AccountController::handleTrash');
        $routes->get('accounts/filter', 'AccountController::filter');
        $routes->get('accounts/trash/filter', 'AccountController::filterTrash');

        $routes->get('borrows/trash', 'BorrowController::trash');
        $routes->post('borrows/trash/handle', 'BorrowController::handleTrash');
        $routes->get('borrows/trash/filter', 'BorrowController::filterTrash');

        $routes->get('returns/trash', 'ReturnController::trash');
        $routes->post('returns/trash/handle', 'ReturnController::handleTrash');
        $routes->get('returns/trash/filter', 'ReturnController::filterTrash');
    });
});
