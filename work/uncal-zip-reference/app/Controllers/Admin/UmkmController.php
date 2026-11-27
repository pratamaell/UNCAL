<?php

namespace App\Controllers\Admin;

use App\Models\TempatWisata;
use App\Models\Umkm;

final class UmkmController extends ListingController
{
    protected function model(): string { return Umkm::class; }
    protected function slug(): string { return 'umkm'; }
    protected function judul(): string { return 'UMKM'; }
    protected function kolomNama(): string { return 'nama_usaha'; }

    protected function isianKhusus(): array
    {
        $destinasi = [];
        foreach (TempatWisata::all('nama') as $w) {
            $destinasi[$w->id()] = $w->nama();
        }
        return [
            'rentang_harga' => ['Rentang harga', 'text', 'max:50'],
            'kontak' => ['Kontak usaha', 'text', 'max:20'],
            'id_wisata' => ['Destinasi terdekat (FR-07)', 'select', 'integer', $destinasi],
        ];
    }
}
