<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

/**
 * What a text may hold before it looks like spam: links, and words the site
 * does not want (matched whole, accents and case aside: "casino" catches
 * "CASINO", not "casinos").
 */
final readonly class ContentRules
{
    /** @var list<string> */
    public array $bannedWords;

    /**
     * @param int|null     $maxLinks    null: any number
     * @param list<string> $bannedWords
     */
    public function __construct(
        public ?int $maxLinks = null,
        array $bannedWords = [],
    ) {
        $words = [];
        foreach ($bannedWords as $word) {
            $word = ContentInspector::normalize($word);
            if ($word !== '') {
                $words[$word] = $word;
            }
        }
        $this->bannedWords = array_values($words);
    }
}
