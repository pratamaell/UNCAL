<?php

namespace App\Models;

final class Admin extends User
{
    public function bisaEditListing(Listing $listing): bool
    {
        return true;
    }

    public function isAdmin(): bool
    {
        return true;
    }

    public function halamanAwal(): string
    {
        return '/admin';
    }

    /** id di tabel admin (DPPL Tabel 2.2), dipakai kolom id_admin. */
    public function idAdmin(): ?int
    {
        $id = static::db()->query('SELECT id_admin FROM admin WHERE id_user = ?', [$this->id()])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function label(): string
    {
        return 'Admin Internal';
    }
}
