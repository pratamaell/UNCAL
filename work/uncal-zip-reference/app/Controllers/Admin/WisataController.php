<?php

namespace App\Controllers\Admin;

use App\Models\TempatWisata;

final class WisataController extends ListingController
{
    protected function model(): string { return TempatWisata::class; }
    protected function slug(): string { return 'wisata'; }
    protected function judul(): string { return 'Tempat wisata'; }
    protected function kolomNama(): string { return 'nama'; }

    protected function isianKhusus(): array
    {
        return [
            'harga_tiket' => ['Harga tiket masuk (Rp)', 'number', 'integer|max:9'],
            'edukasi' => ['Edukasi dan kode etik', 'textarea', 'max:1000'],
        ];
    }
}
