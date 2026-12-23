<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $role    = (string) session()->get('role');
        $allowed = is_array($arguments) ? $arguments : [];

        if (!empty($allowed) && !in_array($role, $allowed, true)) {
            $isJsonRequest = ($request instanceof IncomingRequest && $request->isAJAX())
                || str_contains($request->getHeaderLine('Accept'), 'application/json');

            if ($isJsonRequest) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'ok'      => false,
                        'message' => 'Bạn không có quyền thực hiện thao tác này.',
                    ]);
            }

            return redirect()->to('/books')->with('error', 'Bạn không có quyền truy cập chức năng này.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}