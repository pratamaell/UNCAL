<?php

namespace App\Models;

use App\Core\Model;

final class Kategori extends Model
{
    protected static string $table = 'kategori';
    protected static string $primaryKey = 'id_kategori';
    protected static array $fillable = ['nama_kategori'];
}
