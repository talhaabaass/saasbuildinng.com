<?php

namespace App\Support;

class Html
{
    private const ALLOWED = '<p><br><h2><h3><h4><ul><ol><li><a><strong><b><em><i><u><s><sub><sup><mark><blockquote><img><code><pre><hr><figure><figcaption><table><thead><tbody><tfoot><tr><th><td>';

    /** Light sanitiser for admin-authored post HTML (admins are trusted, this is defence in depth). */
    public static function clean(?string $html): string
    {
        $html = strip_tags((string) $html, self::ALLOWED);
        $html = preg_replace('/\son\w+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)/is', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:.*?\2/is', '$1=$2#$2', $html);

        // Links that open in a new tab get rel="noopener" (added to any rel the editor already set, e.g. nofollow).
        $html = preg_replace_callback('/<a\b[^>]*\starget\s*=\s*(["\'])_blank\1[^>]*>/i', function ($m) {
            $tag = $m[0];
            if (preg_match('/\srel\s*=\s*(["\'])(.*?)\1/i', $tag, $r)) {
                if (stripos($r[2], 'noopener') === false) {
                    $tag = str_replace($r[0], ' rel="'.trim($r[2]).' noopener"', $tag);
                }

                return $tag;
            }

            return preg_replace('/>$/', ' rel="noopener">', $tag);
        }, $html);

        return trim($html);
    }

    /** Adds loading="lazy" decoding="async" to images in article content that do not set loading yet. */
    public static function lazy(?string $html): string
    {
        return preg_replace_callback('/<img\b[^>]*>/i', function ($m) {
            $tag = $m[0];
            if (preg_match('/\sloading\s*=/i', $tag)) {
                return $tag;
            }

            return preg_replace('/\s*\/?>$/', ' loading="lazy" decoding="async">', $tag);
        }, (string) $html);
    }
}
