<?php

namespace App\Support;

/** Social profile links from Site settings (used by the footer and the Organization schema). */
class Social
{
    /** key => [label, svg inner markup (24x24, stroke icons)] */
    public const NETWORKS = [
        'facebook' => ['Facebook', '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>'],
        'instagram' => ['Instagram', '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>'],
        'x' => ['X (Twitter)', '<path d="M4 4l11.733 16h4.267l-11.733 -16z"/><path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772"/>'],
        'linkedin' => ['LinkedIn', '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>'],
        'youtube' => ['YouTube', '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>'],
        'tiktok' => ['TikTok', '<path d="M21 7.917v4.034a9.948 9.948 0 0 1 -5 -1.951v4.5a6.5 6.5 0 1 1 -8 -6.326v4.326a2.5 2.5 0 1 0 4 2v-11.5h4.083a6.005 6.005 0 0 0 4.917 4.917z"/>'],
        'pinterest' => ['Pinterest', '<path d="M8 20l4 -9"/><path d="M10.7 14c.437 1.263 1.43 2 2.55 2c2.071 0 3.75 -1.554 3.75 -4a5 5 0 1 0 -9.7 1.7"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/>'],
        'github' => ['GitHub', '<path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"/>'],
        'whatsapp' => ['WhatsApp', '<path d="M3 21l1.65 -3.8a9 9 0 1 1 3.4 2.9l-5.05 .9"/><path d="M9 10a.5 .5 0 0 0 1 0v-1a.5 .5 0 0 0 -1 0v1a5 5 0 0 0 5 5h1a.5 .5 0 0 0 0 -1h-1a.5 .5 0 0 0 0 1"/>'],
        'email' => ['Email', '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>'],
    ];

    /** Setting keys that hold a profile URL (everything except email and WhatsApp). */
    public static function urlKeys(): array
    {
        return array_map(fn ($k) => 'social_'.$k, array_values(array_diff(array_keys(self::NETWORKS), ['email', 'whatsapp'])));
    }

    /** Turn "https://x.com/me", "x.com/me" into a safe https URL, or null when it is not a valid http(s) URL. */
    public static function cleanUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $value)) {
            $value = 'https://'.ltrim($value, '/');
        }
        $parts = parse_url($value);
        if (! $parts || empty($parts['host']) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || ! str_contains($parts['host'], '.')) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    /** "+92 328 4334815" or a wa.me link => https://wa.me/923284334815 */
    public static function whatsappUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $value)) {
            return self::cleanUrl($value);
        }
        $digits = preg_replace('/\D+/', '', $value);

        return strlen($digits) >= 7 ? 'https://wa.me/'.$digits : null;
    }

    /** @return array<int, array{key:string,label:string,url:string,icon:string,external:bool}> */
    public static function links(array $s): array
    {
        $out = [];
        foreach (self::NETWORKS as $key => [$label, $icon]) {
            $raw = $s['social_'.$key] ?? '';
            if ($key === 'email') {
                $mail = trim((string) $raw) ?: trim((string) ($s['contact_email'] ?? ''));
                $url = filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$mail : null;
            } elseif ($key === 'whatsapp') {
                $url = self::whatsappUrl($raw);
            } else {
                $url = self::cleanUrl($raw);
            }
            if ($url) {
                $out[] = ['key' => $key, 'label' => $label, 'url' => $url, 'icon' => $icon, 'external' => $key !== 'email'];
            }
        }

        return $out;
    }

    /** Profile URLs for schema.org "sameAs" (no email / WhatsApp). */
    public static function sameAs(array $s): array
    {
        return array_values(array_map(fn ($l) => $l['url'], array_filter(self::links($s), fn ($l) => ! in_array($l['key'], ['email', 'whatsapp'], true))));
    }
}
