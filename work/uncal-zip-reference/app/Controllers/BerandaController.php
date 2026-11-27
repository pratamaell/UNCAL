<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Models\TempatWisata;
use App\Models\Umkm;
use App\Models\User;

final class BerandaController extends Controller
{
    /** Halaman pembuka (layar awal aplikasi). */
    public function pembuka(Request $request): Response
    {
        // A-01 Splash, lalu otomatis ke Masuk (atau halaman awal jika sudah masuk).
        $alihkan = User::current()?->halamanAwal() ?? '/masuk';
        return $this->view('pembuka', ['judul' => 'Selamat datang', 'alihkan' => $alihkan, 'kelasBody' => 'splash'], 'layouts/auth');
    }

    public function index(Request $request): Response
    {
        $cari = trim((string) $request->input('q', ''));
        $kategori = (string) $request->input('kategori', '');
        $cocok = fn ($l) => ($cari === '' || mb_stripos($l->nama(), $cari) !== false)
            && ($kategori === '' || $l->namaKategori() === $kategori);
        $wisata = array_values(array_filter(TempatWisata::all('id_wisata'), $cocok));
        return $this->view('wisatawan/beranda', [
            'judul' => 'Beranda',
            'namaPengguna' => User::current()?->nama,
            'wisata' => $wisata,
            'alam' => array_values(array_filter($wisata, fn ($w) => $w->namaKategori() === 'Alam')),
            'umkm' => array_values(array_filter(Umkm::all('nama_usaha'), $cocok)),
            'cari' => $cari,
            'kategori' => $kategori,
        ]);
    }

    public function detailWisata(Request $request): Response
    {
        $listing = TempatWisata::find((int) $request->param('id')) ?? throw new NotFoundException('Listing tidak tersedia');
        $serupa = array_filter(TempatWisata::where('id_kategori', $listing->id_kategori), fn ($w) => $w->id() !== $listing->id());
        return $this->view('wisatawan/detail', [
            'judul' => $listing->nama(),
            'listing' => $listing,
            'keramaian' => $listing->keramaianTerakhir(),
            'umkmSekitar' => Umkm::where('id_wisata', $listing->id()),
            'serupa' => array_slice(array_values($serupa), 0, 2),
        ]);
    }
}
