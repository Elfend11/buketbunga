<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeGoogleMapsUrl implements ValidationRule
{
    public static function isValidMapsUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        return match ($host) {
            'maps.google.com', 'maps.app.goo.gl' => true,
            'www.google.com', 'google.com' => str_starts_with($path, '/maps'),
            'goo.gl' => str_starts_with($path, '/maps'),
            default => false,
        };
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !self::isValidMapsUrl($value)) {
            $fail('Tautan lokasi harus berupa URL Google Maps HTTPS yang valid (misalnya https://maps.google.com/... atau https://maps.app.goo.gl/...).');
        }
    }
}
