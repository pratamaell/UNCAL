<?php

namespace App\Controllers\Admin;

use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\KeywordBlocklist;

/** CRUD kata blocklist (UC-13, FR-29). */
final class BlocklistController extends AdminController
{
    private const ATURAN = ['kata' => 'required|max:100'];

    private function cari(Request $request): KeywordBlocklist
    {
        return KeywordBlocklist::find((int) $request->param('id')) ?? throw new NotFoundException('Kata tidak ditemukan');
    }

    private function tolakDuplikat(string $kata, string $kembali, ?int $kecualiId = null): ?Response
    {
        if (!KeywordBlocklist::sudahAda($kata, $kecualiId)) {
            return null;
        }
        Session::flash('errors', ['kata' => 'Kata ini sudah ada di daftar.']);
        Session::flash('old', ['kata' => $kata]);
        return $this->redirect($kembali);
    }

    public function index(Request $request): Response
    {
        return $this->adminView($request, 'blocklist-index', [
            'judul' => 'Blocklist kata',
            'kata' => KeywordBlocklist::all('kata'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->redirect('/admin/blocklist');
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, self::ATURAN, '/admin/blocklist');
        if ($data instanceof Response) {
            return $data;
        }
        if ($tolak = $this->tolakDuplikat($data['kata'], '/admin/blocklist')) {
            return $tolak;
        }
        (new KeywordBlocklist())->fill(['kata' => $data['kata'], 'id_admin' => $this->admin()->idAdmin()])->save();
        return $this->redirect('/admin/blocklist', 'Kata ditambahkan. Ulasan baru yang memuatnya akan ditolak.');
    }

    public function edit(Request $request): Response
    {
        $kata = $this->cari($request);
        return $this->adminView($request, 'blocklist-ubah', ['judul' => 'Ubah kata', 'item' => $kata]);
    }

    public function update(Request $request): Response
    {
        $item = $this->cari($request);
        $kembali = '/admin/blocklist/' . $item->id() . '/ubah';
        $data = $this->validate($request, self::ATURAN, $kembali);
        if ($data instanceof Response) {
            return $data;
        }
        if ($tolak = $this->tolakDuplikat($data['kata'], $kembali, $item->id())) {
            return $tolak;
        }
        $item->fill(['kata' => $data['kata']])->save();
        return $this->redirect('/admin/blocklist', 'Kata diperbarui.');
    }

    public function destroy(Request $request): Response
    {
        $this->cari($request)->delete();
        return $this->redirect('/admin/blocklist', 'Kata dihapus dari blocklist.');
    }
}
