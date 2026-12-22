<?php

namespace App\Support;

class NomorWa
{
    /**
     * "0812-3456-7890", "+62 812 3456 7890", "62812..." -> "6281234567890".
     * Mengembalikan null jika bukan nomor seluler Indonesia yang masuk akal.
     */
    public static function normalisasi(?string $input): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) $input);

        if ($digit === '') {
            return null;
        }
       if (str_starts_with($digit, '620')) {
            $digit = '62' . substr($digit, 3);
        } elseif (str_starts_with($digit, '0')) {
            $digit = '62' . substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62' . $digit;
        }

        return preg_match('/^628\d{8,11}$/', $digit) ? $digit : null;
    }
}