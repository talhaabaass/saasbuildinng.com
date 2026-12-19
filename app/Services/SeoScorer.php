<?php

namespace App\Services;

use App\Support\Check;

/**
 * On-page SEO score (0-100) for a blog post.
 * Pure function of the post fields, so the admin editor can call it live while typing.
 */
class SeoScorer
{
    public function analyze(array $d): array
    {
        $title = trim((string) ($d['title'] ?? ''));
        $metaTitle = trim((string) ($d['meta_title'] ?? '')) ?: $title;
        $metaDesc = trim((string) ($d['meta_description'] ?? ''));
        $slug = trim((string) ($d['slug'] ?? ''));
        $keyword = mb_strtolower(trim((string) ($d['focus_keyword'] ?? '')));
        $html = (string) ($d['content'] ?? '');
        $cover = trim((string) ($d['cover_image'] ?? ''));
        $coverAlt = trim((string) ($d['cover_alt'] ?? ''));
        $noindex = ! empty($d['noindex']);
        $canonical = rtrim(trim((string) ($d['canonical_url'] ?? '')), '/');
        $postId = $d['id'] ?? null;

        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '</h2>', '</h3>', '</li>', '<br>', '<br/>'], ' ', $html)))));
        $words = $text === '' ? [] : preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $wordCount = count($words);
        $lowerText = mb_strtolower($text);

        preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2m);
        $h2s = array_map(fn ($h) => mb_strtolower(trim(strip_tags($h))), $h2m[1] ?? []);
        $h1Count = preg_match_all('/<h1\b/i', $html);

        preg_match_all('/<img\b[^>]*>/i', $html, $imgs);
        $imgTotal = count($imgs[0]);
        $imgMissingAlt = 0;
        foreach ($imgs[0] as $img) {
            if (! preg_match('/\balt=(["\'])\s*\S[^"\']*\1/i', $img)) {
                $imgMissingAlt++;
            }
        }

        $alts = [];
        foreach ($imgs[0] as $img) {
            if (preg_match('/\balt=(["\'])(.*?)\1/i', $img, $am)) {
                $alts[] = mb_strtolower(trim($am[2]));
            }
        }
        if ($coverAlt !== '') {
            $alts[] = mb_strtolower($coverAlt);
        }

        preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $html, $pm);
        $longestParagraph = 0;
        foreach ($pm[1] ?? [] as $para) {
            $longestParagraph = max($longestParagraph, str_word_count(strip_tags($para)));
        }

        preg_match_all('/<a\b[^>]*href=(["\'])(.*?)\1/i', $html, $links);
        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        $internal = $external = 0;
        foreach ($links[2] ?? [] as $href) {
            $host = parse_url($href, PHP_URL_HOST);
            if (str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }
            if (! $host || $host === $appHost) {
                $internal++;
            } else {
                $external++;
            }
        }

        $sentences = array_filter(preg_split('/[.!?]+\s/u', $text.' ') ?: [], fn ($s) => trim($s) !== '');
        $avgSentence = count($sentences) ? $wordCount / count($sentences) : 0;

        $first100 = mb_strtolower(implode(' ', array_slice($words, 0, 100)));
        $occurrences = $keyword !== '' ? mb_substr_count($lowerText, $keyword) : 0;
        $density = ($wordCount > 0 && $keyword !== '') ? round($occurrences / $wordCount * 100, 2) : 0;

        $kwWords = $keyword !== '' ? preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) : [];
        $slugHasKw = $keyword !== '' && collect($kwWords)->every(fn ($w) => str_contains($slug, \Illuminate\Support\Str::slug($w)));
        $noKw = 'Set a focus keyword to run this check.';
        $checks = [];
        $add = function (string $key, string $label, string $status, int $max, string $msg) use (&$checks) {
            $checks[] = Check::make($key, $label, $status, $max, $msg, null, 'post');
        };

        // --- Search snippet
        $mtLen = mb_strlen($metaTitle);
        $add('meta_title', 'SEO title length', Check::range($mtLen, 30, 60, 20, 70), 7,
            $mtLen === 0 ? 'Add an SEO title.' : "SEO title is $mtLen characters (aim for 30–60).");
        $mdLen = mb_strlen($metaDesc);
        $add('meta_desc', 'Meta description length', $mdLen === 0 ? 'fail' : Check::range($mdLen, 120, 160, 70, 200), 7,
            $mdLen === 0 ? 'Add a meta description.' : "Meta description is $mdLen characters (aim for 120–160).");

        // --- Focus keyword
        $add('kw_set', 'Focus keyword set', $keyword !== '' ? 'pass' : 'fail', 4, $keyword !== '' ? "Focus keyword: \"$keyword\"." : $noKw);
        $add('kw_title', 'Keyword in SEO title', $keyword === '' ? 'fail' : (str_contains(mb_strtolower($metaTitle), $keyword) ? 'pass' : 'fail'), 7,
            $keyword === '' ? $noKw : (str_contains(mb_strtolower($metaTitle), $keyword) ? 'Keyword appears in the SEO title.' : 'Put the focus keyword in the SEO title, ideally near the start.'));
        $add('kw_desc', 'Keyword in meta description', $keyword === '' ? 'fail' : (str_contains(mb_strtolower($metaDesc), $keyword) ? 'pass' : 'fail'), 5,
            $keyword === '' ? $noKw : (str_contains(mb_strtolower($metaDesc), $keyword) ? 'Keyword appears in the meta description.' : 'Use the focus keyword in the meta description.'));
        $add('kw_slug', 'Keyword in URL slug', $keyword === '' ? 'fail' : ($slugHasKw ? 'pass' : 'warn'), 4,
            $keyword === '' ? $noKw : ($slugHasKw ? 'Slug contains the keyword.' : 'Consider adding the keyword to the URL slug.'));
        $add('kw_intro', 'Keyword in first 100 words', $keyword === '' ? 'fail' : (str_contains($first100, $keyword) ? 'pass' : 'fail'), 6,
            $keyword === '' ? $noKw : (str_contains($first100, $keyword) ? 'Keyword appears in the introduction.' : 'Mention the focus keyword in the opening paragraph.'));
        $add('kw_density', 'Keyword density', $keyword === '' ? 'fail' : (($density >= 0.5 && $density <= 2.5) ? 'pass' : (($density >= 0.2 && $density <= 3.5) ? 'warn' : 'fail')), 5,
            $keyword === '' ? $noKw : "Keyword used $occurrences time(s), density $density% (aim for 0.5–2.5%).");
        $kwInH2 = $keyword !== '' && collect($h2s)->contains(fn ($h) => str_contains($h, $keyword));
        $add('kw_h2', 'Keyword in a subheading', $keyword === '' ? 'fail' : ($kwInH2 ? 'pass' : 'warn'), 2,
            $keyword === '' ? $noKw : ($kwInH2 ? 'Keyword appears in an H2.' : 'Try using the keyword in one H2 subheading.'));

        // --- Content
        $add('length', 'Content length', $wordCount >= 600 ? 'pass' : ($wordCount >= 300 ? 'warn' : 'fail'), 11,
            "$wordCount words (600+ recommended for in-depth articles).");
        $add('headings', 'Subheadings (H2)', count($h2s) >= 2 ? 'pass' : (count($h2s) === 1 ? 'warn' : 'fail'), 6,
            count($h2s).' H2 subheading(s). Break the article into at least two sections.');
        $add('single_h1', 'No extra H1 in content', $h1Count === 0 ? 'pass' : 'fail', 3,
            $h1Count === 0 ? 'The post title is the only H1.' : 'Remove H1 tags from the body; the title already renders as the H1.');
        $add('cover', 'Cover image', $cover !== '' ? 'pass' : 'fail', 3,
            $cover !== '' ? 'Cover image set (used for social sharing).' : 'Add a cover image for social sharing.');
        $imgStatus = 'pass';
        $imgMsg = 'Images have descriptive alt text.';
        if (($cover !== '' && $coverAlt === '') || $imgMissingAlt > 0) {
            $imgStatus = 'fail';
            $imgMsg = 'Add alt text to the cover image and every inline image.';
        } elseif ($cover === '' && $imgTotal === 0) {
            $imgStatus = 'warn';
            $imgMsg = 'No images yet. Add an image with descriptive alt text.';
        }
        $add('img_alt', 'Image alt text', $imgStatus, 3, $imgMsg);

        // --- Links
        $add('internal', 'Internal links', $internal >= 1 ? 'pass' : 'fail', 5,
            "$internal internal link(s). Link to related pages on your site.");
        $add('external', 'Outbound links', $external >= 1 ? 'pass' : 'fail', 3,
            "$external external link(s). Cite at least one trusted source.");

        // --- Readability & URL
        $add('readability', 'Sentence length', $avgSentence == 0 ? 'fail' : ($avgSentence <= 20 ? 'pass' : ($avgSentence <= 25 ? 'warn' : 'fail')), 5,
            $avgSentence ? 'Average sentence is '.round($avgSentence, 1).' words (aim for 20 or fewer).' : 'Write some content to measure readability.');
        $slugOk = $slug !== '' && strlen($slug) <= 75 && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug);
        $add('slug', 'URL slug format', $slugOk ? 'pass' : 'warn', 3,
            $slugOk ? 'Slug is short, lowercase and hyphenated.' : 'Use a short lowercase slug with hyphens (max 75 characters).');

        // --- More keyword / content / indexing checks
        $kwInAlt = $keyword !== '' && collect($alts)->contains(fn ($a) => str_contains($a, $keyword));
        $add('kw_alt', 'Keyword in image alt text', $keyword === '' ? 'fail' : ($kwInAlt ? 'pass' : (count($alts) ? 'warn' : 'fail')), 2,
            $keyword === '' ? $noKw : ($kwInAlt ? 'An image alt text contains the keyword.' : 'Describe an image using the focus keyword in its alt text.'));

        $dupKeyword = false;
        if ($keyword !== '') {
            try {
                $dupKeyword = \App\Models\Post::whereRaw('lower(focus_keyword) = ?', [$keyword])->when($postId, fn ($q) => $q->where('id', '!=', $postId))->exists();
            } catch (\Throwable $e) {
                $dupKeyword = false;
            }
        }
        $add('kw_unique', 'Focus keyword is unique', $keyword === '' ? 'fail' : ($dupKeyword ? 'warn' : 'pass'), 3,
            $keyword === '' ? $noKw : ($dupKeyword ? 'Another post already targets this keyword. Two posts competing for one keyword can hurt both.' : 'No other post uses this focus keyword.'));

        $add('paragraphs', 'Paragraph length', $wordCount === 0 ? 'fail' : ($longestParagraph <= 150 ? 'pass' : ($longestParagraph <= 220 ? 'warn' : 'fail')), 3,
            $wordCount === 0 ? 'Write some content first.' : ($longestParagraph <= 150 ? 'Paragraphs are easy to scan.' : "Longest paragraph is $longestParagraph words. Split paragraphs over 150 words."));

        $ownUrl = rtrim(url('/insights/'.$slug), '/');
        $canonicalElsewhere = $canonical !== '' && strcasecmp($canonical, $ownUrl) !== 0;
        $add('indexable', 'Search engine visibility', $noindex ? 'fail' : ($canonicalElsewhere ? 'warn' : 'pass'), 3,
            $noindex ? 'This post is set to noindex and will not appear in search results.' : ($canonicalElsewhere ? 'The canonical URL points to a different page, so this post will not be indexed itself.' : 'The post can be indexed.'));

        $score = (int) min(100, array_sum(array_column($checks, 'points')));

        return [
            'score' => $score,
            'grade' => Check::grade($score),
            'checks' => $checks,
            'stats' => [
                'words' => $wordCount,
                'keyword_count' => $occurrences,
                'keyword_density' => $density,
                'h2' => count($h2s),
                'internal_links' => $internal,
                'external_links' => $external,
                'avg_sentence_words' => round($avgSentence, 1),
            ],
        ];
    }
}
