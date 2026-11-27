<?php

namespace App\Core;

use App\Core\Exceptions\ValidationException;

/** Aturan: required, email, min:n, max:n, numeric, in:a,b */
final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = trim((string) ($data[$field] ?? ''));
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $message = match (true) {
                    $name === 'required' && $value === '' => 'Wajib diisi.',
                    $value === '' => null,
                    $name === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL) => 'Format email tidak valid.',
                    $name === 'min' && mb_strlen($value) < (int) $arg => "Minimal $arg karakter.",
                    $name === 'max' && mb_strlen($value) > (int) $arg => "Maksimal $arg karakter.",
                    $name === 'numeric' && !is_numeric($value) => 'Harus berupa angka.',
                    $name === 'integer' && !ctype_digit($value) => 'Harus berupa bilangan bulat tanpa titik.',
                    $name === 'between' && (!is_numeric($value) || $value < explode(',', $arg)[0] || $value > explode(',', $arg)[1])
                        => 'Harus di antara ' . str_replace(',', ' dan ', $arg) . '.',
                    $name === 'in' && !in_array($value, explode(',', (string) $arg), true) => 'Pilihan tidak valid.',
                    default => null,
                };
                if ($message) {
                    $errors[$field] = $message;
                    break;
                }
            }
        }
        if ($errors) {
            throw new ValidationException($errors, $data);
        }
        return array_intersect_key($data, $rules);
    }
}
