<?php

namespace App\Support;

final class MediaLocationFilter
{
    /** Filter structured EXIF, IPTC, XMP and video tags without changing the source file. */
    public static function strip(array $metadata): array
    {
        foreach ($metadata as $key => $value) {
            $tag = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $key));
            if (preg_match('/gps|latitude|longitude|geotag|geoposition|coordinates|location|iso6709|^(venue|city|country|countrycode|countryname|provinceorstate|state|sublocation|iptccity)$/', $tag)) {
                unset($metadata[$key]);
            } elseif (is_array($value)) {
                $metadata[$key] = self::strip($value);
            }
        }

        return $metadata;
    }
}
