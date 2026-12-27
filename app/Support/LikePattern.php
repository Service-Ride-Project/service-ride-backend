<?php

namespace App\Support;

/**
 * Builds safe SQL LIKE patterns from user-supplied search terms.
 *
 * Wildcards in the term are escaped so they match literally, which prevents a
 * search of "%" from returning every row.
 */
final class LikePattern
{
    /**
     * Pattern matching any value that contains the term.
     *
     * @param string $term Raw search text; may contain LIKE wildcards.
     * @return string Pattern of the form %term% with % and _ escaped.
     */
    public static function contains(string $term): string
    {
        return '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
    }
}
