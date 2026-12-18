<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('isLoggedIn')) {
            session()->setFlashdata('error', 'Silahkan login terlebih dahulu.');
            return redirect()->to('/login');
        }

        $level = strtolower(trim((string) session()->get('LEVEL')));
        if ($level === 'super') {
            return;
        }

        if ($level !== 'kasir') {
            session()->setFlashdata('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
            return redirect()->to('/');
        }

        $path = strtolower(trim((string) $request->getUri()->getPath(), '/'));
        if ($path === 'finance/viewdata_invoice_penjualan') {
            return;
        }
        if ($path === 'laporan/penjualan') {
            return;
        }

        session()->setFlashdata('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
        return redirect()->to('/');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
