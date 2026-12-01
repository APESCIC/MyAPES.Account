<?php

namespace App\Core\Embed;

use Illuminate\Validation\ValidationException;

/**
 * Exact website addresses for embed allow-lists (#1005).
 *
 * https only, no wildcards, paths, queries or fragments. http is accepted
 * only when the app is running locally (Herd). At most 20 addresses.
 */
final class AllowedOriginValidator
{
    public const MAX_ORIGINS = 20;

    /**
     * @return list<string>
     */
    public function parse(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $origins = [];
        $errors = [];
        $sawLine = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $sawLine = true;
            $problem = $this->problem($line);
            if ($problem !== null) {
                $errors[] = $problem;

                continue;
            }

            $normalised = OriginNormaliser::normalise($line);
            if ($normalised === '') {
                $errors[] = __('admin.forms.embedding.origin_invalid', ['origin' => $line]);

                continue;
            }

            $origins[] = $normalised;
        }

        if (! $sawLine) {
            throw ValidationException::withMessages([
                'allowed_origins' => __('admin.forms.embedding.origins_required'),
            ]);
        }

        $origins = array_values(array_unique($origins));

        if (count($origins) > self::MAX_ORIGINS) {
            $errors[] = __('admin.forms.embedding.origins_too_many', ['max' => self::MAX_ORIGINS]);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'allowed_origins' => $errors,
            ]);
        }

        return $origins;
    }

    private function problem(string $line): ?string
    {
        if (str_contains($line, '*') || str_contains($line, '?')) {
            return __('admin.forms.embedding.origin_wildcard', ['origin' => $line]);
        }

        if (strlen($line) > 200) {
            return __('admin.forms.embedding.origin_invalid', ['origin' => $line]);
        }

        $parts = parse_url($line);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return __('admin.forms.embedding.origin_invalid', ['origin' => $line]);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return __('admin.forms.embedding.origin_invalid', ['origin' => $line]);
        }

        $path = $parts['path'] ?? '';
        if (($path !== '' && $path !== '/') || isset($parts['query']) || isset($parts['fragment'])) {
            return __('admin.forms.embedding.origin_path', ['origin' => $line]);
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme === 'http') {
            if (! app()->environment('local')) {
                return __('admin.forms.embedding.origin_http_local_only', ['origin' => $line]);
            }

            return null;
        }

        if ($scheme !== 'https') {
            return __('admin.forms.embedding.origin_https_only', ['origin' => $line]);
        }

        return null;
    }
}
