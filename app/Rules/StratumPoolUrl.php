<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StratumPoolUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(
            '/\A(?:stratum\+tcp|stratum\+ssl):\/\/(\[[0-9a-fA-F:.]+\]|[a-zA-Z0-9.-]+)(?::([0-9]{1,5}))?\z/',
            $value,
            $parts,
        )) {
            $fail('Enter a stratum+tcp:// or stratum+ssl:// URL with a host and optional port.');

            return;
        }

        $host = $parts[1];
        $validHost = match (true) {
            str_starts_with($host, '[') => filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6),
            preg_match('/\A[0-9.]+\z/', $host) === 1 => filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4),
            default => filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME),
        };
        $port = isset($parts[2]) ? (int) $parts[2] : null;

        if ($validHost === false || ($port !== null && ($port < 1 || $port > 65535))) {
            $fail('Enter a valid pool host and a port between 1 and 65535 if supplied.');
        }
    }
}
