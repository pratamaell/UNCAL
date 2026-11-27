<?php

namespace App\Models;

use App\Core\Model;

/**
 * Induk TempatWisata dan Umkm (DPPL 2.2: dua tabel terpisah, kolom sebagian sama).
 */
abstract class Listing extends Model
{
    /** 'wisata' atau 'umkm', dipakai kolom jenis_listing di tabel pendukung. */
    abstract public function jenis(): string;

    abstract public function nama(): string;

    abstract public function harga(): string;

    public function terverifikasi(): bool
    {
        return (bool) $this->status_verifikasi;
    }

    public function sudahDiklaim(): bool
    {
        return $this->id_pengelola !== null;
    }

    /** FR-04: field kosong tampil "Belum tersedia". */
    public function tampil(string $kolom): string
    {
        $nilai = $this->$kolom;
        return ($nilai === null || $nilai === '') ? 'Belum tersedia' : (string) $nilai;
    }

    /** Foto pertama dari tabel foto_listing, null jika belum ada. */
    public function foto(): ?string
    {
        $path = static::db()->query(
            'SELECT path_foto FROM foto_listing WHERE jenis_listing = ? AND id_listing = ? ORDER BY id_foto LIMIT 1',
            [$this->jenis(), $this->id()]
        )->fetchColumn();
        return $path ?: null;
    }

    public function namaKategori(): string
    {
        return Kategori::find((int) $this->id_kategori)?->nama_kategori ?? '-';
    }
}
