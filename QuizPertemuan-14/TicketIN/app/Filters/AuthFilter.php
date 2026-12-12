<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('tiketin');
        if (current_user() === null) {
            if (session('user_id')) {
                session()->destroy(); // akun dinonaktifkan/dihapus
            }
            if ($request->getMethod() === 'GET') {
                session()->set('redirect_after_login', current_url(true)->__toString());
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
