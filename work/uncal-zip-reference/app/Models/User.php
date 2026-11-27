<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Session;

/**
 * Induk semua peran (abstract). Baris tabel users diubah menjadi objek Wisatawan,
 * Pengelola, atau Admin sesuai kolom role (polymorphism).
 * Tabel bernama "users" karena "user" adalah kata kunci di PostgreSQL.
 */
abstract class User extends Model
{
    protected static string $table = 'users';
    protected static string $primaryKey = 'id_user';
    protected static array $fillable = ['nama', 'email', 'password', 'no_hp', 'role', 'email_verified_at'];

    private const ROLES = [
        'wisatawan' => Wisatawan::class,
        'pengelola' => Pengelola::class,
        'admin' => Admin::class,
    ];

    protected static function hydrate(array $row): static
    {
        $class = self::ROLES[$row['role']] ?? throw new \UnexpectedValueException('Peran tidak dikenal');
        return new $class($row);
    }

    public static function findByEmail(string $email): ?static
    {
        return static::where('email', mb_strtolower(trim($email)))[0] ?? null;
    }

    public static function current(): ?static
    {
        $id = Session::get('user_id');
        return $id ? static::find((int) $id) : null;
    }

    public function setPassword(string $plain): void
    {
        $this->fill(['password' => password_hash($plain, PASSWORD_DEFAULT)]);
    }

    /** Hash password tidak pernah keluar dari class ini. */
    public function checkPassword(string $plain): bool
    {
        return password_verify($plain, (string) $this->password);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        unset($data['password']);
        return $data;
    }

    public function emailTerverifikasi(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isAdmin(): bool
    {
        return false;
    }

    /** Setiap peran menjawab berbeda (polymorphism). */
    abstract public function bisaEditListing(Listing $listing): bool;

    /** Halaman tujuan setelah masuk, berbeda per peran. */
    public function halamanAwal(): string
    {
        return '/jelajah';
    }

    abstract public function label(): string;

    protected function beforeSave(): void
    {
        $this->fill(['email' => mb_strtolower(trim((string) $this->email))]);
    }
}
