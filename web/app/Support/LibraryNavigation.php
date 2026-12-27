<?php

namespace App\Support;

/**
 * Validates the "return to the library listing" context that travels with
 * browse -> detail -> edit navigation.
 *
 * The value is strictly a navigation hint: it never participates in
 * authorization and is only ever a relative URL inside the media library.
 */
final class LibraryNavigation
{
    private const MAX_LENGTH = 4096;

    private const MAX_SEARCH_LENGTH = 200;

    private const MAX_TAG_LENGTH = 80;

    /**
     * Normalize one return_to value into a safe, relative library URL.
     *
     * Malformed, external, or unsupported values fall back to the all-photos
     * listing. Unknown query fields and invalid field values are dropped so
     * callers can never smuggle extra state (tokens, private filters, ...)
     * through this navigation hint.
     */
    public static function returnUrl(mixed $value): string
    {
        $fallback = route('media.index', ['view' => 'photos'], false);

        if (! is_string($value)) {
            return $fallback;
        }

        $value = trim($value);

        if ($value === '' || strlen($value) > self::MAX_LENGTH) {
            return $fallback;
        }

        // Fragments, backslashes, and control characters have no role in a
        // library listing and are common URL parser confusion vectors.
        if (str_contains($value, '#')
            || str_contains($value, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return $fallback;
        }

        // Reject protocol-relative, absolute, and scheme-prefixed URLs. Only a
        // relative same-app path is acceptable.
        if (str_starts_with($value, '//')
            || parse_url($value, PHP_URL_SCHEME) !== null
            || parse_url($value, PHP_URL_HOST) !== null) {
            return $fallback;
        }

        $path = parse_url($value, PHP_URL_PATH);

        if (! is_string($path) || ! str_starts_with($path, '/')) {
            return $fallback;
        }

        // Decode exactly once so encoded traversal/backslashes cannot hide
        // behind percent-encoding.
        $path = rawurldecode($path);

        if (str_contains($path, '\\')
            || str_contains($path, '#')
            || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return $fallback;
        }

        $path = rtrim($path, '/');

        // Only library listing paths: /media, /media/galleries and
        // /media/galleries/{positive id}. Detail/action paths such as
        // /media/{id}, /media/{id}/edit, or /media/upload never match.
        if ($path === ''
            || preg_match('#^/media(?:/galleries(?:/[1-9][0-9]*)?)?$#', $path) !== 1) {
            return $fallback;
        }

        $query = self::normalizeQuery(parse_url($value, PHP_URL_QUERY));

        if ($query === null) {
            return $fallback;
        }

        return $query === '' ? $path : $path.'?'.$query;
    }

    /**
     * @return string|null Null when the query itself is unsafe; an empty string
     *                     when there is nothing left after filtering.
     */
    private static function normalizeQuery(?string $query): ?string
    {
        if ($query === null || $query === '') {
            return '';
        }

        $normalized = [];

        foreach (explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$rawKey, $rawValue] = array_pad(explode('=', $pair, 2), 2, '');
            $key = urldecode($rawKey);
            $value = urldecode($rawValue);

            // Reject values that decode into control characters, and reject
            // backslashes anywhere except in search/tag data. A backslash in
            // q/tag is an ordinary search value (e.g. a Windows file keyword
            // such as "C:\media"); http_build_query re-encodes it, so it
            // never becomes part of the URL path or a redirect target.
            $isTextData = in_array($key, ['q', 'tag'], true);

            if (preg_match('/[\x00-\x1F\x7F]/', $key.$value) === 1
                || (! $isTextData && str_contains($key.$value, '\\'))) {
                return null;
            }

            if (! in_array($key, ['q', 'tag', 'view', 'type', 'sort', 'status', 'mine', 'origin', 'page'], true)) {
                continue;
            }

            $value = self::normalizeValue($key, trim($value));

            if ($value !== null) {
                $normalized[$key] = $value;
            }
        }

        return http_build_query($normalized, '', '&', PHP_QUERY_RFC3986);
    }

    private static function normalizeValue(string $key, string $value): ?string
    {
        return match ($key) {
            'q' => self::normalizeText($value, self::MAX_SEARCH_LENGTH),
            'tag' => self::normalizeText($value, self::MAX_TAG_LENGTH),
            'view' => in_array($value, ['photos', 'galleries'], true) ? $value : null,
            'origin' => in_array($value, ['recent', 'featured'], true) ? $value : null,
            'mine' => $value === '1' ? '1' : null,
            'sort' => $value === 'shot' ? 'shot' : null,
            'type' => in_array($value, ['image', 'video', 'other'], true) ? $value : null,
            'status' => $value === 'archived' ? $value : null,
            'page' => preg_match('/^[1-9][0-9]*$/', $value) === 1 ? (string) (int) $value : null,
            default => null,
        };
    }

    private static function normalizeText(string $value, int $maxLength): ?string
    {
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
            return null;
        }

        return $value;
    }
}
