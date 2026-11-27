<?php

namespace App\Models;

final class Wisatawan extends User
{
    public function bisaEditListing(Listing $listing): bool
    {
        return false;
    }

    public function label(): string
    {
        return 'Wisatawan';
    }
}
