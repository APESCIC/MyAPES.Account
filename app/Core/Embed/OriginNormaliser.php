<?php

namespace App\Core\Embed;

/**
 * Normalises a parent-page origin to scheme://host[:port].
 */
final class OriginNormaliser
{
    public static function normalise(string $origin): string
    {
        $origin = trim($origin);
        if ($origin === '') {
            return '';
        }

        $parts = parse_url($origin);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['https', 'http'], true)) {
            return '';
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $scheme.'://'.$host.$port;
    }

    /**
     * Host label staff can read, such as www.example.org.
     */
    public static function websiteLabel(string $origin): string
    {
        $normalised = self::normalise($origin);
        if ($normalised === '') {
            return '';
        }

        $parts = parse_url($normalised);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return '';
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $parts['host'].$port;
    }
}
