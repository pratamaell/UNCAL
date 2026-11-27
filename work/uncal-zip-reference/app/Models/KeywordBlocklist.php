<?php

namespace App\Models;

use App\Core\Model;

/** Kata terlarang untuk moderasi ulasan (UC-13, FR-29). */
final class KeywordBlocklist extends Model
{
    protected static string $table = 'keyword_blocklist';
    protected static string $primaryKey = 'id_keyword';
    protected static array $fillable = ['kata', 'id_admin'];

    protected function beforeSave(): void
    {
        $this->fill(['kata' => mb_strtolower(trim((string) $this->kata))]);
    }

    public static function sudahAda(string $kata, ?int $kecualiId = null): bool
    {
        return (bool) static::db()->query(
            'SELECT 1 FROM keyword_blocklist WHERE kata = ? AND id_keyword <> ?',
            [mb_strtolower(trim($kata)), $kecualiId ?? 0]
        )->fetchColumn();
    }

    /** Dipakai moderasi ulasan: true jika komentar memuat kata terlarang. */
    public static function memuatKataTerlarang(string $komentar): bool
    {
        $teks = mb_strtolower($komentar);
        foreach (static::all() as $k) {
            if (preg_match('/\b' . preg_quote($k->kata, '/') . '\b/u', $teks)) {
                return true;
            }
        }
        return false;
    }
}
