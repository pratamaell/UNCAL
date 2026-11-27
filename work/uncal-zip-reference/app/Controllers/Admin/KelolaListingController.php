<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Listing;
use App\Models\TempatWisata;
use App\Models\Umkm;

/**
 * AD-05 Kelola Data Listing: satu daftar untuk tempat wisata dan UMKM (chip Semua/Wisata/UMKM).
 * Tambah/ubah/hapus tetap di WisataController & UmkmController (turunan ListingController).
 */
final class KelolaListingController extends AdminController
{
    public function index(Request $request): Response
    {
        $jenis = in_array($request->input('jenis'), ['wisata', 'umkm'], true) ? $request->input('jenis') : '';
        $cari = trim((string) $request->input('q', ''));

        $listing = [
            ...($jenis !== 'umkm' ? TempatWisata::all('nama') : []),
            ...($jenis !== 'wisata' ? Umkm::all('nama_usaha') : []),
        ];
        if ($cari !== '') {
            $listing = array_filter($listing, fn (Listing $l) => mb_stripos($l->nama(), $cari) !== false);
        }
        usort($listing, fn (Listing $a, Listing $b) => strcasecmp($a->nama(), $b->nama()));
        $tayang = count(array_filter($listing, fn (Listing $l) => $l->terverifikasi()));

        return $this->adminView($request, 'listing', [
            'judul' => 'Kelola listing',
            'listing' => $listing,
            'jenis' => $jenis,
            'cari' => $cari,
            'tayang' => $tayang,
            'menunggu' => count($listing) - $tayang,
            'tambah' => $jenis ? "/admin/$jenis/tambah" : '/admin/listing/tambah',
        ]);
    }

    /** Tombol Tambah saat chip "Semua": pilih jenis listing dulu. */
    public function pilihTambah(Request $request): Response
    {
        return $this->adminView($request, 'pilih-tambah', ['judul' => 'Tambah listing']);
    }
}
