<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\DeviceDetector;
use App\Core\Request;
use App\Core\Response;
use App\Models\Admin;
use App\Models\User;

/**
 * Induk controller area Admin. UI adaptif: memilih views/admin/mobile atau views/admin/desktop.
 */
abstract class AdminController extends Controller
{
    protected function adminView(Request $request, string $page, array $data): Response
    {
        $device = DeviceDetector::isMobile($request->userAgent()) ? 'mobile' : 'desktop';
        $data += ['admin' => User::current(), 'device' => $device, 'path' => $request->path()];
        return $this->view("admin/$device/$page", $data, "layouts/admin-$device");
    }

    protected function admin(): Admin
    {
        $user = User::current();
        if (!$user instanceof Admin) {
            throw new \LogicException('AdminMiddleware wajib dipasang di route ini');
        }
        return $user;
    }

    /** Isian kosong disimpan sebagai NULL agar tampil "Belum tersedia" (FR-04). */
    protected static function kosongJadiNull(array $data): array
    {
        return array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v), $data);
    }
}
