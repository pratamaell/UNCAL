<?php

namespace App\Models;

final class Umkm extends Listing
{
    protected static string $table = 'umkm';
    protected static string $primaryKey = 'id_umkm';
    protected static array $fillable = [
        'id_kategori', 'id_pengelola', 'id_admin', 'id_wisata', 'nama_usaha', 'deskripsi', 'alamat', 'kecamatan',
        'latitude', 'longitude', 'jam_operasional', 'rentang_harga', 'kontak', 'status_verifikasi',
        'fasilitas', 'status_halal', 'tempat_ibadah',
    ];

    public function jenis(): string
    {
        return 'umkm';
    }

    public function nama(): string
    {
        return (string) $this->nama_usaha;
    }

    public function harga(): string
    {
        return $this->tampil('rentang_harga');
    }
}
