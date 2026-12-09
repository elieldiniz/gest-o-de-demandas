<?php

namespace App\Support;

use Illuminate\Support\Str;

class Text
{
    /**
     * Apara e colapsa espaços internos.
     */
    public static function normalize(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /**
     * Forma comparável: normalizada, sem acentos e minúscula.
     */
    public static function fold(?string $value): string
    {
        return Str::lower(Str::ascii(self::normalize($value)));
    }

    /**
     * Valores vazios ou o traço "—" (usado pelo Jira/UI) contam como ausentes.
     */
    public static function isBlank(?string $value): bool
    {
        $v = self::normalize($value);

        return $v === '' || $v === '—' || $v === '-';
    }
}
