<?php

namespace App\Models;

final class TempatWisata extends Listing
{
    protected static string $table = 'tempat_wisata';
    protected static string $primaryKey = 'id_wisata';
    protected static array $fillable = [
        'id_kategori', 'id_pengelola', 'id_admin', 'nama', 'deskripsi', 'alamat', 'kecamatan',
        'latitude', 'longitude', 'jam_operasional', 'harga_tiket', 'status_verifikasi',
        'fasilitas', 'status_halal', 'tempat_ibadah', 'edukasi', 'label_ekowisata',
    ];

    public function jenis(): string
    {
        return 'wisata';
    }

    public function nama(): string
    {
        return (string) $this->nama;
    }

    public function harga(): string
    {
        return $this->harga_tiket === null ? 'Belum tersedia'
            : ((int) $this->harga_tiket === 0 ? 'Gratis' : 'Rp' . number_format((int) $this->harga_tiket, 0, ',', '.'));
    }

    /** Status keramaian terbaru dari log_keramaian, null jika belum pernah diisi. */
    public function keramaianTerakhir(): ?array
    {
        return static::db()->query(
            'SELECT status, created_at FROM log_keramaian WHERE id_wisata = ? ORDER BY created_at DESC LIMIT 1',
            [$this->id()]
        )->fetch() ?: null;
    }
}
