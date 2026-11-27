<?php

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

/** AD-01 Dasbor Kurator: ringkasan antrean dan menu Admin. */
final class DasborController extends AdminController
{
    private static function hitungPending(string $tabel): int
    {
        // Nama tabel dari daftar tetap di kode ini, bukan dari input pengguna.
        return (int) Database::getInstance()->query("SELECT COUNT(*) FROM $tabel WHERE status = 'pending'")->fetchColumn();
    }

    public function index(Request $request): Response
    {
        return $this->adminView($request, 'dasbor', [
            'judul' => 'Dasbor',
            'klaim' => self::hitungPending('klaim_listing'),
            'perubahan' => self::hitungPending('perubahan_listing'),
        ]);
    }
}
