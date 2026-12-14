<?php

namespace App\Services\Cbt;

class ExamToken
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        $length = (int) config('siakad.cbt.token_length', 6);
        $max = strlen(self::ALPHABET) - 1;
        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= self::ALPHABET[random_int(0, $max)];
        }
        return $token;
    }
}