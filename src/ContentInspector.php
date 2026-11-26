<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

use function Symfony\Component\String\u;

/**
 * Reads a text against the site's rules. What it finds are reasons to hold
 * the text for a person to look at, never to drop it: a reader may quote a
 * banned word in good faith.
 */
final class ContentInspector
{
    private const string LINK = '~(?:https?://|www\.)\S+~i';

    /**
     * Why the text looks like spam, in words a moderator reads; empty when it
     * does not.
     *
     * @return list<string>
     */
    public static function reasons(string $text, ContentRules $rules): array
    {
        $reasons = [];

        if ($rules->maxLinks !== null) {
            $links = preg_match_all(self::LINK, $text);
            if ($links > $rules->maxLinks) {
                $reasons[] = sprintf('%d links', $links);
            }
        }

        if ($rules->bannedWords !== []) {
            $words = ' ' . self::normalize($text) . ' ';
            foreach ($rules->bannedWords as $banned) {
                if (str_contains($words, ' ' . $banned . ' ')) {
                    $reasons[] = sprintf('banned word "%s"', $banned);
                }
            }
        }

        return $reasons;
    }

    /**
     * Lowercase ASCII words separated by single spaces.
     */
    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', u($text)->ascii()->lower()->toString()));
    }
}
