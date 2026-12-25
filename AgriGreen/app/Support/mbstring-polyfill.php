<?php
declare(strict_types=1);

// UTF-8 fallbacks for the mbstring functions used by the app, for PHP setups without the mbstring extension.
if (!extension_loaded('mbstring')) {
    if (!function_exists('mb_strlen')) {
        function mb_strlen(string $string, ?string $encoding = null): int
        {
            $count = preg_match_all('/./us', $string);
            return $count === false ? strlen($string) : $count;
        }
    }

    if (!function_exists('mb_substr')) {
        function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
        {
            $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
            if ($chars === false) {
                return $length === null ? substr($string, $start) : substr($string, $start, $length);
            }
            return implode('', array_slice($chars, $start, $length));
        }
    }

    if (!function_exists('mb_strtolower')) {
        function mb_strtolower(string $string, ?string $encoding = null): string
        {
            static $map = null;
            if ($map === null) {
                $map = [
                    "\xC5\x92" => "\xC5\x93", // Œ -> œ
                    "\xC5\xB8" => "\xC3\xBF", // Ÿ -> ÿ
                ];
                // À..Þ (Latin-1 uppercase) -> à..þ, skipping × (U+00D7).
                for ($i = 0; $i <= 0x1E; $i++) {
                    if ($i === 0x17) {
                        continue;
                    }
                    $map["\xC3" . chr(0x80 + $i)] = "\xC3" . chr(0xA0 + $i);
                }
            }
            return strtr(strtolower($string), $map);
        }
    }
}
