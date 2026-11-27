<?php

namespace App\Models;

final class Pengelola extends User
{
    /** Hanya listing miliknya yang klaimnya sudah disetujui (FR-09). */
    public function bisaEditListing(Listing $listing): bool
    {
        return $listing->id_pengelola !== null && (int) $listing->id_pengelola === $this->id();
    }

    public function label(): string
    {
        return 'Pengelola UMKM dan Wisata';
    }
}
