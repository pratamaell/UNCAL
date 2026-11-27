<?php

namespace App\Controllers\Admin;

use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Kategori;
use App\Models\Listing;

/**
 * CRUD listing master oleh Admin (UC-10, FR-27). Alur CRUD ditulis sekali di sini (Template Method);
 * subclass hanya menentukan model, judul, kolom tabel, dan isian formulir.
 */
abstract class ListingController extends AdminController
{
    public const KECAMATAN = ['Bogor Barat', 'Bogor Selatan', 'Bogor Tengah', 'Bogor Timur', 'Bogor Utara', 'Tanah Sareal'];

    /** @return class-string<Listing> */
    abstract protected function model(): string;

    abstract protected function slug(): string;

    abstract protected function judul(): string;

    /** Isian khusus subclass: [nama => [label, tipe, aturan, opsi]] */
    abstract protected function isianKhusus(): array;

    /** Kolom nama di tabel (nama / nama_usaha). */
    abstract protected function kolomNama(): string;

    protected function isian(): array
    {
        $kategori = [];
        foreach (Kategori::all('nama_kategori') as $k) {
            $kategori[$k->id()] = $k->nama_kategori;
        }
        return [
            $this->kolomNama() => ['Nama', 'text', 'required|max:150'],
            'id_kategori' => ['Kategori', 'select', 'required|integer', $kategori],
            'deskripsi' => ['Deskripsi', 'textarea', 'max:500'],
            'alamat' => ['Alamat', 'text', 'required|max:255'],
            'kecamatan' => ['Kecamatan', 'select', 'required|in:' . implode(',', self::KECAMATAN), array_combine(self::KECAMATAN, self::KECAMATAN)],
            'latitude' => ['Latitude', 'text', 'required|between:-90,90'],
            'longitude' => ['Longitude', 'text', 'required|between:-180,180'],
            'jam_operasional' => ['Jam operasional', 'text', 'max:100'],
        ] + $this->isianKhusus() + [
            'fasilitas' => ['Fasilitas', 'textarea', 'max:500'],
            'status_halal' => ['Status halal', 'select', 'in:Halal,Belum bersertifikat,Tidak halal', ['Halal' => 'Halal', 'Belum bersertifikat' => 'Belum bersertifikat', 'Tidak halal' => 'Tidak halal']],
            'tempat_ibadah' => ['Tempat ibadah terdekat', 'text', 'max:150'],
        ];
    }

    /** Daftar AD-05 dengan chip jenis ini aktif. */
    private function daftarUrl(): string
    {
        return '/admin/listing?jenis=' . $this->slug();
    }

    private function cari(Request $request): Listing
    {
        $class = $this->model();
        return $class::find((int) $request->param('id')) ?? throw new NotFoundException('Listing tidak ditemukan');
    }

    private function aturan(): array
    {
        return array_map(fn ($f) => $f[2], $this->isian());
    }

    private function halamanForm(Request $request, ?Listing $listing): Response
    {
        $judul = $this->judul();
        return $this->adminView($request, 'form', [
            // Akronim (UMKM) tetap kapital.
            'judul' => ($listing ? 'Ubah ' : 'Tambah ') . ($judul === mb_strtoupper($judul) ? $judul : mb_strtolower($judul)),
            'isian' => $this->isian(),
            'nilai' => $listing?->toArray() ?? [],
            'aksi' => '/admin/' . $this->slug() . ($listing ? '/' . $listing->id() : ''),
            'batal' => $this->daftarUrl(),
            'hapus' => $listing ? '/admin/' . $this->slug() . '/' . $listing->id() . '/hapus' : null,
        ]);
    }

    /** Daftar listing kini satu layar (AD-05, KelolaListingController). */
    public function index(Request $request): Response
    {
        return $this->redirect($this->daftarUrl());
    }

    public function create(Request $request): Response
    {
        return $this->halamanForm($request, null);
    }

    public function edit(Request $request): Response
    {
        return $this->halamanForm($request, $this->cari($request));
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, $this->aturan(), '/admin/' . $this->slug() . '/tambah');
        if ($data instanceof Response) {
            return $data;
        }
        $class = $this->model();
        // Listing yang ditambahkan Admin langsung terverifikasi (UI-10).
        $listing = (new $class())->fill(self::kosongJadiNull($data) + ['status_verifikasi' => true, 'id_admin' => $this->admin()->idAdmin()])->save();
        return $this->redirect($this->daftarUrl(), '"' . $listing->nama() . '" ditambahkan.');
    }

    public function update(Request $request): Response
    {
        $listing = $this->cari($request);
        $data = $this->validate($request, $this->aturan(), '/admin/' . $this->slug() . '/' . $listing->id() . '/ubah');
        if ($data instanceof Response) {
            return $data;
        }
        $listing->fill(self::kosongJadiNull($data))->save();
        return $this->redirect($this->daftarUrl(), '"' . $listing->nama() . '" diperbarui.');
    }

    public function destroy(Request $request): Response
    {
        $listing = $this->cari($request);
        $listing->delete();
        return $this->redirect($this->daftarUrl(), '"' . $listing->nama() . '" dihapus.');
    }
}
