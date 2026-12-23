<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')) {
            $isJsonRequest = ($request instanceof IncomingRequest && $request->isAJAX())
                || str_contains($request->getHeaderLine('Accept'), 'application/json');

            if ($isJsonRequest) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'ok'      => false,
                        'message' => 'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.',
                    ]);
            }

            return redirect()->to('/login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}