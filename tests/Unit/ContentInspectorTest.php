<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle\Tests\Unit;

use AlexandreBulete\DddAntispamBundle\ContentInspector;
use AlexandreBulete\DddAntispamBundle\ContentRules;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContentInspectorTest extends TestCase
{
    #[Test]
    public function too_many_links_and_banned_words_are_reasons(): void
    {
        $rules = new ContentRules(maxLinks: 1, bannedWords: ['Casino', ' viagra ', '']);

        self::assertSame([], ContentInspector::reasons('Un beau livre, lu sur https://example.test/a.', $rules));
        self::assertSame(['2 links'], ContentInspector::reasons('Voir https://a.test et www.b.test', $rules));
        self::assertSame(['banned word "casino"'], ContentInspector::reasons('Le CASINO de la ville.', $rules));
        self::assertSame([], ContentInspector::reasons('Les casinos, non : un mot entier seulement.', $rules));
        self::assertSame(['casino', 'viagra'], $rules->bannedWords);
    }

    #[Test]
    public function no_rule_no_reason(): void
    {
        self::assertSame([], ContentInspector::reasons(str_repeat('https://a.test ', 20), new ContentRules()));
    }
}
