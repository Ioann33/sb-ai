<?php

namespace SecondBrain\AI\Support;

final class AiErrorDetail
{
    public static function clean(string $detail): string
    {
        $detail = trim(preg_replace('/\s+/u', ' ', $detail) ?? '');

        if ($detail === '') {
            return 'No error detail available.';
        }

        return mb_strlen($detail) > 500
            ? mb_substr($detail, 0, 497).'...'
            : $detail;
    }
}
