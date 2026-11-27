<?php

namespace App\Core;

/**
 * Active Record sederhana (abstract). Subclass cukup menentukan $table, $primaryKey, $fillable.
 * Encapsulation: atribut disimpan private dan hanya bisa diubah lewat kolom $fillable.
 */
abstract class Model
{
    protected static string $table;
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];

    private array $attributes = [];

    final public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function fill(array $data): static
    {
        foreach (array_intersect_key($data, array_flip(static::$fillable)) as $key => $value) {
            $this->attributes[$key] = $value;
        }
        return $this;
    }

    public function id(): ?int
    {
        $id = $this->attributes[static::$primaryKey] ?? null;
        return $id === null ? null : (int) $id;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    protected static function db(): Database
    {
        return Database::getInstance();
    }

    /** Membuat objek dari satu baris; subclass boleh menimpa (lihat User). */
    protected static function hydrate(array $row): static
    {
        return new static($row);
    }

    public static function find(int $id): ?static
    {
        $row = static::db()->query(
            'SELECT * FROM ' . static::$table . ' WHERE ' . static::$primaryKey . ' = ?',
            [$id]
        )->fetch();
        return $row ? static::hydrate($row) : null;
    }

    /** @return static[] */
    public static function all(string $orderBy = ''): array
    {
        $sql = 'SELECT * FROM ' . static::$table . ($orderBy ? ' ORDER BY ' . $orderBy : '');
        return array_map(static::hydrate(...), static::db()->query($sql)->fetchAll());
    }

    /** @return static[] */
    public static function where(string $column, mixed $value): array
    {
        if (!preg_match('/^\w+$/', $column)) {
            throw new \InvalidArgumentException('Nama kolom tidak valid');
        }
        $rows = static::db()->query('SELECT * FROM ' . static::$table . " WHERE $column = ?", [$value])->fetchAll();
        return array_map(static::hydrate(...), $rows);
    }

    /** Template Method: save() memanggil hook beforeSave() yang bisa ditimpa subclass. */
    public function save(): static
    {
        $this->beforeSave();
        $data = array_intersect_key($this->attributes, array_flip(static::$fillable));
        // PDO mengirim false sebagai string kosong; PostgreSQL butuh 'true'/'false' untuk kolom boolean.
        $data = array_map(fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : $v, $data);
        $columns = array_keys($data);

        if ($this->id() === null) {
            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES (%s) RETURNING *',
                static::$table,
                implode(', ', $columns),
                implode(', ', array_fill(0, count($columns), '?'))
            );
            $this->attributes = static::db()->query($sql, array_values($data))->fetch();
        } else {
            $set = implode(', ', array_map(fn ($c) => "$c = ?", $columns));
            $sql = sprintf('UPDATE %s SET %s WHERE %s = ? RETURNING *', static::$table, $set, static::$primaryKey);
            $this->attributes = static::db()->query($sql, [...array_values($data), $this->id()])->fetch();
        }
        return $this;
    }

    public function delete(): void
    {
        static::db()->query('DELETE FROM ' . static::$table . ' WHERE ' . static::$primaryKey . ' = ?', [$this->id()]);
    }

    protected function beforeSave(): void {}
}
